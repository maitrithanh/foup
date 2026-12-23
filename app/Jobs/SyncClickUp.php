<?php

namespace App\Jobs;

use App\Models\Attachment;
use App\Models\ClickUpConnection;
use App\Models\ClickUpList;
use App\Models\ClickUpTask;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\ClickUp;
use App\Support\ClickUpException;
use App\Support\RichText;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Đồng bộ một chiều ClickUp → FoUp, chạy lại bao nhiêu lần cũng không tạo trùng.
 * Việc thay đổi bên ClickUp kể từ lần trước thì bản ClickUp thắng; việc không đổi thì giữ sửa đổi trong FoUp.
 */
class SyncClickUp implements ShouldQueue
{
    use Queueable;

    public int $timeout = 0;

    private const RETRIES = 6;

    private ClickUpConnection $clickup;

    private ClickUp $api;

    /** @var Collection<string, int> email viết thường => id thành viên workspace */
    private Collection $members;

    public function __construct(public int $connectionId) {}

    public function handle(): void
    {
        $connection = ClickUpConnection::with('workspace')->find($this->connectionId);
        if (! $connection?->token || ! $connection->workspace) {
            return;
        }
        // Tiến độ và lỗi hiện cho người đã kết nối, nên theo ngôn ngữ của họ.
        app()->setLocale(User::find($connection->user_id)?->locale ?? config('app.locale'));
        $this->clickup = $connection;
        $this->api = $connection->client();
        $this->members = $connection->workspace->members()->get()->mapWithKeys(fn ($u) => [Str::lower($u->email) => $u->id]);

        try {
            $lists = $connection->lists()->where('enabled', true)->orderBy('id')->get();
            foreach ($lists as $i => $list) {
                $this->progress(1, $i / $lists->count(), __('Danh sách :done/:count: :name', ['done' => $i + 1, 'count' => $lists->count(), 'name' => $list->name]));
                $this->syncList($list, $i, $lists->count());
            }
            $this->assignPending();
            $this->syncComments();
            $this->syncFiles();
            $connection->update(['status' => 'idle', 'message' => null, 'synced_at' => now()]);
        } catch (Throwable $e) {
            $known = $e instanceof ClickUpException;
            $known || report($e);
            $connection->update(['status' => 'failed', 'message' => $known ? Str::limit($e->getMessage(), 250) : __('Có lỗi khi đồng bộ. Phần đã nhập vẫn còn, hãy chạy lại để làm tiếp.')]);
        }
    }

    /** Báo tiến độ (phần đã xong của bước, từ 0 đến 1), và dừng nếu người dùng vừa ngắt kết nối. */
    private function progress(int $step, float $part, string $message): void
    {
        if (! ClickUpConnection::whereKey($this->connectionId)->whereNotNull('token')->exists()) {
            throw new ClickUpException(__('Đã ngắt kết nối.'));
        }
        $this->clickup->update(['step' => $step, 'percent' => (int) ($part * 100), 'message' => Str::limit($message, 250), 'heartbeat_at' => now()]);
    }

    private function syncList(ClickUpList $list, int $index, int $count): void
    {
        if (! $list->project()->exists()) {
            if ($list->synced_at || $list->project_id) {
                // Dự án đã bị xoá hoặc đang ở thùng rác: tôn trọng việc xoá, không tạo lại.
                $list->update(['enabled' => false]);

                return;
            }
            $list->project()->associate($this->createProject($list))->save();
        }
        $project = $list->project()->first()->setRelation('workspace', $this->clickup->workspace);

        // ponytail: giữ mọi việc mới của một danh sách trong bộ nhớ để xếp việc cha trước việc con; chia nhỏ khi có danh sách hàng chục nghìn việc.
        $tasks = collect();
        $page = 0;
        do {
            $data = $this->api->get("list/{$list->clickup_id}/task", array_filter([
                'page' => $page,
                'subtasks' => 'true',
                'include_closed' => 'true',
                'include_markdown_description' => 'true',
                'date_updated_gt' => $list->watermark ?: null,
            ], fn ($v) => $v !== null), self::RETRIES);
            $tasks->push(...$data['tasks'] ?? []);
            $this->progress(1, $index / $count, __(':name: đã tải :count việc', ['name' => $list->name, 'count' => $tasks->count()]));
        } while (! ($data['last_page'] ?? true) && count($data['tasks'] ?? []) && ++$page);

        $order = fn (array $t) => [empty($t['parent']) ? 0 : 1, (int) $t['date_created']];
        $sorted = $tasks->unique('id')->sort(fn ($a, $b) => $order($a) <=> $order($b))->values();
        foreach ($sorted as $i => $task) {
            $i % 25 || $this->progress(1, ($index + $i / $sorted->count()) / $count, __(':name: :done/:count việc', ['name' => $list->name, 'done' => $i, 'count' => $sorted->count()]));
            $this->importTask($list, $project, $task);
        }
        $list->update(['watermark' => max($list->watermark, (int) $tasks->max(fn ($t) => (int) $t['date_updated'])), 'synced_at' => now()]);
    }

