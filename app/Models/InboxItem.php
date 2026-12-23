<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Một dòng trong hộp thư: ai đó đổi trạng thái, giao việc hoặc bình luận ở việc liên quan tới người nhận. */
#[Fillable(['user_id', 'actor_id', 'task_id', 'comment_id', 'type', 'status'])]
class InboxItem extends Model
{
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    /** Gửi cho mọi người trừ chính người thực hiện. */
    public static function send(Task $task, User $actor, iterable $userIds, string $type, array $extra = []): void
    {
        $ids = collect($userIds)->filter()->unique()->reject(fn ($id) => $id === $actor->id);
        if ($type === 'status') {
            // Đổi qua đổi lại nhiều lần thì chỉ giữ trạng thái mới nhất mà người nhận chưa đọc.
            self::where('task_id', $task->id)->where('type', 'status')->whereNull('read_at')->whereIn('user_id', $ids)->delete();
        }
        $ids->each(fn ($id) => self::create(['user_id' => $id, 'actor_id' => $actor->id, 'task_id' => $task->id, 'type' => $type, ...$extra]));
    }

    /** Chỉ những việc người này còn xem được: mất quyền vào dự án thì thông báo cũ cũng ẩn. */
    public static function visibleTo(User $user): Builder
    {
        $workspaces = $user->workspaces()->get();

        return self::where('user_id', $user->id)->whereHas('task', fn ($q) => $q->where(function ($q) use ($workspaces, $user) {
            $q->whereRaw('1 = 0');
            foreach ($workspaces as $workspace) {
                $q->orWhereIn('project_id', $workspace->projectsVisibleTo($user)->reorder()->select('id'));
            }
        }));
    }

    /** @return array{unread: int, items: Collection} */
    public static function summary(User $user): array
    {
        return [
            'unread' => self::visibleTo($user)->whereNull('read_at')->count(),
            // ponytail: 30 dòng gần nhất là đủ cho popup; cần xem cũ hơn thì làm trang riêng có phân trang.
            'items' => self::visibleTo($user)->with(['actor:id,name,avatar', 'comment:id,body', 'task:id,project_id,number,title', 'task.project:id,workspace_id,key', 'task.project.workspace:id,slug'])
                ->latest('id')->limit(30)->get()->map(fn (self $i) => [
                    ...$i->only('id', 'type', 'status', 'actor', 'created_at'),
                    'unread' => $i->read_at === null,
                    'title' => $i->task->title,
                    'ref' => "{$i->task->project->key}-{$i->task->number}",
                    'excerpt' => $i->comment ? Str::limit($i->comment->body, 120) : null,
                    'url' => route('project', [$i->task->project->workspace, $i->task->project->key, $i->task->number], false),
                ]),
        ];
    }
}
