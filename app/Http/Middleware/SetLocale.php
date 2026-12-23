<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public const LOCALES = ['vi', 'en'];

    public function handle(Request $request, Closure $next)
    {
        self::apply($request);

        return $next($request);
    }

    /** Lựa chọn trong tài khoản, rồi tới cookie của trình duyệt, cuối cùng là APP_LOCALE. */
    public static function apply(Request $request): void
    {
        foreach ([$request->user()?->locale, $request->cookie('locale')] as $locale) {
            if (in_array($locale, self::LOCALES, true)) {
                app()->setLocale($locale);

                return;
            }
        }
    }
}
