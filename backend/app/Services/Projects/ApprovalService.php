<?php

namespace App\Services\Projects;

use App\Models\Approval;
use App\Models\ApprovalStep;
use App\Models\ProjectMember;
use App\Models\RequestType;
use App\Services\Notify\Notifier;
use App\Support\ProjectAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approval chain (spec section 4):
 * member > sub-group head > unit head > director or production manager > producer.
 * The producer sets, per request type, who gives the final approval.
 * Each level approves, rejects (ends) or returns (requester fixes and resubmits).
 * Urgent requests go straight to the final approver; skipped heads are notified.
 */
class ApprovalService
{
    public function __construct(private Notifier $notifier) {}

    public function submit(Model $subject, ProjectMember $requester, string $title, ?RequestType $type = null, bool $urgent = false): Approval
    {
        return DB::transaction(function () use ($subject, $requester, $title, $type, $urgent) {
            $approval = Approval::create([
                'tenant_id' => $requester->tenant_id,
                'project_id' => $requester->project_id,
                'approvable_type' => $subject->getMorphClass(),
                'approvable_id' => $subject->getKey(),
                'request_type_id' => $type?->id,
                'requester_id' => $requester->id,
                'title' => $title,
                'urgent' => $urgent,
            ]);

            $this->buildSteps($approval, $requester, $type, $urgent);

            return $approval->refresh()->load('steps');
        });
    }

    /** @return array<int, array{label:string, member:?ProjectMember}> */
    public function chainFor(ProjectMember $requester, ?RequestType $type): array
    {
        $chain = [];
        $members = ProjectMember::where('project_id', $requester->project_id)->with('user')->get();
        $add = function (?ProjectMember $m, string $label) use (&$chain, $requester) {
            if (! $m || $m->id === $requester->id || $m->user_id === $requester->user_id) {
                return;
            }
            foreach ($chain as $c) {
                if ($c['member']->user_id === $m->user_id) {
                    return;
                }
            }
            $chain[] = ['label' => $label, 'member' => $m];
        };

        if ($requester->level >= 3 && $requester->sub_group_id) {
            $add($members->first(fn ($m) => $m->sub_group_id === $requester->sub_group_id && $m->level === 2), 'سرپرست زیرگروه');
        }
        if ($requester->level >= 2 && $requester->unit_id) {
            $add($members->first(fn ($m) => $m->unit_id === $requester->unit_id && $m->level === 1), 'سرپرست یونیت');
        }

        $review = $type?->review_role ?? ProjectAccess::PRODUCTION_MANAGER;
        $final = $type?->final_approver ?? ProjectAccess::PRODUCER;

        if ($review !== $final) {
            $add($members->firstWhere('access_role', $review), ProjectAccess::LABELS[$review]);
        }
        $add($members->firstWhere('access_role', $final), ProjectAccess::LABELS[$final].' (تأیید نهایی)');

        return $chain;
    }

    private function buildSteps(Approval $approval, ProjectMember $requester, ?RequestType $type, bool $urgent): void
    {
        $chain = $this->chainFor($requester, $type);
        if ($chain === []) {
            $approval->update(['status' => 'approved', 'resolved_at' => now()]);
            $this->syncSubject($approval);

            return;
        }

        $last = count($chain) - 1;
        foreach ($chain as $i => $link) {
            $status = $urgent ? ($i === $last ? 'pending' : 'skipped') : ($i === 0 ? 'pending' : 'waiting');
            ApprovalStep::create([
                'tenant_id' => $approval->tenant_id,
                'approval_id' => $approval->id,
                'sequence' => $i + 1,
                'label' => $link['label'],
                'approver_id' => $link['member']->id,
                'status' => $status,
            ]);
            if ($urgent && $status === 'skipped') {
                $this->notifier->toMember($link['member'], 'approval.skipped', 'درخواست فوری از شما عبور کرد', $approval->title, ['approval_id' => $approval->id]);
            }
        }

        $this->notifyPending($approval);
    }

    public function act(Approval $approval, ProjectMember $actor, string $action, ?string $reason = null): Approval
    {
        if (! in_array($action, ['approve', 'reject', 'return'], true)) {
            throw ValidationException::withMessages(['action' => 'عملیات نامعتبر است.']);
        }
        if (in_array($action, ['reject', 'return'], true) && ! $reason) {
            throw ValidationException::withMessages(['reason' => 'برای رد یا برگشت، دلیل را بنویسید.']);
        }

        return DB::transaction(function () use ($approval, $actor, $action, $reason) {
            $step = $approval->currentStep();
            $isProducer = $actor->access_role === ProjectAccess::PRODUCER;
            if (! $step || $approval->status !== 'pending' || ($step->approver?->user_id !== $actor->user_id && ! $isProducer)) {
                throw ValidationException::withMessages(['action' => 'این درخواست منتظر تأیید شما نیست.']);
            }

            $step->update([
                'status' => ['approve' => 'approved', 'reject' => 'rejected', 'return' => 'returned'][$action],
                'reason' => $reason,
                'acted_by' => $actor->id,
                'acted_at' => now(),
            ]);

            if ($action === 'approve') {
                $next = $approval->steps()->where('status', 'waiting')->orderBy('sequence')->first();
                if ($next) {
                    $next->update(['status' => 'pending']);
                    $this->notifyPending($approval);
                } else {
                    $approval->update(['status' => 'approved', 'resolved_at' => now()]);
                    $this->syncSubject($approval);
                    $this->notifyRequester($approval, 'درخواست شما تأیید شد');
                }
            } else {
                $approval->steps()->where('status', 'waiting')->update(['status' => 'skipped']);
                $approval->update(['status' => $action === 'reject' ? 'rejected' : 'returned', 'resolved_at' => now()]);
                $this->syncSubject($approval);
                $this->notifyRequester($approval, $action === 'reject' ? 'درخواست شما رد شد' : 'درخواست برای اصلاح برگشت خورد', $reason);
            }

            return $approval->fresh('steps');
        });
    }

    /** After a return, the requester fixes the item and sends it through the chain again. */
    public function resubmit(Approval $approval): Approval
    {
        if ($approval->status !== 'returned') {
            throw ValidationException::withMessages(['action' => 'فقط درخواست برگشت‌خورده دوباره ارسال می‌شود.']);
        }

        return DB::transaction(function () use ($approval) {
            $approval->steps()->delete();
            $approval->update(['status' => 'pending', 'resolved_at' => null]);
            $this->buildSteps($approval, $approval->requester, $approval->requestType, $approval->urgent);

            return $approval->fresh('steps');
        });
    }

    /** Mirrors the approval outcome on the subject (report, expense, location...) when it has a status. */
    private function syncSubject(Approval $approval): void
    {
        $subject = $approval->approvable;
        if ($subject && method_exists($subject, 'onApprovalResolved')) {
            $subject->onApprovalResolved($approval->status);
        } elseif ($subject && array_key_exists('status', $subject->getAttributes())) {
            $subject->update(['status' => $approval->status]);
        }
    }

    private function notifyPending(Approval $approval): void
    {
        $step = $approval->currentStep();
        if ($step?->approver) {
            $this->notifier->toMember($step->approver, 'approval.pending', ($approval->urgent ? 'فوری: ' : '').'درخواست منتظر تأیید شما', $approval->title, ['approval_id' => $approval->id], $approval->urgent ? ['in_app', 'push', 'sms'] : null);
        }
    }

    private function notifyRequester(Approval $approval, string $title, ?string $body = null): void
    {
        $this->notifier->toMember($approval->requester, 'approval.resolved', $title, $body ?? $approval->title, ['approval_id' => $approval->id]);
    }
}
