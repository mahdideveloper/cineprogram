<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'project_id', 'unit_id', 'mediable_type', 'mediable_id', 'uploaded_by', 'disk', 'path', 'thumb_path', 'kind', 'mime', 'size', 'original_name', 'caption', 'in_gallery', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'in_gallery' => 'boolean'];
    }

    protected $appends = ["url", "thumb_url"];

    public function mediable(): MorphTo { return $this->morphTo(); }
    public function uploader(): BelongsTo { return $this->belongsTo(ProjectMember::class, "uploaded_by"); }
    public function author(): BelongsTo { return $this->belongsTo(ProjectMember::class, "uploaded_by"); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Comment::class, "commentable")->latest(); }
    public function links(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Linkable::class, "source"); }

    public function getUrlAttribute(): string
    {
        return route("media.show", $this->id);
    }

    public function getThumbUrlAttribute(): ?string
    {
        return $this->thumb_path ? route("media.show", [$this->id, "thumb" => 1]) : null;
    }

    public static function kindFromMime(string $mime): string
    {
        return match (true) {
            str_starts_with($mime, "image/") => "image",
            str_starts_with($mime, "video/") => "video",
            str_starts_with($mime, "audio/") => "audio",
            default => "file",
        };
    }

    public function stream(bool $thumb = false)
    {
        return Storage::disk($this->disk)->response($thumb && $this->thumb_path ? $this->thumb_path : $this->path, $this->original_name);
    }
}
