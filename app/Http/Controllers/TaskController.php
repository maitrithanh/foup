<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TaskController extends Controller
{
    public function store(Request $request, Workspace $workspace, Project $project)
    {
        Gate::authorize('contribute', $project);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'status' => [Rule::in(Task::STATUSES)],
            // Chỉ một cấp việc con.
            'parent_id' => ['nullable', Rule::exists('tasks', 'id')->where('project_id', $project->id)->whereNull('parent_id')->whereNull('deleted_at')],
        ]);
        // Cùng một giao dịch: chi tiết không hợp lệ thì không tạo việc dở dang.
        DB::transaction(fn () => $project->updateTask(
            $project->addTask($request->user(), $data),
            $request->only('description', 'priority', 'assignee_ids', 'labels', 'repeat', 'start_date', 'due_date'),
            $request->user(),
        ));
        Inertia::flash('message', __('Đã thêm việc'));

        return back();
    }

    public function update(Request $request, Workspace $workspace, Project $project, Task $task)
    {
        Gate::authorize('contribute', $project);
        if ($next = $project->updateTask($task, $request->all(), $request->user())) {
            Inertia::flash('message', __('Đã tạo lượt kế tiếp, hạn :date', ['date' => $next->due_date->format(__('j/n/Y'))]));
        }

        // Thông báo do Project.vue tạo, vì ở đó có sẵn nhãn của trạng thái và ưu tiên.
        return $request->boolean('close') ? redirect()->route('project', [$workspace, $project->key]) : back();
    }

    public function destroy(Request $request, Workspace $workspace, Project $project, Task $task)
    {
        Gate::authorize('contribute', $project);
        abort_unless($task->creator_id === $request->user()->id || Gate::allows('manage', $project), 403);
        $task->delete();
        Inertia::flash(['message' => __('Đã chuyển :task vào thùng rác', ['task' => "{$project->key}-{$task->number}"]), 'undo' => "/w/{$workspace->slug}/trash/task/{$task->id}"]);

        return redirect()->route('project', [$workspace, $project->key]);
    }

    public function comment(Request $request, Workspace $workspace, Project $project, Task $task)
    {
        Gate::authorize('view', $project);
        $task->addComment($request->user(), $request->only('body'), $request->file('files') ?? []);
        Inertia::flash('message', __('Đã gửi bình luận'));

        return back();
    }

    public function deleteComment(Request $request, Workspace $workspace, Project $project, Task $task, Comment $comment)
    {
        Gate::authorize('view', $project);
        abort_unless($comment->user_id === $request->user()->id || Gate::allows('manage', $project), 403);
        $comment->delete();
        Inertia::flash('message', __('Đã xoá bình luận'));

        return back();
    }
}
