<?php

namespace App\Support;

use App\Models\CastMember;
use App\Models\Location;
use App\Models\Project;
use App\Models\Scene;
use App\Models\ShootDay;
use Illuminate\Support\Collection;

/** Links between activity (reports, tickets, media, messages) and film entities (location, scene, cast, shoot day). */
class LinkResolver
{
    public const MODELS = ['location' => Location::class, 'scene' => Scene::class, 'cast' => CastMember::class, 'shoot_day' => ShootDay::class];

    /** Keeps only targets that belong to the project. */
    public static function valid(Project $project, array $links): array
    {
        return collect($links)->filter(fn ($l) => isset(self::MODELS[$l['type'] ?? null])
            && (self::MODELS[$l['type']])::where('project_id', $project->id)->whereKey($l['id'])->exists())
            ->map(fn ($l) => ['type' => $l['type'], 'id' => (int) $l['id']])->unique(fn ($l) => $l['type'].$l['id'])->values()->all();
    }

    public static function label(string $type, $model): string
    {
        return match ($type) {
            'location' => $model->title,
            'scene' => 'سکانس '.$model->number.($model->heading ? ' · '.$model->heading : ''),
            'cast' => $model->name.($model->character_name ? ' («'.$model->character_name.'»)' : ''),
            'shoot_day' => 'روز فیلمبرداری '.$model->day_number,
            default => '',
        };
    }

    public static function describe(Collection $links): array
    {
        return $links->map(function ($l) {
            $model = isset(self::MODELS[$l->target_type]) ? (self::MODELS[$l->target_type])::find($l->target_id) : null;

            return $model ? ['type' => $l->target_type, 'id' => $l->target_id, 'label' => self::label($l->target_type, $model)] : null;
        })->filter()->values()->all();
    }

    /** Search box for linking. */
    public static function search(Project $project, ?string $q): array
    {
        $like = '%'.($q ?? '').'%';
        $out = [];
        foreach (Location::where('project_id', $project->id)->where('title', 'like', $like)->limit(6)->get() as $m) {
            $out[] = ['type' => 'location', 'id' => $m->id, 'label' => self::label('location', $m)];
        }
        foreach (Scene::where('project_id', $project->id)->where(fn ($w) => $w->where('number', 'like', $like)->orWhere('heading', 'like', $like))->limit(6)->get() as $m) {
            $out[] = ['type' => 'scene', 'id' => $m->id, 'label' => self::label('scene', $m)];
        }
        foreach (CastMember::where('project_id', $project->id)->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('character_name', 'like', $like))->limit(6)->get() as $m) {
            $out[] = ['type' => 'cast', 'id' => $m->id, 'label' => self::label('cast', $m)];
        }
        foreach (ShootDay::where('project_id', $project->id)->where('day_number', 'like', $like)->limit(4)->get() as $m) {
            $out[] = ['type' => 'shoot_day', 'id' => $m->id, 'label' => self::label('shoot_day', $m)];
        }

        return $out;
    }
}