    private function createProject(ClickUpList $list): Project
    {
        $workspace = $this->clickup->workspace;
        $words = preg_split('/[^A-Z0-9]+/', Str::upper(Str::ascii($list->name)), -1, PREG_SPLIT_NO_EMPTY);
        $base = count($words) > 1 ? implode('', array_map(fn ($w) => $w[0], $words)) : ($words[0] ?? '');
        $base = substr(preg_replace('/^[^A-Z]+/', '', $base), 0, 4);
        $base = strlen($base) > 1 ? $base : 'CU';
        $key = $base;
        for ($n = 2; $workspace->projects()->withTrashed()->where('key', $key)->exists(); $n++) {
            $key = substr($base, 0, 6 - strlen((string) $n)).$n;
        }

        return $workspace->projects()->create([
            'name' => Str::limit($list->name, 77),
            'key' => $key,
            'is_private' => $list->is_private,
            'folder_id' => $list->folder ? $workspace->folders()->firstOrCreate(['name' => Str::limit($list->folder, 77)])->id : null,
        ]);
    }

    private function importTask(ClickUpList $list, Project $project, array $data): void
    {
        $link = ClickUpTask::firstWhere(['clickup_connection_id' => $this->clickup->id, 'clickup_id' => $data['id']]);
        $updated = (int) $data['date_updated'];
        if ($link && (! $link->task()->exists() || $link->source_updated_at >= $updated)) {
            return;
        }
        $people = collect($data['assignees'] ?? [])->map(fn ($p) => [
            'name' => (string) ($p['username'] ?? $p['email'] ?? '?'),
            'email' => Str::lower((string) ($p['email'] ?? '')),
        ]);
        [$start, $due] = [$this->date($data['start_date'] ?? null), $this->date($data['due_date'] ?? null)];

        DB::transaction(function () use ($list, $project, $data, $link, $updated, $people, $start, $due) {
            $task = $link?->task;
            $title = Str::limit(trim($data['name']) ?: __('Không có tên'), 252);
            if (! $task) {
                $task = $project->addTask(null, ['title' => $title, 'parent_id' => $this->parentId($project, $data)]);
                $task->creator_id = $this->memberId($data['creator'] ?? null);
                $task->created_at = Carbon::createFromTimestampMs((int) $data['date_created']);
            } else {
                // Việc có thể đã được chuyển sang dự án khác bên ClickUp; trong FoUp nó ở nguyên chỗ cũ.
                $project = $task->project;
            }
            $task->fill([
                'title' => $title,
                'description' => RichText::fromMarkdown($this->description($data)),
                'status' => $this->status($data['status'] ?? []),
                'priority' => ['urgent' => 'urgent', 'high' => 'high', 'normal' => 'medium', 'low' => 'low'][$data['priority']['priority'] ?? ''] ?? 'none',
                'start_date' => $start && $due && $start > $due ? null : $start,
                'due_date' => $due,
            ]);
            $task->updated_at = Carbon::createFromTimestampMs($updated);
            $task->save();

            [$ids, $pending] = $this->match($project, $people);
            $task->assignees()->sync($ids);
            ($link ?? new ClickUpTask(['clickup_connection_id' => $this->clickup->id, 'clickup_list_id' => $list->id, 'clickup_id' => $data['id']]))
                ->fill(['task_id' => $task->id, 'source_updated_at' => $updated, 'pending_assignees' => $pending ?: null, 'comments_pending' => true, 'files_pending' => true])
                ->save();
        });
    }

