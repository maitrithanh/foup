<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

#[Fillable(['title', 'content'])]
class Document extends Model
{
    use SoftDeletes;

    protected $attributes = ['content' => null, 'version' => 1];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Chỉ ghi khi chưa ai lưu sau bản mà người này đang sửa; kiểm tra và ghi trong cùng một câu lệnh. */
    public function saveVersion(User $editor, array $input): void
    {
        $data = Validator::validate($input, [
            'title' => 'required|string|max:255',
            'content' => 'nullable|string|max:1000000',
            'version' => 'required|integer',
        ]);
        $saved = static::whereKey($this->id)->where('version', $data['version'])->update([
            'title' => $data['title'],
            'content' => RichText::clean($data['content'] ?? null),
            'version' => $data['version'] + 1,
            'editor_id' => $editor->id,
        ]);
        if (! $saved) {
            throw ValidationException::withMessages(['version' => __('Người khác vừa sửa tài liệu này.')]);
        }
    }
}
