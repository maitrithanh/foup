<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        // Khoá tài khoản thì mã truy cập MCP cũng ngừng dùng được ngay.
        Sanctum::authenticateAccessTokensUsing(fn ($token, bool $valid) => $valid && ! $token->tokenable?->locked_at);
        Gate::define('administer', fn (User $user) => $user->is_admin);
    }
}
