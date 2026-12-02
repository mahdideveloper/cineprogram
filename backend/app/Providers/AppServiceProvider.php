<?php

namespace App\Providers;

use App\Models\Approval;
use App\Models\CallTime;
use App\Models\CastMember;
use App\Models\Expense;
use App\Models\Location;
use App\Models\Media;
use App\Models\Message;
use App\Models\ModuleRecord;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Report;
use App\Models\Scene;
use App\Models\ScriptVersion;
use App\Models\ShootDay;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\Notify\ExpoPushGateway;
use App\Services\Notify\LogPushGateway;
use App\Services\Notify\PushGateway;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\ZibalGateway;
use App\Services\Projects\ProjectGate;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsIrGateway;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(ProjectGate::class);

        $this->app->bind(SmsGateway::class, fn () => config('cineprogram.sms.driver') === 'smsir'
            ? new SmsIrGateway(config('cineprogram.sms.smsir'))
            : new LogSmsGateway);

        $this->app->bind(PushGateway::class, fn () => config('cineprogram.push.driver') === 'expo'
            ? new ExpoPushGateway
            : new LogPushGateway);

        $this->app->bind(PaymentGateway::class, fn () => config('cineprogram.payment.driver') === 'zibal'
            ? new ZibalGateway(config('cineprogram.payment.zibal'))
            : new FakePaymentGateway);
    }

    public function boot(): void
    {

        // Short, stable names in polymorphic columns (approvals, links, media, comments).
        Relation::enforceMorphMap([
            'user' => User::class,
            'project' => Project::class,
            'unit' => Unit::class,
            'member' => ProjectMember::class,
            'report' => Report::class,
            'ticket' => Ticket::class,
            'media' => Media::class,
            'location' => Location::class,
            'scene' => Scene::class,
            'cast' => CastMember::class,
            'shoot_day' => ShootDay::class,
            'message' => Message::class,
            'approval' => Approval::class,
            'call_time' => CallTime::class,
            'task' => Task::class,
            'module_record' => ModuleRecord::class,
            'script_version' => ScriptVersion::class,
            'tenant' => Tenant::class,
            'expense' => Expense::class,
        ]);
    }
}
