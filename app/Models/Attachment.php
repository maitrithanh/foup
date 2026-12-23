<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Tệp nằm ở ổ riêng tư và chỉ tải được qua /files/{id}, sau khi kiểm tra quyền xem dự án. */
#[Fillable(['project_id', 'task_id', 'comment_id', 'user_id', 'name', 'path', 'mime', 'size', 'clickup_id'])]
class Attachment extends Model
{
    public const MAX_BYTES = 20 * 1024 * 1024;

    /** Loại ảnh trình duyệt hiện được an toàn; SVG có thể chứa mã nên chỉ cho tải về. */
    public const IMAGES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Giới hạn thật: nhỏ hơn giữa giới hạn của FoUp và của PHP. */
    public static function maxBytes(): int
    {
        return (int) min(self::MAX_BYTES, UploadedFile::getMaxFilesize());
    }

    public static function rules(): array
    {
        return ['file', 'max:'.intdiv(self::maxBytes(), 1024)];
    }

    public static function directory(int $projectId): string
    {
        return "attachments/{$projectId}";
    }

    public static function upload(int $projectId, UploadedFile $file, User $user, array $extra = []): self
    {
        return self::create([
            'project_id' => $projectId,
            'user_id' => $user->id,
            'name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'path' => $file->store(self::directory($projectId), 'local'),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            ...$extra,
        ]);
    }

    /** Xoá cả bản ghi lẫn tệp; khoá ngoại trong database không tự xoá tệp. */
    public static function purge(Builder $query): void
    {
        $files = $query->get(['id', 'path']);
        self::whereKey($files->modelKeys())->delete();
        Storage::disk('local')->delete($files->pluck('path')->all());
    }

    public function summary(): array
    {
        return [...$this->only('id', 'name', 'size', 'user_id'), 'image' => in_array($this->mime, self::IMAGES, true), 'url' => "/files/{$this->id}"];
    }
}
