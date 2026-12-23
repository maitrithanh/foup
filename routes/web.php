<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClickUpController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\McpController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\SetLocale;
use App\Models\InboxItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::inertia('/login', 'Auth', ['mode' => 'login'])->name('login');
    Route::get('/register', fn () => Inertia::render('Auth', ['mode' => 'register', 'inviteOnly' => ! config('app.registration')]));
    Route::inertia('/forgot-password', 'Password', ['token' => null]);
    Route::get('/reset-password/{token}', fn (string $token) => Inertia::render('Password', ['token' => $token]))->name('password.reset');
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/forgot-password', [PasswordController::class, 'request']);
        Route::post('/reset-password', [PasswordController::class, 'reset']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);
    });
});

Route::post('/locale', function (Request $request) {
    $locale = $request->validate(['locale' => ['required', Rule::in(SetLocale::LOCALES)]])['locale'];
    $request->user()?->forceFill(['locale' => $locale])->save();
    app()->setLocale($locale);
    Inertia::flash('message', __('Đã chuyển sang tiếng Việt'));

    return back()->withCookie(cookie()->forever('locale', $locale));
})->middleware('throttle:30,1');

// Khách xem được để biết ai mời trước khi đăng ký.
Route::get('/invites/{token}', [WorkspaceController::class, 'showInvite'])->middleware('throttle:60,1')->name('invite');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/email/verify/{id}/{hash}', [PasswordController::class, 'verify'])->middleware(['signed:relative', 'throttle:10,1'])->name('verification.verify');
    Route::post('/email/verify', [PasswordController::class, 'resend'])->middleware('throttle:3,1');
    Route::get('/files/{attachment}', [AttachmentController::class, 'show'])->whereNumber('attachment');
    Route::delete('/files/{attachment}', [AttachmentController::class, 'destroy'])->whereNumber('attachment');

    Route::inertia('/account', 'Account');
    Route::put('/account', [AuthController::class, 'updateAccount']);
    Route::post('/account/avatar', [AuthController::class, 'updateAvatar']);
    Route::delete('/account', [AuthController::class, 'destroyAccount'])->middleware('throttle:10,1');

    Route::post('/inbox/read', function (Request $request) {
        InboxItem::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        Inertia::flash('message', __('Đã đánh dấu đọc hết'));

        return back();
    });

    Route::get('/account/mcp', [McpController::class, 'index']);
    Route::post('/account/mcp', [McpController::class, 'store']);
    Route::delete('/account/mcp/{token}', [McpController::class, 'destroy'])->whereNumber('token');

    Route::get('/', [WorkspaceController::class, 'home']);
    Route::get('/workspaces/new', [WorkspaceController::class, 'create']);
    Route::post('/workspaces/{id}/restore', [TrashController::class, 'restoreWorkspace'])->whereNumber('id');
    Route::delete('/workspaces/{id}', [TrashController::class, 'destroyWorkspace'])->whereNumber('id');
    Route::post('/workspaces', [WorkspaceController::class, 'store']);
    Route::post('/invites/{token}', [WorkspaceController::class, 'acceptInvite']);
    Route::delete('/invites/{token}', [WorkspaceController::class, 'declineInvite']);

    Route::prefix('admin')->middleware('can:administer')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::patch('/users/{user}', [AdminController::class, 'updateUser']);
    });

    Route::prefix('w/{workspace}')->middleware('can:view,workspace')->group(function () {
        Route::get('/', [WorkspaceController::class, 'show'])->name('workspace');
        Route::get('/settings', [WorkspaceController::class, 'members']);
        Route::get('/settings/general', [WorkspaceController::class, 'settings'])->middleware('can:manage,workspace');
        Route::get('/search', SearchController::class)->middleware('throttle:120,1');
        Route::get('/trash', [TrashController::class, 'index']);
        Route::post('/trash/{type}/{id}', [TrashController::class, 'restore'])->whereIn('type', ['task', 'document', 'project'])->whereNumber('id');
        Route::delete('/trash/{type}/{id}', [TrashController::class, 'destroy'])->whereIn('type', ['task', 'document', 'project'])->whereNumber('id');
        Route::patch('/labels/{label}', [WorkspaceController::class, 'updateLabel'])->scopeBindings();
        Route::delete('/labels/{label}', [WorkspaceController::class, 'destroyLabel'])->scopeBindings();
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
            Route::post('/files', [AttachmentController::class, 'store']);
            Route::scopeBindings()->group(function () {
                Route::patch('/{task:number}', [TaskController::class, 'update']);
                Route::delete('/{task:number}', [TaskController::class, 'destroy']);
                Route::post('/{task:number}/files', [AttachmentController::class, 'attach']);
                Route::post('/{task:number}/comments', [TaskController::class, 'comment']);
                Route::delete('/{task:number}/comments/{comment}', [TaskController::class, 'deleteComment']);
            });
        });
    });
});
