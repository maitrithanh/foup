<?php

namespace App\Http\Controllers;

use App\Models\ClickUpConnection;
use App\Models\Workspace;
use App\Support\ClickUp;
use App\Support\ClickUpException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ClickUpController extends Controller
{
    public function index(Workspace $workspace)
    {
        Gate::authorize('manage', $workspace);
        $connection = $workspace->clickup;
        $connected = (bool) $connection?->token;

        return Inertia::render('ClickUp', [
            'connection' => $connection ? [
                ...$connection->only('team_id', 'teams', 'synced_at', 'step', 'percent'),
                'connected' => $connected,
                'by' => $connection->user?->name,
                'running' => $connection->isRunning(),
                'message' => $connection->message,
                'failed' => $connection->status === 'failed' || ($connection->status === 'running' && ! $connection->isRunning()),
            ] : null,
            'imported' => fn () => $connection?->lists()->with('project:id,name,key')
                ->withCount(['tasks' => fn ($q) => $q->whereNotNull('task_id')])->orderBy('id')->get()
                ->map(fn ($l) => [...$l->only('clickup_id', 'name', 'enabled', 'project', 'tasks_count'), 'deleted' => $l->synced_at && ! $l->project]) ?? [],
            'unmatched' => fn () => $connection?->tasks()->whereNotNull('task_id')->whereNotNull('pending_assignees')->pluck('pending_assignees')
                ->flatten(1)->groupBy(fn ($p) => $p['email'] ?: $p['name'])
                ->map(fn ($g) => [...$g[0], 'count' => $g->count()])->sortByDesc('count')->values() ?? [],
            // Cần vài lần gọi API nên tải sau khi trang đã hiện.
            'lists' => Inertia::defer(function () use ($connection, $connected) {
                try {
                    return $connected ? $this->lists($connection) : [];
                } catch (ClickUpException $e) {
                    return ['error' => $e->getMessage()];
                }
            }),
        ]);
    }

    public function connect(Request $request, Workspace $workspace)
    {
        Gate::authorize('manage', $workspace);
        $token = $request->validate(['token' => ['required', 'string', 'max:200', 'regex:/^pk_\w+$/']], ['token.regex' => __('Mã API của ClickUp bắt đầu bằng pk_.')])['token'];
        try {
            $api = new ClickUp($token);
            $user = $api->get('user')['user'] ?? [];
            $teams = array_map(fn ($t) => ['id' => (string) $t['id'], 'name' => $t['name']], $api->get('team')['teams'] ?? []);
        } catch (ClickUpException $e) {
            throw ValidationException::withMessages(['token' => $e->getMessage()]);
        }
        if (! $teams) {
            throw ValidationException::withMessages(['token' => __('Mã này không vào được workspace ClickUp nào.')]);
        }
        $old = $workspace->clickup;
        abort_if($old?->isRunning(), 409);
        $connection = ClickUpConnection::updateOrCreate(['workspace_id' => $workspace->id], [
            'user_id' => $request->user()->id,
            'token' => $token,
            'teams' => $teams,
            'team_id' => in_array($old?->team_id, array_column($teams, 'id'), true) ? $old->team_id : $teams[0]['id'],
            'timezone' => in_array($user['timezone'] ?? '', timezone_identifiers_list(), true) ? $user['timezone'] : config('app.timezone'),
            'status' => 'idle',
            'message' => null,
        ]);
        Cache::forget($this->cacheKey($connection));
        Inertia::flash('message', __('Đã kết nối ClickUp'));

        return back();
    }

    public function team(Request $request, Workspace $workspace)
    {
        $connection = $this->connection($workspace);
        $connection->update($request->validate(['team_id' => ['required', Rule::in(array_column($connection->teams, 'id'))]]));
        Inertia::flash('message', __('Đã đổi workspace ClickUp'));

        return back();
    }

    /** Lưu các danh sách được chọn rồi đồng bộ ngay. */
    public function sync(Request $request, Workspace $workspace)
    {
        $connection = $this->connection($workspace);
        $data = $request->validate(['lists' => 'required|array|min:1', 'lists.*' => 'string', 'is_private' => 'required|boolean'], ['lists.required' => __('Hãy chọn ít nhất một danh sách.')]);
        abort_if($connection->isRunning(), 409);
        try {
            // Chỉ nhận danh sách mà chính mã này xem được.
            $chosen = collect($this->lists($connection))->whereIn('id', $data['lists']);
        } catch (ClickUpException $e) {
            throw ValidationException::withMessages(['lists' => $e->getMessage()]);
        }
        $connection->lists()->whereNotIn('clickup_id', $chosen->pluck('id'))->update(['enabled' => false]);
        foreach ($chosen as $item) {
            $list = $connection->lists()->firstOrNew(['clickup_id' => $item['id']]);
            if ($list->exists && ! $list->project()->exists() && ($list->synced_at || $list->project_id)) {
                // Dự án đã xoá nhưng được chọn lại: nhập lại từ đầu.
                $list->tasks()->delete();
                $list->fill(['project_id' => null, 'synced_at' => null, 'watermark' => 0]);
            }
            $list->exists || $list->is_private = $data['is_private'] || $item['private'];
            $list->fill(['name' => $item['name'], 'folder' => $item['folder'] ?? $item['space'], 'enabled' => true])->save();
        }
        if (! $connection->startSync()) {
            throw ValidationException::withMessages(['lists' => __('Không bắt đầu được. Hãy kết nối lại bằng mã của bạn.')]);
        }
        Inertia::flash('message', __('Đã bắt đầu đồng bộ'));

        return back();
    }

    public function disconnect(Workspace $workspace)
    {
        $this->connection($workspace)->update(['token' => null, 'status' => 'idle', 'message' => null]);
        Inertia::flash('message', __('Đã ngắt kết nối ClickUp'));

        return back();
    }

    private function connection(Workspace $workspace): ClickUpConnection
    {
        Gate::authorize('manage', $workspace);
        abort_unless((bool) $workspace->clickup?->token, 404);

        return $workspace->clickup;
    }

    private function lists(ClickUpConnection $connection): array
    {
        return Cache::remember($this->cacheKey($connection), 300, fn () => $connection->client()->lists($connection->team_id));
    }

    private function cacheKey(ClickUpConnection $connection): string
    {
        return "clickup-lists:{$connection->id}:{$connection->team_id}";
    }
}
