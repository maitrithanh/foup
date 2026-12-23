<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Validator;

#[Fillable(['title', 'description', 'status', 'priority', 'start_date', 'due_date', 'position'])]
class Task extends Model
{
    public const STATUSES = ['backlog', 'todo', 'in_progress', 'done', 'cancelled'];

    public const PRIORITIES = ['urgent', 'high', 'medium', 'low', 'none'];

    protected $attributes = ['status' => 'todo', 'priority' => 'none'];

    protected function casts(): array
    {
        return ['start_date' => 'date:Y-m-d', 'due_date' => 'date:Y-m-d', 'position' => 'float'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->orderBy('name');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Có khi việc được nhập từ ClickUp. */
    public function clickup(): HasOne
    {
        return $this->hasOne(ClickUpTask::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function addComment(User $author, array $input): Comment
    {
        $comment = $this->comments()->make(Validator::validate($input, ['body' => 'required|string|max:5000']));
        $comment->user_id = $author->id;
        $comment->save();
        InboxItem::send($this, $author, [
            $this->creator_id, ...$this->assignees()->pluck('users.id'), ...$this->comments()->pluck('user_id'),
        ], 'comment', ['comment_id' => $comment->id]);

        return $comment;
    }
}
