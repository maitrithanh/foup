<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Đẩy tài khoản bị khoá ra ngay ở request kế tiếp. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->locked_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        }

        return $next($request);
    }
}
