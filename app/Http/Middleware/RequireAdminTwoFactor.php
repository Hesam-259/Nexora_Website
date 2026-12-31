<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional enforceable policy: when NEXORA_REQUIRE_ADMIN_2FA=true, administrators without
 * confirmed TOTP two-factor authentication are redirected to the security setup page.
 * Disabled by default so existing administrators are not locked out unexpectedly.
 */
class RequireAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('nexora.security.require_admin_2fa', false)) {
            return $next($request);
        }
        $user = $request->user();
        if (! $user || $user->two_factor_enabled) {
            return $next($request);
        }
        if ($request->routeIs('admin.security.*')) {
            return $next($request);
        }

        return redirect()->route('admin.security.show')
            ->with('error', 'طبق سیاست امنیتی، فعال‌سازی تأیید دومرحله‌ای برای دسترسی به پنل مدیریت الزامی است. آن را همین‌جا فعال کنید.');
    }
}
