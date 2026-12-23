<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Mailing;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        // Khoá tài khoản thì mã truy cập MCP cũng ngừng dùng được ngay.
        Sanctum::authenticateAccessTokensUsing(fn ($token, bool $valid) => $valid && ! $token->tokenable?->locked_at);
        ResetPassword::toMailUsing(fn (User $user, string $token) => Mailing::message(__('Đặt lại mật khẩu'))
            ->line(__('Bạn, hoặc ai đó, vừa yêu cầu đặt lại mật khẩu FoUp cho địa chỉ email này.'))
            ->action(__('Đặt mật khẩu mới'), Mailing::url(route('password.reset', ['token' => $token, 'email' => $user->email], false)))
            ->line(__('Liên kết dùng được trong 60 phút. Nếu không phải bạn yêu cầu, cứ bỏ qua thư này; mật khẩu vẫn như cũ.')));
        VerifyEmail::toMailUsing(fn (User $user) => Mailing::message(__('Xác minh email'))
            ->line(__('Bấm nút dưới đây để xác nhận đây là email của bạn. Sau đó bạn sẽ thấy lời mời vào workspace ngay trong FoUp.'))
            ->action(__('Xác minh email'), Mailing::url(URL::temporarySignedRoute('verification.verify', now()->addDay(), ['id' => $user->id, 'hash' => sha1($user->email)], false)))
            ->line(__('Liên kết dùng được trong 24 giờ. Nếu bạn không tạo tài khoản FoUp, cứ bỏ qua thư này.')));
        Gate::define('administer', fn (User $user) => $user->is_admin);
    }
}
