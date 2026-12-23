<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['body', 'mentions'])]
class Comment extends Model
{
    protected static function booted(): void
    {
        static::deleting(fn (self $comment) => Attachment::purge(Attachment::where('comment_id', $comment->id)));
    }

    protected function casts(): array
    {
        return ['mentions' => 'array'];
    }

    public function files(): HasMany
    {
        return $this->hasMany(Attachment::class)->oldest('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
