<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\Project\ScheduleController;
use App\Models\CallTime;
use App\Models\Consent;
use App\Models\Expense;
use App\Models\Export;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\ProjectMember;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\User;
use App\Services\Backup\ExportService;
use App\Services\Billing\BillingService;
use App\Services\CallTimes\CallTimeService;
use App\Services\Projects\ApprovalService;
use App\Services\Sms\LogSmsGateway;
use App\Services\Workspaces\WorkspaceService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CoreFlowsTest extends CineTestCase
{
    public function test_otp_login_creates_a_session(): void
    {
        $this->post(route('login.otp'), ['phone' => '09120000002'])->assertRedirect();
        $code = preg_replace('/\D/', '', end(LogSmsGateway::$sent)['text']);
        $this->post(route('login.verify'), ['phone' => '09120000002', 'code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($this->user('09120000002'));
    }

    public function test_wrong_otp_is_rejected(): void
    {
        $this->post(route('login.otp'), ['phone' => '09120000002']);
        $this->post(route('login.verify'), ['phone' => '09120000002', 'code' => '00000'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_other_workspace_cannot_reach_a_project(): void
    {
        $outsider = User::create(['name' => 'بیرونی', 'phone' => '09350000000']);
        $other = app(WorkspaceService::class)->create($outsider, 'استودیو دیگر', 'other');
        app(TenantContext::class)->set($other);

        $this->actingAs($outsider)->withSession(['tenant_id' => $other->id])
            ->get(route('projects.show', $this->project()->id))->assertNotFound();
    }

    public function test_help_page_lists_every_unit_template(): void
    {
        $res = $this->as('09120000005')->get(route('help', ['topic' => 'unit:camera']))->assertOk();
        $res->assertInertia(fn ($page) => $page->component('Help/Index', false)->where('topic', 'unit:camera')
            ->has('units', count(config('film_units'))));
    }

    public function test_phone_numbers_of_other_members_are_never_sent(): void
    {
        $res = $this->as('09120000001')->get(route('members.index', $this->project()->id));
        $body = $res->getContent();
        $this->assertStringContainsString('09120000001', $body, 'own phone is shown to its owner');
        foreach (['09120000002', '09120000005', '09120000015'] as $phone) {
            $this->assertStringNotContainsString($phone, $body);
        }
    }

    public function test_approval_chain_runs_to_the_final_approver(): void
    {
        $p = $this->project();
        app(TenantContext::class)->set($this->tenant());
        $requester = ProjectMember::where('project_id', $p->id)->whereHas('user', fn ($q) => $q->where('phone', '09120000006'))->first();
        $expense = Expense::create(['tenant_id' => $p->tenant_id, 'project_id' => $p->id, 'unit_id' => $requester->unit_id, 'requested_by' => $requester->id, 'title' => 'تست', 'amount' => 5000000]);
        $approvals = app(ApprovalService::class);
        $a = $approvals->submit($expense, $requester, 'هزینه‌ی تست', $p->requestTypes()->where('key', 'expense')->first());

        $this->assertGreaterThan(1, $a->steps->count(), 'member → head → … → producer');
        while ($step = $a->currentStep()) {
            $a = $approvals->act($a, $step->approver, 'approve');
        }
        $this->assertSame('approved', $a->status);
        $this->assertSame('approved', $expense->fresh()->status);
        $this->assertSame('producer', $a->steps->last()->approver->access_role);
    }

    public function test_return_requires_a_reason(): void
    {
        $p = $this->project();
        app(TenantContext::class)->set($this->tenant());
        $loc = Location::where('project_id', $p->id)->first();
        $m = ProjectMember::where('project_id', $p->id)->whereHas('user', fn ($q) => $q->where('phone', '09120000006'))->first();
        $a = app(ApprovalService::class)->submit($loc, $m, 'لوکیشن');
        $this->expectException(ValidationException::class);
        app(ApprovalService::class)->act($a, $a->currentStep()->approver, 'return');
    }

    public function test_fake_payment_activates_the_subscription(): void
    {
        $tenant = $this->tenant();
        $plan = Plan::where('slug', 'feature')->first() ?? Plan::first();
        $billing = app(BillingService::class);
        $result = $billing->checkout($tenant, $plan, 'monthly', null, 'http://localhost/billing/callback', null);

        if ($result['redirect']) {
            parse_str((string) parse_url($result['redirect'], PHP_URL_QUERY), $q);
            $payment = $billing->verify($q['trackId'] ?? Payment::withoutGlobalScopes()->latest('id')->value('track_id'));
            $this->assertSame('paid', $payment->status);
        }
        $this->assertSame('paid', Invoice::withoutGlobalScopes()->find($result['invoice']->id)->status);
        $this->assertTrue(Subscription::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('plan_id', $plan->id)->exists());
    }

    public function test_project_export_produces_a_zip(): void
    {
        Storage::fake('local');
        $p = $this->project();
        $export = Export::create(['tenant_id' => $p->tenant_id, 'project_id' => $p->id, 'kind' => 'project', 'status' => 'queued', 'disk' => 'local']);
        $done = app(ExportService::class)->run($export);
        $this->assertSame('ready', $done->status, (string) $done->error);
        Storage::disk($done->disk)->assertExists($done->path);
    }

    public function test_call_time_tracking_respects_consent_window_and_geofence(): void
    {
        $p = $this->project();
        app(TenantContext::class)->set($this->tenant());
        $calls = app(CallTimeService::class);
        $ct = CallTime::with('member.user', 'shootDay.location')->whereHas('shootDay', fn ($q) => $q->whereNotNull('location_id'))->first();
        $loc = $ct->shootDay->location;
        $loc->update(['lat' => 35.70, 'lng' => 51.40]);
        $ct->update(['call_at' => now()->addMinutes(30), 'arrived_at' => null, 'location_id' => null]);
        $ct->member->user->consents()->delete();

        try {
            $calls->ping($ct->fresh(), 35.75, 51.45);
            $this->fail('ping without consent must be refused');
        } catch (ValidationException) {
        }

        Consent::create(['user_id' => $ct->member->user_id, 'type' => CallTimeService::CONSENT, 'accepted_at' => now()]);
        $far = $calls->ping($ct->fresh(), 35.75, 51.45);
        $this->assertSame('en_route', $far->status);
        $this->assertGreaterThan(0, $far->eta_minutes);

        $near = $calls->ping($ct->fresh(), 35.7001, 51.4001);
        $this->assertSame('arrived', $near->status);
        $this->assertNotNull($near->arrived_at);

        // Outside the window nothing is stored.
        $ct->update(['call_at' => now()->addDays(2), 'arrived_at' => null, 'status' => 'confirmed']);
        $before = $ct->pings()->count();
        $calls->ping($ct->fresh(), 35.75, 51.45);
        $this->assertSame($before, $ct->pings()->count());
    }

    public function test_critical_path_follows_the_longest_dependency_chain(): void
    {
        $p = $this->project();
        app(TenantContext::class)->set($this->tenant());
        $tasks = Task::with('dependsOn')->where('project_id', $p->id)->where('on_gantt', true)->whereNotNull('phase_id')->whereNotNull('starts_on')->get();
        $critical = app(ScheduleController::class)->criticalPath($tasks);
        $titles = $tasks->whereIn('id', $critical)->pluck('title')->all();
        $this->assertContains('فیلمبرداری اصلی', $titles);
        $this->assertContains('صداگذاری و میکس', $titles);
        $this->assertNotContains('اصلاح رنگ', $titles, 'the shorter branch is not critical');
    }

    public function test_unit_head_sets_call_times_only_for_own_unit(): void
    {
        $p = $this->project();
        app(TenantContext::class)->set($this->tenant());
        $head = ProjectMember::where('project_id', $p->id)->where('level', 1)->whereNotIn('access_role', ['producer', 'director', 'production_manager', 'planner'])->with('user')->first();
        $outsider = ProjectMember::where('project_id', $p->id)->where('unit_id', '!=', $head->unit_id)->first();
        $day = $p->shootDays()->first();

        $this->as($head->user->phone)->post(route('calltimes.save', [$p->id, $day->id]), ['entries' => [['member_id' => $outsider->id, 'time' => '05:15']]])->assertRedirect();
        $this->assertNotSame('05:15', optional(CallTime::where('shoot_day_id', $day->id)->where('member_id', $outsider->id)->first())->call_at?->format('H:i'));
    }

    public function test_every_project_page_renders(): void
    {
        $p = $this->project();
        $day = $p->shootDays()->first();
        $this->as('09120000001');
        foreach (['projects.show', 'members.index', 'approvals.index', 'locations.index', 'chat.index', 'scripts.index', 'stripboard.index', 'schedule.index', 'calltimes.index', 'calltimes.mine', 'budget.index', 'credits.index'] as $name) {
            $this->get(route($name, $p->id))->assertOk();
        }
        $this->get(route('callsheet.show', [$p->id, $day->id]))->assertOk();
    }
}
