<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Services\AuthRedirectService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: EnsureUserType::class.':candidate' (several types may be listed).
 * Signs out suspended users, and sends a user of another type to their own dashboard.
 */
class EnsureUserType
{
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if ($user->status === UserStatus::SUSPENDED) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('Your account has been suspended. Contact support if you think this is a mistake.'),
            ]);
        }

        $allowed = array_map(fn (string $type) => UserType::from($type), $types);

        if ($allowed === [] || in_array($user->user_type, $allowed, true)) {
            return $next($request);
        }

        return redirect()->to(AuthRedirectService::redirectUrl($user));
    }
}