    /** FoUp chỉ có một cấp việc con, nên việc lồng sâu hơn được đưa lên dưới việc gốc. */
    private function parentId(Project $project, array $data): ?int
    {
        if (empty($data['parent'])) {
            return null;
        }
        $ids = array_filter([$data['top_level_parent'] ?? null, $data['parent']]);
        $links = $this->clickup->tasks()->whereIn('clickup_id', $ids)->pluck('task_id');

        return Task::whereIn('id', $links)->where('project_id', $project->id)->whereNull('parent_id')->value('id');
    }

    private function description(array $data): string
    {
        $text = (string) ($data['markdown_description'] ?? $data['description'] ?? '');
        foreach ($data['checklists'] ?? [] as $checklist) {
            $text .= "\n\n**".($checklist['name'] ?? 'Checklist')."**\n";
            foreach ($checklist['items'] ?? [] as $item) {
                $text .= "\n- ".(($item['resolved'] ?? false) ? '☑ ' : '☐ ').($item['name'] ?? '');
            }
        }

        return $text;
    }

    private function status(array $status): string
    {
        $name = Str::lower(Str::ascii($status['status'] ?? ''));

        return match (true) {
            preg_match('/cancel|\bhuy\b|\bda huy\b|abandon|won\'?t/', $name) === 1 => 'cancelled',
            in_array($status['type'] ?? '', ['done', 'closed'], true) => 'done',
            Str::contains($name, ['backlog', 'y tuong']) => 'backlog',
            ($status['type'] ?? 'open') === 'open', Str::contains($name, ['to do', 'todo', 'can lam', 'chua lam']) => 'todo',
            default => 'in_progress',
        };
    }

    /** ClickUp lưu ngày bằng mili giây tính theo múi giờ của người dùng. */
    private function date(mixed $ms): ?string
    {
        return $ms ? Carbon::createFromTimestampMs((int) $ms, $this->clickup->timezone)->toDateString() : null;
    }

    private function memberId(?array $person): ?int
    {
        return $this->members->get(Str::lower((string) ($person['email'] ?? '')));
    }

    /** Ghép người theo email. Trả về [id giao được, người chưa giao được]. */
    private function match(Project $project, Collection $people): array
    {
        $known = $people->map(fn ($p) => $this->memberId($p))->filter()->unique()->values();
        if ($project->is_private && $known->isNotEmpty()) {
            // Người đang làm việc này bên ClickUp thì cũng cần vào được dự án riêng tư.
            $project->members()->attach($known->diff($project->members()->pluck('users.id'))->all(), ['role' => 'member']);
        }
        $assignable = $project->assignableUsers()->pluck('id');
        [$ok, $pending] = $people->partition(fn ($p) => $assignable->contains($this->memberId($p)));

        return [$ok->map(fn ($p) => $this->memberId($p))->unique()->values()->all(), $pending->values()->all()];
    }

    /** Người mới tham gia workspace được giao các việc của họ ở lần đồng bộ kế tiếp. */
    private function assignPending(): void
    {
        $this->clickup->tasks()->whereNotNull('pending_assignees')->whereHas('task.project')->with('task.project.workspace')->lazyById(200)
            ->filter(fn ($link) => collect($link->pending_assignees)->contains(fn ($p) => $this->memberId($p)))
            ->each(function (ClickUpTask $link) {
                [$ids, $pending] = $this->match($link->task->project, collect($link->pending_assignees));
                $link->task->assignees()->syncWithoutDetaching($ids);
                $link->update(['pending_assignees' => $pending ?: null]);
            });
    }

    /** Mỗi việc cần ít nhất một lần gọi API, nên làm sau cùng; dừng giữa chừng thì lần sau làm tiếp. */
    private function syncComments(): void
    {
        $query = $this->clickup->tasks()->where('comments_pending', true)->whereNotNull('task_id');
        $total = $query->count();
        foreach ($query->lazyById(100)->values() as $i => $link) {
            $i % 5 || $this->progress(2, $i / $total, __('Bình luận: :done/:count việc', ['done' => $i, 'count' => $total]));
            $new = $this->comments($link->clickup_id)
                ->filter(fn ($c) => (int) $c['date'] > $link->comments_until && trim($c['comment_text'] ?? '') !== '')
                ->sortBy(fn ($c) => (int) $c['date'])->values();
            DB::transaction(function () use ($link, $new) {
                foreach ($new as $c) {
                    $id = $this->memberId($c['user'] ?? null);
                    $at = Carbon::createFromTimestampMs((int) $c['date']);
                    DB::table('comments')->insert([
                        'task_id' => $link->task_id,
                        'user_id' => $id,
                        'author_name' => $id ? null : Str::limit((string) ($c['user']['username'] ?? 'ClickUp'), 200),
                        'body' => mb_strcut(trim($c['comment_text']), 0, 60000),
                        'created_at' => $at,
                        'updated_at' => $at,
                    ]);
                }
                $link->update(['comments_pending' => false, 'comments_until' => max($link->comments_until, (int) ($new->last()['date'] ?? 0))]);
            });
        }
    }

