<?php

namespace App\Http\Controllers\Web\Project;

use App\Models\Comment;
use App\Models\Project;
use App\Services\Notify\Notifier;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Comments (with optional video timecode and @mentions) on reports, media, locations, module records and scripts. */
class CommentController extends ProjectScopedController
{
    public const TYPES = ['report', 'media', 'location', 'module_record', 'script_version', 'task'];

    public static function cards(Collection $comments): array
    {
        return $comments->map(fn (Comment $c) => ['id' => $c->id, 'body' => $c->body, 'timecode_ms' => $c->timecode_ms, 'created_at' => $c->created_at, 'author' => $c->author?->card()])->values()->all();
    }

    public function store(Request $request, Project $project, Notifier $notifier): RedirectResponse
    {
        $this->view($project);
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', self::TYPES)],
            'id' => ['required', 'integer'],
            'body' => ['required', 'string', 'max:5000'],
            'timecode_ms' => ['nullable', 'integer', 'min:0'],
            'mentions' => ['nullable', 'array'],
            'mentions.*' => ['integer'],
        ]);
        $class = Relation::getMorphedModel($data['type']);
        $subject = $class::where('project_id', $project->id)->findOrFail($data['id']);
        if ($subject->unit_id ?? null) {
            $this->viewUnit($subject->unit);
        }
        $me = $this->me($project, $subject->unit_id ?? null);

        $comment = $subject->comments()->create(['tenant_id' => $project->tenant_id, 'author_id' => $me->id, 'body' => $data['body'], 'timecode_ms' => $data['timecode_ms'] ?? null, 'mentions' => $data['mentions'] ?? null]);

        $mentioned = $project->members()->whereIn('id', $data['mentions'] ?? [])->get();
        foreach ($mentioned as $m) {
            $notifier->toMember($m, 'comment.mention', $me->user->name.' از شما نام برد', mb_substr($comment->body, 0, 140), ['type' => $data['type'], 'id' => $subject->id, 'project_id' => $project->id]);
        }
        $owner = $subject->author ?? null;
        if ($owner && $owner->user_id !== $me->user_id && ! $mentioned->contains('id', $owner->id)) {
            $notifier->toMember($owner, 'comment.new', 'نظر تازه از '.$me->user->name, mb_substr($comment->body, 0, 140), ['type' => $data['type'], 'id' => $subject->id, 'project_id' => $project->id]);
        }

        return back();
    }
}
