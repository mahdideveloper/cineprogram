<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('project_members')->nullOnDelete();
            $table->string('title');
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->string('permit_status')->default('none'); // none, requested, granted, denied
            $table->unsignedBigInteger('rent_cost')->nullable(); // rial
            $table->string('status')->default('scouted'); // scouted, approved, backup, rejected
            $table->timestamps();
        });

        Schema::create('cast_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('project_members')->nullOnDelete();
            $table->string('name');
            $table->string('character_name')->nullable();
            $table->string('category')->default('lead'); // lead, supporting, child, double, extra
            $table->string('status')->default('candidate'); // candidate, shortlisted, cast, rejected
            $table->text('notes')->nullable();
            $table->json('availability')->nullable();
            $table->timestamps();
        });

        Schema::create('scenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('number', 20);
            $table->string('heading')->nullable();
            $table->string('int_ext', 10)->default('int'); // int, ext, int_ext
            $table->string('day_night', 10)->default('day'); // day, night, dawn, dusk
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('pages', 5, 2)->default(1); // in eighths as decimal
            $table->text('synopsis')->nullable();
            $table->string('status')->default('not_shot'); // not_shot, scheduled, shot, picked_up
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('scene_cast', function (Blueprint $table) {
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cast_member_id')->constrained()->cascadeOnDelete();
            $table->primary(['scene_id', 'cast_member_id']);
        });

        Schema::create('shoot_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('day_number')->default(1);
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->time('general_call')->nullable();
            $table->time('wrap_estimate')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('planned'); // planned, published, wrapped
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('project_members')->cascadeOnDelete();
            $table->string('kind')->default('daily'); // daily, issue, request, progress, location_scout
            $table->string('title');
            $table->text('body')->nullable();
            $table->unsignedTinyInteger('progress')->nullable();
            $table->boolean('urgent')->default(false);
            $table->string('status')->default('draft'); // draft, submitted, approved, rejected, returned
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('author_id')->constrained('project_members')->cascadeOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('project_members')->nullOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('priority')->default('normal'); // low, normal, high, urgent
            $table->string('status')->default('open'); // open, in_review, resolved
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('project_members')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('mediable');
            $table->foreignId('uploaded_by')->nullable()->constrained('project_members')->nullOnDelete();
            $table->string('disk', 20);
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->string('kind', 10); // image, video, audio, file
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->string('original_name');
            $table->string('caption')->nullable();
            $table->boolean('in_gallery')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        // Any activity (report, ticket, media, message) linked to a film entity (location, scene, cast, shoot day).
        Schema::create('linkables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->morphs('source');
            $table->morphs('target');
            $table->timestamps();
            $table->unique(['source_type', 'source_id', 'target_type', 'target_id'], 'linkables_unique');
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->morphs('commentable');
            $table->foreignId('author_id')->constrained('project_members')->cascadeOnDelete();
            $table->text('body');
            $table->unsignedInteger('timecode_ms')->nullable(); // timed comments on video (editing)
            $table->json('mentions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['comments', 'linkables', 'media', 'ticket_messages', 'tickets', 'reports', 'shoot_days', 'scene_cast', 'scenes', 'cast_members', 'locations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
