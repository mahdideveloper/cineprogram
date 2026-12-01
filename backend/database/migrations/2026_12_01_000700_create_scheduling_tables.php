<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('label'); // e.g. "Draft 3"
            $table->string('revision_color', 20)->default('white'); // white, blue, pink, yellow, green, goldenrod...
            $table->longText('content')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->text('change_notes')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('project_members')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('breakdown_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->string('category'); // props, costume, makeup, sfx, vfx, vehicle, animal, extras, set_dressing, sound, camera
            $table->string('name');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('needed'); // needed, sourcing, ready
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('strips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shoot_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->time('estimated_start')->nullable();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->timestamps();
            $table->unique(['shoot_day_id', 'scene_id']);
        });

        Schema::create('daily_production_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shoot_day_id')->constrained()->cascadeOnDelete();
            $table->time('first_shot_at')->nullable();
            $table->time('wrap_at')->nullable();
            $table->decimal('pages_shot', 6, 2)->default(0);
            $table->unsignedSmallInteger('setups')->default(0);
            $table->json('scenes_completed')->nullable();
            $table->json('scenes_partial')->nullable();
            $table->text('delays')->nullable();
            $table->text('incidents')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('project_members')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['daily_production_reports', 'strips', 'breakdown_elements', 'script_versions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
