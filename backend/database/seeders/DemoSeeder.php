<?php

namespace Database\Seeders;

use App\Http\Controllers\Web\Project\KanbanController;
use App\Models\Board;
use App\Models\BudgetLine;
use App\Models\CallTime;
use App\Models\CastMember;
use App\Models\Expense;
use App\Models\Location;
use App\Models\Message;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Report;
use App\Models\RequestType;
use App\Models\Scene;
use App\Models\ShootDay;
use App\Models\Sprint;
use App\Models\Strip;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Messaging\ConversationService;
use App\Services\Projects\ApprovalService;
use App\Services\Projects\MembershipService;
use App\Services\Projects\ProjectTemplateService;
use App\Services\Workspaces\WorkspaceService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * A believable demo production ("آخرین قاب") so every screen has data.
 * Log in locally with 09120000001 (producer); in local mode the OTP code is shown on screen.
 */
class DemoSeeder extends Seeder
{
    private Project $project;

    public function run(): void
    {
        if (User::where('phone', '09120000001')->exists()) {
            return;
        }
        $producer = User::create(['name' => 'مهرداد کریمی', 'phone' => '09120000001', 'phone_verified_at' => now()]);
        $tenant = app(WorkspaceService::class)->create($producer, 'فیلم‌سازان نور', 'noor');

        app(TenantContext::class)->run($tenant, function () use ($tenant, $producer) {
            $this->project = app(ProjectTemplateService::class)->create($tenant, $producer, [
                'title' => 'آخرین قاب', 'type' => 'feature', 'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonths(4)->toDateString(),
                'logline' => 'فیلمبرداری پیر که بینایی‌اش را از دست می‌دهد، تصمیم می‌گیرد آخرین فیلمش را در خانه‌ی کودکی‌اش در شمال بسازد.',
            ]);
            $this->project->update(['stage' => 'production']);
            $this->people();
            $this->content();
        });
    }

    private function people(): void
    {
        $m = app(MembershipService::class);
        $people = [
            ['09120000002', 'سپیده نوری', 'directing', 1, 'director'],
            ['09120000003', 'آرش صالحی', 'production_management', 1, 'production_manager'],
            ['09120000004', 'نگار امینی', 'production_management', 'برنامه‌ریز', 'planner'],
            ['09120000005', 'بهرام فرهادی', 'camera', 1, 'unit_head'],
            ['09120000006', 'لیلا حسینی', 'art', 1, 'unit_head'],
            ['09120000007', 'کاوه مرادی', 'locations', 1, 'unit_head'],
            ['09120000008', 'مینا رحیمی', 'costume', 1, 'unit_head'],
            ['09120000009', 'رضا تهرانی', 'sound', 1, 'unit_head'],
            ['09120000010', 'هانیه کاظمی', 'makeup', 1, 'unit_head'],
            ['09120000011', 'امیر جلالی', 'cast', null, 'actor'],
            ['09120000012', 'الناز شریفی', 'cast', null, 'actor'],
            ['09120000013', 'پویا عسگری', 'directing', 'دستیار اول کارگردان', 'subgroup_head'],
            ['09120000014', 'سارا ملکی', 'accounting', 1, 'accountant'],
            ['09120000015', 'دانیال رستمی', 'art', 3, 'member'],
            ['09120000016', 'فرزانه یزدانی', 'editing', 1, 'unit_head'],
            ['09120000017', 'کیان اکبری', 'lighting', 1, 'unit_head'],
            ['09120000018', 'نسیم قربانی', 'stills', 1, 'unit_head'],
        ];
        foreach ($people as [$phone, $name, $unitKey, $role, $access]) {
            $user = User::create(['name' => $name, 'phone' => $phone, 'phone_verified_at' => now()]);
            $unit = $this->project->units()->where('key', $unitKey)->first();
            $roleModel = match (true) {
                is_int($role) => $unit->roles()->where('level', $role)->orderBy('id')->first(),
                is_string($role) => $unit->roles()->where('title', $role)->first(),
                default => $unit->roles()->where('level', 3)->first(),
            };
            $m->add($this->project, $user, ['unit_id' => $unit->id, 'project_role_id' => $roleModel?->id, 'access_role' => $access]);
        }
    }

