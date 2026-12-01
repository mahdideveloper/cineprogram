<?php

namespace App\Services\Media;

use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Stores project files on the configured disk (local in XAMPP, S3/MinIO in production) and makes image thumbnails. */
class MediaService
{
    public const MAX_KB = 512000; // 500 MB, videos included

    public const RULE = ['file', 'max:512000', 'mimes:jpg,jpeg,png,webp,gif,heic,mp4,mov,m4v,webm,mp3,m4a,wav,ogg,aac,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,fdx,zip'];

    public function store(UploadedFile $file, Project $project, ?ProjectMember $uploader, ?Model $subject = null, ?int $unitId = null, bool $gallery = true, ?string $caption = null): Media
    {
        $disk = config('cineprogram.media_disk');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $dir = sprintf('t%d/p%d/%s', $project->tenant_id, $project->id, now()->format('Y/m'));
        $name = Str::uuid().'.'.$ext;
        $path = $file->storeAs($dir, $name, $disk);
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $kind = Media::kindFromMime($mime);

        $meta = [];
        $thumb = null;
        if ($kind === 'image' && function_exists('imagecreatefromstring')) {
            [$thumb, $meta] = $this->thumbnail($file, $disk, $dir.'/thumb_'.$name.'.jpg');
        }

        return Media::create([
            'tenant_id' => $project->tenant_id,
            'project_id' => $project->id,
            'unit_id' => $unitId ?? $uploader?->unit_id,
            'mediable_type' => $subject?->getMorphClass(),
            'mediable_id' => $subject?->getKey(),
            'uploaded_by' => $uploader?->id,
            'disk' => $disk,
            'path' => $path,
            'thumb_path' => $thumb,
            'kind' => $kind,
            'mime' => $mime,
            'size' => $file->getSize(),
            'original_name' => Str::limit($file->getClientOriginalName(), 240, ''),
            'caption' => $caption,
            'in_gallery' => $gallery,
            'meta' => $meta ?: null,
        ]);
    }

    /** @param array<int, UploadedFile>|null $files */
    public function storeMany(?array $files, Project $project, ?ProjectMember $uploader, ?Model $subject = null, ?int $unitId = null): void
    {
        foreach ($files ?? [] as $file) {
            $this->store($file, $project, $uploader, $subject, $unitId);
        }
    }

    private function thumbnail(UploadedFile $file, string $disk, string $path): array
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            return [null, []];
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, 640 / max($w, $h));
        $dst = imagecreatetruecolor((int) ($w * $scale), (int) ($h * $scale));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
        ob_start();
        imagejpeg($dst, null, 78);
        Storage::disk($disk)->put($path, (string) ob_get_clean());
        imagedestroy($src);
        imagedestroy($dst);

        $meta = ['width' => $w, 'height' => $h];
        if (function_exists('exif_read_data') && in_array($file->getMimeType(), ['image/jpeg', 'image/heic'], true)) {
            $exif = @exif_read_data($file->getRealPath());
            if ($exif && isset($exif['GPSLatitude'], $exif['GPSLongitude'])) {
                $meta['lat'] = $this->gps($exif['GPSLatitude'], $exif['GPSLatitudeRef'] ?? 'N');
                $meta['lng'] = $this->gps($exif['GPSLongitude'], $exif['GPSLongitudeRef'] ?? 'E');
            }
        }

        return [$path, $meta];
    }

    private function gps(array $parts, string $ref): float
    {
        $f = fn ($v) => str_contains((string) $v, '/') ? (fn ($a) => $a[1] ? $a[0] / $a[1] : 0)(explode('/', $v)) : (float) $v;
        $deg = $f($parts[0]) + $f($parts[1]) / 60 + $f($parts[2]) / 3600;

        return round(in_array($ref, ['S', 'W'], true) ? -$deg : $deg, 7);
    }

    /** Card shape the front end renders. */
    public static function card(Media $m): array
    {
        return ['id' => $m->id, 'kind' => $m->kind, 'url' => $m->url, 'thumb_url' => $m->thumb_url ?? ($m->kind === 'image' ? $m->url : null), 'name' => $m->original_name, 'caption' => $m->caption, 'size' => $m->size, 'mime' => $m->mime, 'created_at' => $m->created_at];
    }
}
