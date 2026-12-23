<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

/** Quên mật khẩu và xác minh email. */
class PasswordController extends Controller
{
    public function request(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        // Gửi sau khi đã trả lời, và luôn trả lời giống nhau, để không lộ email nào có tài khoản.
        defer(fn () => Password::sendResetLink($data));

        return back()->with('sent', true);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email', 'password' => ['required', 'string', PasswordRule::min(8)]]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->remember_token = Str::random(60);
            // Mở được liên kết trong thư tức là chủ hộp thư.
            $user->email_verified_at ??= now();
            $user->save();
            // Kẻ từng chiếm tài khoản có thể đã tạo mã truy cập.
            $user->tokens()->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('Liên kết không đúng hoặc đã hết hạn. Hãy yêu cầu liên kết mới.')]);
        }
        Inertia::flash('message', __('Đã đặt mật khẩu mới, hãy đăng nhập'));

        return redirect('/login?email='.urlencode($data['email']));
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        Inertia::flash('message', __('Đã xác minh email'));

        return redirect('/');
    }

    public function resend(Request $request)
    {
        $user = $request->user();
        if (! $user->hasVerifiedEmail()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $e) {
                report($e);
                throw ValidationException::withMessages(['email' => __('Chưa gửi được thư. Hãy thử lại sau ít phút.')]);
            }
        }
        Inertia::flash('message', __('Đã gửi thư xác minh tới :email', ['email' => $user->email]));

        return back();
    }
}