    /**
     * Nhãn và tệp đính kèm, chỉ có khi hỏi từng việc. Tệp quá lớn hoặc tải lỗi thì bỏ qua và ghi vào nhật ký;
     * vẫn mở được bên ClickUp.
     */
    private function syncFiles(): void
    {
        $query = $this->clickup->tasks()->where('files_pending', true)->whereHas('task.project')->with('task.project.workspace');
        $total = $query->count();
        foreach ($query->lazyById(100)->values() as $i => $link) {
            $i % 5 || $this->progress(3, $i / $total, __('Tệp và nhãn: :done/:count việc', ['done' => $i, 'count' => $total]));
            $data = $this->api->get("task/{$link->clickup_id}", [], self::RETRIES);
            $names = array_map(fn ($tag) => Str::limit((string) ($tag['name'] ?? ''), 37), $data['tags'] ?? []);
            $link->task->labels()->syncWithoutDetaching($link->task->project->labelIds($names));
            $known = Attachment::where('task_id', $link->task_id)->whereNotNull('clickup_id')->pluck('clickup_id');
            foreach ($data['attachments'] ?? [] as $file) {
                $known->contains($file['id'] ?? null) || $this->download($link->task, $file);
            }
            $link->update(['files_pending' => false]);
        }
    }

    private function download(Task $task, array $file): void
    {
        $url = (string) ($file['url'] ?? '');
        $path = Attachment::directory($task->project_id).'/'.Str::random(40);
        try {
            // Địa chỉ đến từ bên ngoài: chỉ tải từ máy chủ tệp của ClickUp, không theo chuyển hướng, không gửi kèm mã API.
            $host = (string) parse_url($url, PHP_URL_HOST);
            if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! Str::endsWith($host, ['.clickup-attachments.com', '.clickup.com'])) {
                throw new RuntimeException("unexpected host: {$host}");
            }
            if ((int) ($file['size'] ?? 0) > Attachment::MAX_BYTES) {
                throw new RuntimeException('too large');
            }
            $tooBig = fn ($expected, $received) => max($expected, $received) > Attachment::MAX_BYTES && throw new RuntimeException('too large');
            $body = Http::timeout(120)->withoutRedirecting()->withOptions(['progress' => $tooBig])->get($url)->throw()->body();
            Storage::disk('local')->put($path, $body);
            Attachment::create([
                'project_id' => $task->project_id, 'task_id' => $task->id, 'clickup_id' => $file['id'], 'path' => $path,
                'name' => Str::limit((string) ($file['title'] ?? __('tệp')), 200, ''), 'size' => strlen($body),
                'mime' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
            ]);
        } catch (Throwable $e) {
            Log::warning("ClickUp: skipped file {$file['id']} of task {$task->id}: ".Str::limit($e->getMessage(), 200));
        }
    }

    /** Mọi bình luận của một việc, gồm cả trả lời trong luồng. */
    private function comments(string $taskId): Collection
    {
        $all = collect();
        $query = [];
        do {
            // API trả 25 bình luận mỗi lần, mới nhất trước.
            $page = $this->api->get("task/$taskId/comment", $query, self::RETRIES)['comments'] ?? [];
            $all->push(...$page);
            $last = end($page);
            $query = $last ? ['start' => $last['date'], 'start_id' => $last['id']] : [];
        } while (count($page) >= 25);

        foreach ($all->unique('id')->filter(fn ($c) => (int) ($c['reply_count'] ?? 0) > 0) as $comment) {
            $all->push(...$this->api->get("comment/{$comment['id']}/reply", [], self::RETRIES)['comments'] ?? []);
        }

        return $all->unique('id');
    }
}
