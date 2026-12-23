<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClickUpController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\McpController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkspaceController;
use App\Models\InboxItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::inertia('/login', 'Auth', ['mode' => 'login'])->name('login');
    Route::inertia('/register', 'Auth', ['mode' => 'register']);
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);
    });
});

// Khách xem được để biết ai mời trước khi đăng ký.
Route::get('/invites/{token}', [WorkspaceController::class, 'showInvite'])->middleware('throttle:60,1')->name('invite');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::inertia('/account', 'Account');
    Route::put('/account', [AuthController::class, 'updateAccount']);

    Route::post('/inbox/read', function (Request $request) {
        InboxItem::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        Inertia::flash('message', 'Đã đánh dấu đọc hết');

        return back();
    });

    Route::get('/account/mcp', [McpController::class, 'index']);
    Route::post('/account/mcp', [McpController::class, 'store']);
    Route::delete('/account/mcp/{token}', [McpController::class, 'destroy'])->whereNumber('token');

    Route::get('/', [WorkspaceController::class, 'home']);
    Route::inertia('/workspaces/new', 'WorkspaceCreate');
    Route::post('/workspaces', [WorkspaceController::class, 'store']);
    Route::post('/invites/{token}', [WorkspaceController::class, 'acceptInvite']);
    Route::delete('/invites/{token}', [WorkspaceController::class, 'declineInvite']);

    Route::prefix('admin')->middleware('can:administer')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::patch('/users/{user}', [AdminController::class, 'updateUser']);
    });

    Route::prefix('w/{workspace}')->middleware('can:view,workspace')->group(function () {
        Route::get('/', [WorkspaceController::class, 'show'])->name('workspace');
        Route::get('/settings', [WorkspaceController::class, 'settings']);
        Route::put('/', [WorkspaceController::class, 'update']);
        Route::post('/icon', [WorkspaceController::class, 'updateIcon']);
        Route::delete('/', [WorkspaceController::class, 'destroy']);
        // {user} là thành viên workspace; các tham số con luôn bị ràng buộc theo cha.
        Route::patch('/members/{user}', [WorkspaceController::class, 'updateMember']);
        Route::delete('/members/{user}', [WorkspaceController::class, 'removeMember']);
        Route::prefix('clickup')->group(function () {
            Route::get('/', [ClickUpController::class, 'index']);
            Route::post('/', [ClickUpController::class, 'connect'])->middleware('throttle:10,1');
            Route::patch('/', [ClickUpController::class, 'team']);
            Route::post('/sync', [ClickUpController::class, 'sync']);
            Route::delete('/', [ClickUpController::class, 'disconnect']);
        });
        Route::post('/invitations', [WorkspaceController::class, 'invite']);
        Route::delete('/invitations/{invitation}', [WorkspaceController::class, 'revokeInvite'])->scopeBindings();
        Route::post('/folders', [FolderController::class, 'store']);
        Route::put('/folders/{folder}', [FolderController::class, 'update'])->scopeBindings();
        Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->scopeBindings();
        Route::post('/projects', [ProjectController::class, 'store']);

        Route::prefix('p/{project:key}')->whereNumber(['task', 'document'])->group(function () {
            Route::get('/settings', [ProjectController::class, 'settings']);
            Route::put('/', [ProjectController::class, 'update']);
            Route::delete('/', [ProjectController::class, 'destroy']);
            Route::put('/members/{user}', [ProjectController::class, 'setMember']);
            Route::delete('/members/{user}', [ProjectController::class, 'removeMember']);
            Route::scopeBindings()->group(function () {
                Route::get('/docs/{document?}', [DocumentController::class, 'show'])->name('document');
                Route::post('/docs', [DocumentController::class, 'store']);
                Route::patch('/docs/{document}', [DocumentController::class, 'update']);
                Route::delete('/docs/{document}', [DocumentController::class, 'destroy']);
            });
            Route::get('/{task:number?}', [ProjectController::class, 'show'])->name('project')->scopeBindings();
            Route::post('/tasks', [TaskController::class, 'store']);
            Route::scopeBindings()->group(function () {
                Route::patch('/{task:number}', [TaskController::class, 'update']);
                Route::delete('/{task:number}', [TaskController::class, 'destroy']);
                Route::post('/{task:number}/comments', [TaskController::class, 'comment']);
                Route::delete('/{task:number}/comments/{comment}', [TaskController::class, 'deleteComment']);
            });
        });
    });
});
