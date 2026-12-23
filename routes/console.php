<?php

use App\Http\Controllers\TrashController;
use App\Models\ClickUpConnection;
use App\Models\Document;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Mailing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schedule;

Artisan::command('user:admin {email}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();
    $user->is_admin = true;
    $user->save();
    $this->info(__(':email đã là quản trị hệ thống.', ['email' => $user->email]));
})->purpose('Cấp quyền quản trị hệ thống cho một tài khoản');

Artisan::command('clickup:sync', function () {
    $started = ClickUpConnection::whereNotNull('token')->whereHas('lists', fn ($q) => $q->where('enabled', true))
        ->whereHas('workspace')->with(['user', 'workspace'])->get()->filter->startSync()->count();
    $this->info(__('Đã bắt đầu đồng bộ :started workspace.', ['started' => $started]));
})->purpose('Đồng bộ mọi workspace đã kết nối ClickUp');

Artisan::command('trash:purge', function () {
    $before = now()->subDays(TrashController::DAYS);
    foreach ([Workspace::class, Project::class, Task::class, Document::class] as $model) {
        // Từng mục một để sự kiện của model xoá luôn tệp đính kèm.
        $model::onlyTrashed()->where('deleted_at', '<', $before)->lazyById(100)->each->forceDelete();
    }
})->purpose('Xoá hẳn những gì đã nằm trong thùng rác quá 30 ngày');

Artisan::command('user:reset-link {email}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();
    $this->line(Mailing::url(route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email], false)));
})->purpose('In liên kết đặt lại mật khẩu, dùng khi máy chủ chưa gửi được email');

Schedule::command('clickup:sync')->everyFiveMinutes();
Schedule::command('trash:purge')->daily();
