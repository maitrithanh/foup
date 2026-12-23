<?php

use App\Models\ClickUpConnection;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('user:admin {email}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();
    $user->is_admin = true;
    $user->save();
    $this->info("{$user->email} đã là quản trị hệ thống.");
})->purpose('Cấp quyền quản trị hệ thống cho một tài khoản');

Artisan::command('clickup:sync', function () {
    $started = ClickUpConnection::whereNotNull('token')->whereHas('lists', fn ($q) => $q->where('enabled', true))
        ->with(['user', 'workspace'])->get()->filter->startSync()->count();
    $this->info("Đã bắt đầu đồng bộ {$started} workspace.");
})->purpose('Đồng bộ mọi workspace đã kết nối ClickUp');

Schedule::command('clickup:sync')->hourly();
