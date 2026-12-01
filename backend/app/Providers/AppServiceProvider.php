<?php

namespace App\Providers;

use App\Services\Notify\ExpoPushGateway;
use App\Services\Notify\LogPushGateway;
use App\Services\Notify\PushGateway;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\ZibalGateway;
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
        $this->app->scoped(\App\Services\Projects\ProjectGate::class);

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
            'user' => \App\Models\User::class,
            'project' => \App\Models\Project::class,
            'unit' => \App\Models\Unit::class,
            'member' => \App\Models\ProjectMember::class,
            'report' => \App\Models\Report::class,
            'ticket' => \App\Models\Ticket::class,
            'media' => \App\Models\Media::class,
            'location' => \App\Models\Location::class,
            'scene' => \App\Models\Scene::class,
            'cast' => \App\Models\CastMember::class,
            'shoot_day' => \App\Models\ShootDay::class,
            'message' => \App\Models\Message::class,
            'approval' => \App\Models\Approval::class,
            'call_time' => \App\Models\CallTime::class,
            'task' => \App\Models\Task::class,
            'module_record' => \App\Models\ModuleRecord::class,
            'script_version' => \App\Models\ScriptVersion::class,
            'tenant' => \App\Models\Tenant::class,
            'expense' => \App\Models\Expense::class,
        ]);
    }
}
