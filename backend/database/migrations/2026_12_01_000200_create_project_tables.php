<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20);
            $table->string('push_token')->unique();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type')->default('feature'); // feature, short, series, documentary, commercial
            $table->text('logline')->nullable();
            $table->string('stage')->default('pre'); // pre, production, post, release, done
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->foreignId('producer_id')->constrained('users');
            $table->string('cover_path')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('title');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('title');
            $table->string('color', 9)->default('#64748b');
            $table->string('icon', 30)->default('folder');
            $table->boolean('creative')->default(false);
            $table->json('stages')->nullable();
            $table->json('modules')->nullable(); // enabled unit-specific modules
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['project_id', 'key']);
        });

        Schema::create('sub_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('sub_groups')->nullOnDelete();
            $table->string('title');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('project_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('sub_group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedTinyInteger('level')->default(3); // 1 unit head, 2 sub-group head, 3 member
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sub_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_role_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('project_members')->nullOnDelete();
            $table->string('access_role')->default('member');
            $table->unsignedTinyInteger('level')->default(3);
            $table->string('title')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'user_id', 'unit_id']);
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('phone', 20);
            $table->string('name')->nullable();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sub_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_role_id')->nullable()->constrained()->nullOnDelete();
            $table->string('access_role')->default('member');
            $table->string('token', 64)->unique();
            $table->foreignId('invited_by')->constrained('users');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('request_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('title');
            $table->string('review_role')->default('production_manager'); // director | production_manager
            $table->string('final_approver')->default('producer'); // producer | director | production_manager
            $table->timestamps();
            $table->unique(['project_id', 'key']);
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->morphs('approvable');
            $table->foreignId('request_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requester_id')->constrained('project_members')->cascadeOnDelete();
            $table->string('title');
            $table->string('status')->default('pending'); // pending, approved, rejected, returned
            $table->boolean('urgent')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approval_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');
            $table->string('label');
            $table->foreignId('approver_id')->nullable()->constrained('project_members')->nullOnDelete();
            $table->string('status')->default('waiting'); // waiting, pending, approved, rejected, returned, skipped
            $table->text('reason')->nullable();
            $table->foreignId('acted_by')->nullable()->constrained('project_members')->nullOnDelete();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['approval_steps', 'approvals', 'request_types', 'invitations', 'project_members', 'project_roles', 'sub_groups', 'units', 'phases', 'projects', 'devices'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
