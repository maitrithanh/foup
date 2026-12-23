<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Support\IconUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        // Tài khoản bị khoá nhận cùng thông báo với sai mật khẩu.
        if (! Auth::attempt([...$data, fn ($q) => $q->whereNull('locked_at')], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        $request->session()->regenerate();
        Inertia::flash('message', __('Chào :name', ['name' => $request->user()->name]));

        return redirect()->intended('/');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'string', Password::min(8)],
        ]);
        // Tắt đăng ký tự do thì chỉ người đầu tiên và người đang được mời tạo được tài khoản.
        if (! config('app.registration') && User::exists()
            && ! Invitation::where('email', $data['email'])->whereHas('workspace')->where('expires_at', '>', now())->exists()) {
            throw ValidationException::withMessages(['email' => __('Máy chủ này chỉ nhận người được mời. Hãy nhờ quản trị workspace mời đúng email này.')]);
        }
        $user = User::create($data);
        $user->forceFill(['locale' => $request->cookie('locale') ? app()->getLocale() : null])->save();
        Auth::login($user);
        $request->session()->regenerate();
        defer(fn () => $user->sendEmailVerificationNotification());
        Inertia::flash('message', __('Đã tạo tài khoản'));

        return redirect()->intended('/');
    }

    public function destroyAccount(Request $request)
    {
        $user = $request->user();
        $request->validate(['password' => ['required', 'current_password']]);
        // Kể cả workspace đang ở thùng rác: không ai khác khôi phục được nó.
        $owned = $user->workspaces()->withTrashed()->wherePivot('role', 'owner')->pluck('name');
        if ($owned->isNotEmpty()) {
            throw ValidationException::withMessages(['password' => __('Bạn còn sở hữu :names. Hãy chuyển quyền sở hữu hoặc xoá hẳn trước.', ['names' => $owned->join(', ')])]);
        }
        Auth::logout();
        $user->tokens()->delete();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::flash('message', __('Đã xoá tài khoản'));

        return redirect('/login');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::flash('message', __('Đã đăng xuất'));

        return redirect('/login');
    }

    public function updateAvatar(Request $request)
    {
        $user = $request->user();
        $old = $user->avatar;
        $user->update(['avatar' => IconUpload::fromRequest($request, 'avatars')]);
        IconUpload::delete($old);
        Inertia::flash('message', __('Đã đổi ảnh đại diện'));

        return back();
    }

    public function updateAccount(Request $request)
    {
        $user = $request->user();
        $newEmail = Str::lower($request->string('email')) !== Str::lower($user->email);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            // Đổi email là đổi luôn chỗ nhận liên kết đặt lại mật khẩu, nên cũng phải nhập mật khẩu.
            'current_password' => [Rule::requiredIf($newEmail), 'nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', Password::min(8)],
        ]);
        $user->fill(Arr::only($data, ['name', 'email']));
        if ($data['password'] ?? null) {
            $user->password = $data['password'];
        }
        if ($newEmail) {
            $user->email_verified_at = null;
        }
        $user->save();
        $newEmail && defer(fn () => $user->sendEmailVerificationNotification());
        // AuthenticateSession so hash này; cập nhật để phiên hiện tại không bị đăng xuất.
        Auth::login($user);
        Inertia::flash('message', __('Đã lưu tài khoản'));

        return back();
    }
}
