<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_times', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shoot_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('project_members')->cascadeOnDelete();
            $table->foreignId('set_by')->nullable()->constrained('project_members')->nullOnDelete();
            $table->dateTime('call_at');
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete(); // overrides the day's location
            $table->string('note')->nullable();
            // sent > seen > confirmed > en_route > present | late | absent ; problem
            $table->string('status')->default('scheduled');
            $table->timestamp('confirmed_at')->nullable();
            $table->string('problem')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->unsignedInteger('last_distance_m')->nullable();
            $table->unsignedInteger('eta_minutes')->nullable();
            $table->timestamp('last_ping_at')->nullable();
            $table->boolean('gps_off_warned')->default(false);
            $table->timestamp('escalated_at')->nullable();
            $table->timestamps();
            $table->unique(['shoot_day_id', 'member_id']);
        });

        Schema::create('location_pings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('call_time_id')->constrained()->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('accuracy_m')->nullable();
            $table->decimal('speed_mps', 6, 2)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();
        });

        Schema::create('call_time_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('call_time_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('offset_minutes');
            $table->string('stage')->default('reminder'); // reminder, resend, escalation
            $table->json('channels');
            $table->timestamp('due_at');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['due_at', 'sent_at']);
        });

        // Unit-specific modules (phase 6): config-defined record types per module.
        Schema::create('module_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('module', 40);
            $table->string('type', 40);
            $table->string('title');
            $table->string('status', 30)->nullable();
            $table->json('data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('project_members')->nullOnDelete();
            $table->timestamps();
            $table->index(['project_id', 'module', 'type']);
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->unsignedBigInteger('planned'); // toman
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('budget_line_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by')->constrained('project_members')->cascadeOnDelete();
            $table->string('kind')->default('invoice'); // invoice, petty_cash
            $table->string('title');
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('pending'); // pending, approved, rejected, paid
            $table->date('spent_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['expenses', 'budget_lines', 'module_records', 'call_time_reminders', 'location_pings', 'call_times'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
