<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\BudgetLine;
use App\Models\Expense;
use App\Models\Project;
use App\Models\RequestType;
use App\Services\Media\MediaService;
use App\Services\Projects\ApprovalService;
use App\Support\ProjectAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Budget lines per unit, expenses / invoices and petty cash. Every expense goes through
 * the approval chain (request type "expense"); finance roles see everything, unit heads
 * see their unit, members see their own requests.
 */
class BudgetController extends ProjectScopedController
{
    private function finance(Request $request, Project $project): bool
    {
        return $request->user()->is_super_admin || $this->gate()->canSeeFinance($request->user(), $project);
    }

    public function index(Request $request, Project $project): Response
    {
        $this->view($project);
        $finance = $this->finance($request, $project);
        $memberships = $this->gate()->memberships($request->user(), $project);
        $headOf = $memberships->where('level', 1)->pluck('unit_id')->filter()->all();
        $mine = $memberships->pluck('id')->all();

        $expenses = Expense::with(['unit:id,title,color', 'line:id,title', 'requester.user', 'requester.unit', 'approval.steps.approver.user', 'approval.requester.user', 'media'])
            ->where('project_id', $project->id)
            ->when(! $finance, fn ($q) => $q->where(fn ($w) => $w->whereIn('requested_by', $mine)->orWhereIn('unit_id', $headOf ?: [0])))
            ->latest()->limit(300)->get();
        $lines = $finance ? $project->budgetLines()->with('unit:id,title,color')->get() : collect();
        $spent = Expense::where('project_id', $project->id)->whereIn('status', ['approved', 'paid'])->selectRaw('budget_line_id, unit_id, sum(amount) as total')->groupBy('budget_line_id', 'unit_id')->get();

        return $this->render($project, 'Budget/Index', [
            'finance' => $finance,
            'lines' => $lines->map(fn (BudgetLine $l) => $l->only('id', 'title', 'planned', 'unit_id') + ['unit' => $l->unit?->only('title', 'color'), 'spent' => (int) $spent->where('budget_line_id', $l->id)->sum('total')]),
            'byUnit' => $finance ? $project->units()->where('is_active', true)->get(['id', 'title', 'color'])->map(fn ($u) => $u->only('id', 'title', 'color') + [
                'planned' => (int) $lines->where('unit_id', $u->id)->sum('planned'), 'spent' => (int) $spent->where('unit_id', $u->id)->sum('total'),
            ])->filter(fn ($u) => $u['planned'] || $u['spent'])->values() : [],
            'totals' => $finance ? ['planned' => (int) $lines->sum('planned'), 'spent' => (int) $spent->sum('total'),
                'pending' => (int) Expense::where('project_id', $project->id)->where('status', 'pending')->sum('amount'),
                'petty' => (int) Expense::where('project_id', $project->id)->where('kind', 'petty_cash')->whereIn('status', ['approved', 'paid'])->sum('amount')] : null,
            'expenses' => $expenses->map(fn (Expense $e) => $e->only('id', 'title', 'amount', 'kind', 'status', 'unit_id', 'budget_line_id', 'created_at') + [
                'spent_on' => $e->spent_on?->toDateString(), 'unit' => $e->unit?->only('title', 'color'), 'line' => $e->line?->title, 'requester' => $e->requester?->card(),
                'approval' => $e->approval ? ApprovalController::card($e->approval) : null, 'files' => $e->media->map(fn ($m) => MediaService::card($m)),
                'mine' => in_array($e->requested_by, $mine, true),
            ]),
            'units' => $project->units()->where('is_active', true)->get(['id', 'title', 'color']),
            'lineOptions' => $project->budgetLines()->get(['id', 'title', 'unit_id']),
            'myUnits' => $memberships->pluck('unit_id')->filter()->unique()->values(),
        ]);
    }

    public function saveLine(Request $request, Project $project, ?BudgetLine $line = null): RedirectResponse
    {
        abort_unless($this->finance($request, $project), 403);
        abort_if($line && $line->project_id !== $project->id, 404);
        $data = $request->validate(['title' => ['required', 'string', 'max:150'], 'planned' => ['required', 'integer', 'min:0'], 'unit_id' => ['nullable', 'integer']]);
        $data['unit_id'] = $project->units()->find($data['unit_id'] ?? null)?->id;
        $line ? $line->update($data) : $project->budgetLines()->create($data + ['tenant_id' => $project->tenant_id]);

        return back()->with('success', 'سرفصل بودجه ذخیره شد.');
    }

    public function destroyLine(Request $request, Project $project, BudgetLine $line): RedirectResponse
    {
        abort_unless($this->finance($request, $project) && $line->project_id === $project->id, 403);
        $line->delete();

        return back();
    }

    public function storeExpense(Request $request, Project $project, ApprovalService $approvals, MediaService $media): RedirectResponse
    {
        $this->view($project);
        $this->writable();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'amount' => ['required', 'integer', 'min:1000'], 'kind' => ['required', 'in:invoice,petty_cash'],
            'unit_id' => ['nullable', 'integer'], 'budget_line_id' => ['nullable', 'integer'], 'spent_on' => ['nullable', 'date'], 'urgent' => ['boolean'],
            'files' => ['nullable', 'array', 'max:10'], 'files.*' => MediaService::RULE,
        ]);
        $me = $this->me($project, $data['unit_id'] ?? null);
        $data['unit_id'] = $project->units()->find($data['unit_id'] ?? $me->unit_id)?->id;
        $data['budget_line_id'] = $project->budgetLines()->find($data['budget_line_id'] ?? null)?->id;
        $expense = Expense::create(collect($data)->only('title', 'amount', 'kind', 'unit_id', 'budget_line_id', 'spent_on')->all() + ['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'requested_by' => $me->id, 'status' => 'pending']);
        foreach ($request->file('files') ?? [] as $file) {
            $media->store($file, $project, $me, $expense, $expense->unit_id, false);
        }
        $label = $data['kind'] === 'petty_cash' ? 'تنخواه' : 'هزینه';
        $approval = $approvals->submit($expense, $me, $label.': '.$expense->title.' — '.number_format($expense->amount).' تومان', RequestType::where('project_id', $project->id)->where('key', 'expense')->first(), (bool) ($data['urgent'] ?? false));
        if ($approval->status === 'approved') {
            $expense->update(['status' => 'approved']);
        }

        return back()->with('success', 'درخواست هزینه ثبت و وارد زنجیره‌ی تأیید شد.');
    }

    /** Accountant marks an approved expense as paid. */
    public function pay(Request $request, Project $project, Expense $expense): RedirectResponse
    {
        abort_unless($expense->project_id === $project->id, 404);
        abort_unless($request->user()->is_super_admin || $this->gate()->hasRole($request->user(), $project, ProjectAccess::FINANCE), 403);
        abort_unless($expense->status === 'approved', 422, 'فقط هزینه‌ی تأییدشده پرداخت می‌شود.');
        $expense->update(['status' => 'paid']);

        return back()->with('success', 'پرداخت ثبت شد.');
    }

    public function destroyExpense(Request $request, Project $project, Expense $expense): RedirectResponse
    {
        abort_unless($expense->project_id === $project->id, 404);
        $mine = $this->gate()->memberships($request->user(), $project)->pluck('id')->contains($expense->requested_by);
        abort_unless(($mine && $expense->status === 'pending') || $this->finance($request, $project), 403);
        $expense->approval?->delete();
        $expense->delete();

        return back();
    }
}
