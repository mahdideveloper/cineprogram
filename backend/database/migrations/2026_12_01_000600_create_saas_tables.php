<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Everything about a plan is edited in the admin panel; nothing is hardcoded.
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('title');
            $table->string('tagline')->nullable();
            $table->unsignedBigInteger('price_monthly')->default(0); // toman
            $table->unsignedBigInteger('price_yearly')->default(0);
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->json('limits')->nullable(); // projects, users, storage_gb, sms_per_month, backups_per_month
            $table->json('modules')->nullable(); // gantt, kanban, stripboard, call_sheet, call_time, budget, mobile, custom_domain
            $table->json('features')->nullable(); // marketing bullet list
            $table->boolean('is_public')->default(true);
            $table->boolean('is_highlighted')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedTinyInteger('percent')->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used')->default(0);
            $table->date('expires_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->string('cycle')->default('monthly'); // monthly, yearly
            $table->string('status')->default('active'); // trial, active, grace, expired, cancelled
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->unique();
            $table->string('cycle')->default('monthly');
            $table->string('kind')->default('new'); // new, renew, upgrade, downgrade
            $table->bigInteger('subtotal');
            $table->bigInteger('discount')->default(0);
            $table->bigInteger('credit')->default(0); // proration credit
            $table->bigInteger('total');
            $table->string('status')->default('unpaid'); // unpaid, paid, cancelled
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 20);
            $table->bigInteger('amount'); // rial (gateway unit)
            $table->string('track_id')->nullable()->index();
            $table->string('ref_number')->nullable();
            $table->string('card_number')->nullable();
            $table->string('status')->default('pending'); // pending, paid, failed
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        // Workspace exports (end of contract or on demand) and full-system backups.
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind'); // tenant, project, contract_end, system_backup
            $table->string('status')->default('queued'); // queued, running, ready, failed, expired
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('download_token', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['exports', 'payments', 'invoices', 'subscriptions', 'coupons', 'plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