    private function member(string $phone): ProjectMember
    {
        return ProjectMember::where('project_id', $this->project->id)->whereHas('user', fn ($q) => $q->where('phone', $phone))->first();
    }

    private function content(): void
    {
        $p = $this->project;
        $base = ['tenant_id' => $p->tenant_id, 'project_id' => $p->id];

        $locs = collect([
            ['خانه‌ی قدیمی لاهیجان', 'لاهیجان، محله‌ی شعربافان', 37.2069, 50.0039, 'approved', 'granted', 45000000],
            ['کافه‌ی نادری', 'تهران، خیابان جمهوری', 35.6976, 51.4149, 'approved', 'requested', 12000000],
            ['ساحل چمخاله', 'لنگرود، چمخاله', 37.2195, 50.2726, 'scouted', 'none', null],
            ['بیمارستان متروکه', 'تهران، شهرری', 35.5951, 51.4361, 'backup', 'requested', 20000000],
        ])->map(fn ($l) => Location::create($base + ['title' => $l[0], 'address' => $l[1], 'lat' => $l[2], 'lng' => $l[3], 'status' => $l[4], 'permit_status' => $l[5], 'rent_cost' => $l[6], 'created_by' => $this->member('09120000007')->id, 'notes' => 'نور طبیعی خوب از پنجره‌های غربی، برق سه‌فاز موجود، پارکینگ برای دو خودرو.']));

        $amir = CastMember::create($base + ['member_id' => $this->member('09120000011')->id, 'name' => 'امیر جلالی', 'character_name' => 'منصور', 'category' => 'lead', 'status' => 'cast']);
        $elnaz = CastMember::create($base + ['member_id' => $this->member('09120000012')->id, 'name' => 'الناز شریفی', 'character_name' => 'گلاره', 'category' => 'lead', 'status' => 'cast']);

        $headings = ['خانه‌ی منصور - اتاق تاریک‌خانه', 'کافه - میز کنار پنجره', 'ساحل - طلوع', 'خانه‌ی منصور - حیاط', 'بیمارستان - راهرو', 'کافه - پیشخوان', 'خانه‌ی منصور - پشت‌بام', 'ساحل - شب', 'خانه‌ی منصور - آشپزخانه', 'جاده‌ی شمال - داخل ماشین', 'بیمارستان - اتاق دکتر', 'خانه‌ی منصور - اتاق خواب'];
        $locFor = [0, 1, 2, 0, 3, 1, 0, 2, 0, null, 3, 0];
        $scenes = collect($headings)->map(fn ($h, $i) => tap(Scene::create($base + [
            'number' => (string) ($i + 1), 'heading' => $h, 'int_ext' => in_array($i, [2, 3, 6, 7], true) ? 'ext' : 'int', 'day_night' => in_array($i, [7, 11], true) ? 'night' : 'day',
            'location_id' => isset($locFor[$i]) && $locFor[$i] !== null ? $locs[$locFor[$i]]->id : null, 'pages' => [1.5, 2.25, 0.75, 1, 3, 1.25, 2, 1.5, 0.5, 2.75, 1.75, 1][$i],
            'synopsis' => 'منصور و گلاره درباره‌ی آخرین فیلم حرف می‌زنند.', 'sort' => $i,
        ]), fn ($s) => $s->cast()->sync($i % 3 === 2 ? [$amir->id] : [$amir->id, $elnaz->id])));

        $days = collect(range(0, 5))->map(fn ($d) => ShootDay::create($base + [
            'date' => now()->addDays($d)->toDateString(), 'day_number' => $d + 1, 'location_id' => $locs[$d % 3]->id,
            'general_call' => '07:00', 'wrap_estimate' => '19:00', 'status' => $d === 0 ? 'published' : 'planned', 'published_at' => $d === 0 ? now() : null,
        ]));
        // Breakdown items and two script revisions.
        $u = fn ($key) => $p->units()->where('key', $key)->value('id');
        foreach ([
            [0, 'props', 'سه دوربین آنالوگ دهه‌ی ۶۰', 3, 'art', 'sourcing'], [0, 'set_dressing', 'لامپ قرمز تاریک‌خانه', 1, 'art', 'ready'], [0, 'costume', 'جلیقه‌ی پشمی منصور', 1, 'costume', 'ready'],
            [1, 'props', 'فنجان‌های چای استکانی', 4, 'art', 'ready'], [1, 'extras', 'مشتری‌های کافه', 8, 'directing', 'needed'],
            [2, 'camera', 'دالی و ریل ساحلی', 1, 'camera', 'sourcing'], [2, 'sfx', 'دود و مه صبحگاهی', 1, 'sfx_stunts', 'needed'], [2, 'makeup', 'گریم پیری گلاره', 1, 'makeup', 'needed'],
            [4, 'vehicle', 'آمبولانس قدیمی', 1, 'production_management', 'sourcing'], [7, 'vfx', 'آسمان پرستاره', 1, 'vfx', 'needed'],
        ] as [$si, $cat, $name, $qty, $unit, $status]) {
            \App\Models\BreakdownElement::create(['tenant_id' => $p->tenant_id, 'scene_id' => $scenes[$si]->id, 'category' => $cat, 'name' => $name, 'quantity' => $qty, 'unit_id' => $u($unit), 'status' => $status]);
        }
        $writer = $this->member('09120000002');
        \App\Models\ScriptVersion::create($base + ['label' => 'نسخه‌ی اول', 'revision_color' => 'white', 'created_by' => $writer->id, 'change_notes' => 'نسخه‌ی اولیه برای روخوانی', 'content' => "۱. داخلی - خانه‌ی منصور - اتاق تاریک‌خانه - شب\n\nنور قرمز. منصور فیلم‌ها را در محلول تکان می‌دهد.\n\nمنصور\nاین آخرین قابه، گلاره.\n\nگلاره\n(آرام)\nهمیشه همینو می‌گی."]);
        \App\Models\ScriptVersion::create($base + ['label' => 'بازنویسی دوم', 'revision_color' => 'blue', 'created_by' => $writer->id, 'change_notes' => 'سکانس ساحل به طلوع منتقل شد؛ دیالوگ‌های گلاره کوتاه‌تر شد.', 'content' => "۱. داخلی - خانه‌ی منصور - اتاق تاریک‌خانه - شب\n\nنور قرمز. منصور با دست‌های لرزان فیلم‌ها را در محلول تکان می‌دهد. روی دیوار، ردیفی از عکس‌های خیس.\n\nمنصور\nاین آخرین قابه، گلاره.\n\nگلاره\n(از پشت در)\nهمیشه همینو می‌گی.\n\nبرش به:\n\n۳. خارجی - ساحل - طلوع\n\nمه روی آب. منصور دوربین را روی سه‌پایه می‌گذارد."]);

        $scenes->each(fn ($s, $i) => Strip::create(['tenant_id' => $p->tenant_id, 'shoot_day_id' => $days[intdiv($i, 2)]->id, 'scene_id' => $s->id, 'sort' => $i % 2, 'estimated_minutes' => 150]));

        $p->members()->with('user')->get()->unique('user_id')->each(function ($m, $i) use ($days) {
            $call = $days[0]->date->copy()->setTime(6, 0)->addMinutes(($i % 5) * 15);
            CallTime::create(['tenant_id' => $m->tenant_id, 'shoot_day_id' => $days[0]->id, 'member_id' => $m->id, 'set_by' => $this->member('09120000004')->id,
                'call_at' => $call, 'status' => ['notified', 'confirmed', 'confirmed', 'en_route', 'scheduled'][$i % 5], 'confirmed_at' => $i % 5 === 1 || $i % 5 === 2 ? now() : null]);
        });

        $art = $p->units()->where('key', 'art')->first();
        $camera = $p->units()->where('key', 'camera')->first();
        $approvals = app(ApprovalService::class);
        $r1 = Report::create($base + ['unit_id' => $art->id, 'author_id' => $this->member('09120000015')->id, 'kind' => 'progress', 'title' => 'ساخت دکور تاریک‌خانه ۷۰٪ آماده است', 'body' => "قفسه‌ها و میز ظهور نصب شد.\nنورپردازی قرمز تاریک‌خانه فردا تست می‌شود.", 'progress' => 70, 'status' => 'pending']);
        $r1->linkTo($scenes[0]);
        $r1->linkTo($locs[0]);
        $approvals->submit($r1, $this->member('09120000015'), $r1->title, RequestType::where('project_id', $p->id)->where('key', 'creative')->first());
        Report::create($base + ['unit_id' => $camera->id, 'author_id' => $this->member('09120000005')->id, 'kind' => 'daily', 'title' => 'تست لنزهای آنامورفیک', 'body' => 'تست لنزها در نور روز انجام شد؛ فلر مطلوب کارگردان به دست آمد.', 'progress' => 100, 'status' => 'submitted']);
        Report::create($base + ['unit_id' => $art->id, 'author_id' => $this->member('09120000006')->id, 'kind' => 'issue', 'title' => 'کمبود اکسسوار دوربین‌های قدیمی', 'body' => 'برای سکانس ۱ به سه دوربین آنالوگ دهه‌ی ۶۰ نیاز داریم.', 'urgent' => true, 'status' => 'submitted']);

        Ticket::create($base + ['unit_id' => $art->id, 'target_unit_id' => $p->units()->where('key', 'production_management')->value('id'), 'author_id' => $this->member('09120000006')->id, 'assignee_id' => $this->member('09120000003')->id, 'title' => 'خرید سه دوربین آنالوگ برای سکانس ۱', 'body' => 'ترجیحاً زنیت یا پراکتیکا.', 'priority' => 'high', 'status' => 'open']);
        Ticket::create($base + ['unit_id' => $camera->id, 'target_unit_id' => $p->units()->where('key', 'lighting')->value('id'), 'author_id' => $this->member('09120000005')->id, 'title' => 'هماهنگی نور شب ساحل', 'priority' => 'normal', 'status' => 'in_progress']);

        $board = Board::create($base + ['unit_id' => $art->id, 'title' => 'کانبان طراحی صحنه']);
        KanbanController::boardData($board);
        $cols = $board->columns()->get();
        foreach ([['رنگ‌آمیزی دیوارهای حیاط', 0], ['ساخت قفسه‌های تاریک‌خانه', 1], ['اجاره‌ی مبلمان دهه‌ی ۶۰', 1], ['تأیید پالت رنگ با کارگردان', 2], ['طراحی پلان دکور', 3]] as $i => [$title, $c]) {
            Task::create($base + ['unit_id' => $art->id, 'board_column_id' => $cols[$c]->id, 'title' => $title, 'assignee_id' => $this->member('09120000015')->id, 'due_on' => now()->addDays($i + 1), 'sort' => $i, 'on_gantt' => true, 'starts_on' => now()->subDays(3 - $i)]);
        }

        // Gantt: phase dates, a dependency chain (critical path) and milestones; one pre-production sprint.
        $ph = $p->phases()->get()->keyBy('key');
        $ph['pre']->update(['starts_on' => now()->subDays(40), 'ends_on' => now()->addDays(1)]);
        $ph['production']->update(['starts_on' => now()->addDays(2), 'ends_on' => now()->addDays(14)]);
        $ph['post']->update(['starts_on' => now()->addDays(15), 'ends_on' => now()->addDays(75)]);
        $ph['release']->update(['starts_on' => now()->addDays(76), 'ends_on' => now()->addDays(110)]);
        $g = fn ($phase, $unit, $title, $from, $to, $progress = 0, $milestone = false) => Task::create($base + ['phase_id' => $ph[$phase]->id, 'unit_id' => $p->units()->where('key', $unit)->value('id'), 'title' => $title, 'starts_on' => now()->addDays($from), 'due_on' => now()->addDays($to), 'progress' => $progress, 'is_milestone' => $milestone, 'on_gantt' => true]);
        Task::where('project_id', $p->id)->whereNotNull('board_column_id')->update(['phase_id' => $ph['pre']->id]);
        $t1 = $g('pre', 'writing', 'قفل نسخه‌ی نهایی فیلمنامه', -40, -25, 100);
        $t2 = $g('pre', 'casting', 'انتخاب بازیگران اصلی', -24, -10, 100);
        $t3 = $g('pre', 'locations', 'قطعی‌کردن لوکیشن‌ها و مجوزها', -20, -3, 90);
        $t4 = $g('pre', 'directing', 'دکوپاژ و استوری‌بورد', -12, 0, 70);
        $t5 = $g('pre', 'producing', 'شروع فیلمبرداری', 2, 2, 0, true);
        $t6 = $g('production', 'camera', 'فیلمبرداری اصلی', 2, 14, 0);
        $t7 = $g('post', 'editing', 'تدوین نسخه‌ی اول', 15, 45);
        $t8 = $g('post', 'color', 'اصلاح رنگ', 46, 58);
        $t9 = $g('post', 'post_sound', 'صداگذاری و میکس', 46, 70);
        $t10 = $g('release', 'distribution', 'نمایش در جشنواره', 80, 80, 0, true);
        foreach ([[$t2, $t1], [$t3, $t1], [$t4, $t2], [$t5, $t3], [$t5, $t4], [$t6, $t5], [$t7, $t6], [$t8, $t7], [$t9, $t7], [$t10, $t9]] as [$a, $b]) {
            $a->dependsOn()->attach($b->id);
        }
        $sprint = Sprint::create($base + ['title' => 'اسپرینت ۳ — آماده‌سازی نهایی', 'goal' => 'همه‌چیز برای روز اول فیلمبرداری آماده باشد', 'starts_on' => now()->subDays(9), 'ends_on' => now()->addDays(2), 'status' => 'active']);
        foreach ([['تست گریم شخصیت منصور', 5, 6], ['روخوانی با بازیگران', 3, 4], ['تست لنز و نور', 5, 2], ['هماهنگی ترابری روز اول', 2, null], ['بیمه‌ی عوامل', 3, null], ['چک‌لیست ایمنی ساحل', 2, null]] as $i => [$title, $pts, $doneAgo]) {
            Task::create($base + ['sprint_id' => $sprint->id, 'title' => $title, 'points' => $pts, 'progress' => $doneAgo ? 100 : 0, 'completed_at' => $doneAgo ? now()->subDays($doneAgo) : null, 'sort' => $i]);
        }

        $lines = collect([['دکور و صحنه', 'art', 600000000], ['تجهیزات فیلمبرداری', 'camera', 900000000], ['لوکیشن', 'locations', 300000000], ['دستمزد بازیگران', 'cast', 2500000000]])
            ->map(fn ($l) => BudgetLine::create($base + ['title' => $l[0], 'unit_id' => $p->units()->where('key', $l[1])->value('id'), 'planned' => $l[2]]));
        Expense::create($base + ['unit_id' => $art->id, 'budget_line_id' => $lines[0]->id, 'requested_by' => $this->member('09120000006')->id, 'title' => 'چوب و رنگ دکور', 'amount' => 85000000, 'status' => 'approved', 'spent_on' => now()->subDays(4)]);
        Expense::create($base + ['unit_id' => $camera->id, 'budget_line_id' => $lines[1]->id, 'requested_by' => $this->member('09120000005')->id, 'title' => 'اجاره‌ی لنزهای آنامورفیک (۲ هفته)', 'amount' => 240000000, 'status' => 'paid', 'spent_on' => now()->subDays(2)]);

        $chats = app(ConversationService::class);
        $c = $chats->projectConversation($p);
        foreach ([['09120000001', 'سلام به همه‌ی عوامل «آخرین قاب»! فردا اولین روز فیلمبرداری است. آفیش‌ها را در اپ تأیید کنید 🎬'], ['09120000004', 'کال‌شیت روز اول منتشر شد. لطفاً ساعت حضور خودتان را چک کنید.'], ['09120000002', 'سکانس ۱ و ۲ را صبح می‌گیریم. ممنون از تیم طراحی صحنه بابت دکور تاریک‌خانه.']] as [$phone, $body]) {
            Message::create(['tenant_id' => $p->tenant_id, 'conversation_id' => $c->id, 'sender_id' => $this->member($phone)->id, 'body' => $body]);
        }
    }
}
