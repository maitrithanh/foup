<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

#[Fillable(['title', 'description', 'status', 'priority', 'start_date', 'due_date', 'position', 'repeat'])]
class Task extends Model
{
    use SoftDeletes;

    public const REPEATS = ['daily', 'weekdays', 'weekly', 'monthly', 'yearly'];

    public const STATUSES = ['backlog', 'todo', 'in_progress', 'done', 'cancelled'];

    public const PRIORITIES = ['urgent', 'high', 'medium', 'low', 'none'];

    protected $attributes = ['status' => 'todo', 'priority' => 'none', 'repeat' => null];

    protected static function booted(): void
    {
        // Việc con đi theo việc cha vào thùng rác, và chỉ những việc con đó quay lại cùng việc cha.
        static::softDeleted(fn (self $task) => self::where('parent_id', $task->id)->update(['deleted_at' => $task->deleted_at]));
        static::restoring(function (self $task) {
            self::onlyTrashed()->where('parent_id', $task->id)->where('deleted_at', $task->deleted_at)->update(['deleted_at' => null]);
        });
        static::forceDeleting(fn (self $task) => Attachment::purge(
            Attachment::whereIn('task_id', self::withTrashed()->where('parent_id', $task->id)->pluck('id')->push($task->id)),
        ));
    }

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

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->orderBy('name');
    }

    /** Tệp đính kèm trực tiếp vào việc; tệp của bình luận đi theo bình luận. */
    public function files(): HasMany
    {
        return $this->hasMany(Attachment::class)->whereNull('comment_id')->oldest('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TaskEvent::class)->oldest('id');
    }

    public function record(User $actor, string $field, ?string $old, ?string $new): void
    {
        $this->events()->create(['user_id' => $actor->id, 'field' => $field, 'old' => $old, 'new' => $new]);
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

    /** @param  UploadedFile[]  $files */
    public function addComment(User $author, array $input, array $files = []): Comment
    {
        $data = Validator::validate([...$input, 'files' => $files], [
            'body' => [$files ? 'nullable' : 'required', 'string', 'max:5000'],
            'files' => 'array|max:10',
            'files.*' => Attachment::rules(),
        ]);
        $project = $this->project()->with('workspace')->firstOrFail();
        $body = (string) ($data['body'] ?? '');
        $mentioned = self::mentioned($body, $project->viewers());

        return DB::transaction(function () use ($author, $body, $files, $mentioned, $project) {
            $comment = $this->comments()->make(['body' => $body, 'mentions' => $mentioned->values()->all() ?: null]);
            $comment->user_id = $author->id;
            $comment->save();
            foreach ($files as $file) {
                Attachment::upload($project->id, $file, $author, ['task_id' => $this->id, 'comment_id' => $comment->id]);
            }
            $ids = $mentioned->pluck('id');
            InboxItem::send($this, $author, $ids, 'mention', ['comment_id' => $comment->id]);
            InboxItem::send($this, $author, collect([
                $this->creator_id, ...$this->assignees()->pluck('users.id'), ...$this->comments()->pluck('user_id'),
            ])->diff($ids), 'comment', ['comment_id' => $comment->id]);

            return $comment;
        });
    }

    /** Ai được nhắc bằng “@Tên”. Xét tên dài trước để “@An Bình” không bị hiểu thành “@An”. */
    private static function mentioned(string $body, Collection $people): Collection
    {
        return $people->sortByDesc(fn ($u) => mb_strlen($u['name']))->groupBy('name')->filter(function ($same, $name) use (&$body) {
            $rest = preg_replace('/@'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu', ' ', $body, -1, $count);
            $body = $rest;

            return $count > 0;
        })->flatten(1)->map(fn ($u) => ['id' => $u['id'], 'name' => $u['name']]);
    }
}
