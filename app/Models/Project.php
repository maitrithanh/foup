<?php

namespace App\Models;

use App\Support\RichText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'key', 'description', 'is_private', 'folder_id'])]
class Project extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::forceDeleting(fn (self $project) => Storage::disk('local')->deleteDirectory(Attachment::directory($project->id)));
    }

    public const ROLES = ['admin', 'member', 'viewer'];

    protected $attributes = ['is_private' => false];

    private array $roles = [];

    protected function casts(): array
    {
        return ['is_private' => 'boolean'];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Vai trò thực tế = vai trò workspace kết hợp vai trò được gán trong dự án. */
    public function roleOf(User $user): ?string
    {
        if (! array_key_exists($user->id, $this->roles)) {
            $this->roles[$user->id] = $this->resolveRole(
                $this->workspace->roleOf($user),
                $this->members()->whereKey($user->id)->first()?->pivot->role,
            );
        }

        return $this->roles[$user->id];
    }

    private function resolveRole(?string $workspaceRole, ?string $projectRole): ?string
    {
        return match ($workspaceRole) {
            'owner', 'admin' => 'admin',
            'member' => $projectRole ?? ($this->is_private ? null : 'member'),
            'guest' => $projectRole ? 'viewer' : null,
            default => null,
        };
    }

    /** Người có thể nhận việc: mọi thành viên workspace có quyền sửa trong dự án. */
    public function assignableUsers(): Collection
    {
        return $this->usersWithRole(['admin', 'member']);
    }

    /** Mọi người xem được dự án, tức những ai nhắc tên được trong bình luận. */
    public function viewers(): Collection
    {
        return $this->usersWithRole(self::ROLES);
    }

    private function usersWithRole(array $roles): Collection
    {
        $projectRoles = $this->members()->get()->pluck('pivot.role', 'id');

        return $this->workspace->members()->whereNull('locked_at')->orderBy('name')->get()
            ->filter(fn (User $u) => in_array($this->resolveRole($u->pivot->role, $projectRoles[$u->id] ?? null), $roles, true))
            ->map(fn (User $u) => $u->only('id', 'name', 'avatar'))
            ->values();
    }

    /**
     * Kiểm tra và lưu thay đổi của một việc; dùng chung cho web và MCP. Người gọi tự kiểm tra quyền.
     * Trả về việc kế tiếp nếu việc lặp lại vừa được làm xong.
     */
    public function updateTask(Task $task, array $input, User $actor): ?Task
    {
        $data = Validator::validate($input, [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string|max:200000',
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'assignee_ids' => 'sometimes|array',
            // Người đang giữ việc được giữ lại dù không còn quyền sửa; người mới thì phải có quyền.
            'assignee_ids.*' => ['integer', 'distinct', Rule::in($this->assignableUsers()->pluck('id')->merge($task->assignees()->pluck('users.id')))],
            // Gửi tên nhãn; tên chưa có thì được tạo.
            'labels' => 'sometimes|array|max:20',
            'labels.*' => 'required|string|max:40',
            'repeat' => ['sometimes', 'nullable', Rule::in(Task::REPEATS)],
            'start_date' => 'sometimes|nullable|date_format:Y-m-d',
            'due_date' => 'sometimes|nullable|date_format:Y-m-d',
            'position' => 'sometimes|required|numeric',
        ]);
        if (array_key_exists('description', $data)) {
            $data['description'] = RichText::clean($data['description']);
        }
        $before = $task->only(self::TRACKED);
        $task->fill(Arr::except($data, ['assignee_ids', 'labels']));
        if ($task->isDirty(['start_date', 'due_date']) && $task->start_date && $task->due_date && $task->start_date->gt($task->due_date)) {
            throw ValidationException::withMessages(['due_date' => __('Hạn chót phải sau ngày bắt đầu.')]);
        }

        return DB::transaction(function () use ($task, $data, $actor, $before) {
            $changed = $task->wasRecentlyCreated ? [] : array_keys(Arr::only($task->getDirty(), self::TRACKED));
            $task->save();
            foreach ($changed as $field) {
                $text = fn ($value) => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
                // Mô tả dài nên chỉ ghi là có sửa.
                $task->record($actor, $field, ...($field === 'description' ? [null, null] : [$text($before[$field]), $text($task->$field)]));
            }

            $people = $this->syncAndRecord($task, $actor, 'assignees', $data['assignee_ids'] ?? null);
            $this->syncAndRecord($task, $actor, 'labels', isset($data['labels']) ? $this->labelIds($data['labels']) : null);

            InboxItem::send($task, $actor, $people['added'], 'assigned');
            if (! in_array('status', $changed, true)) {
                return null;
            }
            // Người vừa được giao chỉ cần một thông báo.
            InboxItem::send($task, $actor, $people['kept']->push($task->creator_id), 'status', ['status' => $task->status]);

            return $task->status === 'done' && $task->repeat ? $this->repeatTask($task) : null;
        });
    }

    /** Các trường được ghi vào lịch sử của việc. */
    private const TRACKED = ['title', 'description', 'status', 'priority', 'repeat', 'start_date', 'due_date'];

    /** Đổi người làm hoặc nhãn và ghi lịch sử bằng tên. @return array{added: Collection, kept: Collection} */
    private function syncAndRecord(Task $task, User $actor, string $relation, ?array $ids): array
    {
        $before = $task->$relation()->get()->pluck('name', 'id');
        if ($ids === null) {
            return ['added' => collect(), 'kept' => $before->keys()];
        }
        $task->$relation()->sync($ids);
        $after = $task->$relation()->get()->pluck('name', 'id');
        [$added, $removed] = [$after->diffKeys($before), $before->diffKeys($after)];
        if (! $task->wasRecentlyCreated && ($added->isNotEmpty() || $removed->isNotEmpty())) {
            $task->record($actor, $relation, $removed->join(', ') ?: null, $added->join(', ') ?: null);
        }

        return ['added' => $added->keys(), 'kept' => $after->intersectByKeys($before)->keys()];
    }

    /** @return int[] */
    public function labelIds(array $names): array
    {
        return collect($names)->map(fn (string $name) => trim($name))->filter()->map(fn (string $name) => $this->workspace->labels()->firstWhere('name', $name)
            ?? $this->workspace->labels()->createOrFirst(['name' => $name], ['color' => $this->workspace->labels()->count() % Label::COLORS]))
            ->pluck('id')->unique()->values()->all();
    }

    /** Tạo lượt kế tiếp của việc lặp lại, có hạn sau hôm nay, và chuyển lịch lặp sang đó. */
    private function repeatTask(Task $task): Task
    {
        $base = ($task->due_date ?? today())->toImmutable();
        $n = 0;
        do {
            $n++;
            $due = match ($task->repeat) {
                'daily' => $base->addDays($n),
                'weekdays' => $base->addWeekdays($n),
                'weekly' => $base->addWeeks($n),
                // Tính từ ngày gốc nên 31/1 → 28/2 → 31/3 trong cùng một lượt; qua lượt sau thì theo ngày của lượt trước.
                'monthly' => $base->addMonthsNoOverflow($n),
                'yearly' => $base->addYearsNoOverflow($n),
            };
        } while ($due->lte(today()));
        $shift = (int) $base->diffInDays($due);
        $copy = fn (Task $from, array $extra) => $this->addTask($from->creator()->first(), [
            ...$from->only('title', 'description', 'priority'),
            'start_date' => $from->start_date?->toImmutable()->addDays($shift),
            'due_date' => $from->due_date?->toImmutable()->addDays($shift),
            'assignee_ids' => $from->assignees()->pluck('users.id')->all(),
            ...$extra,
        ]);
        $next = $copy($task, ['due_date' => $due, 'repeat' => $task->repeat, 'parent_id' => $task->parent_id]);
        $next->labels()->attach($task->labels()->pluck('labels.id'));
        foreach ($task->subtasks()->where('status', '!=', 'cancelled')->get() as $subtask) {
            $copy($subtask, ['parent_id' => $next->id]);
        }
        // Mở lại rồi làm xong lần nữa thì không sinh thêm.
        $task->update(['repeat' => null]);

        return $next;
    }

    public function addDocument(User $creator, string $title, ?string $content = null): Document
    {
        $document = $this->documents()->make(['title' => $title, 'content' => $content]);
        $document->creator_id = $document->editor_id = $creator->id;
        $document->save();

        return $document;
    }

    public function addTask(?User $creator, array $data): Task
    {
        return DB::transaction(function () use ($creator, $data) {
            // Khoá dòng dự án để hai người tạo cùng lúc không trùng số.
            $locked = self::whereKey($this->id)->lockForUpdate()->first();
            $locked->increment('last_number');

            $task = new Task(Arr::except($data, ['parent_id', 'assignee_ids']));
            $task->project_id = $this->id;
            $task->parent_id = $data['parent_id'] ?? null;
            $task->number = $locked->last_number;
            $task->creator_id = $creator?->id;
            $task->position = $locked->last_number * 1000;
            $task->save();
            $task->assignees()->attach($data['assignee_ids'] ?? []);

            return $task;
        });
    }
}
