<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserType
{
    /**
     * Handle an incoming request.
     *
     * @param  array<string>  ...$types
     */
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Account suspension check
        if ($user->status === UserStatus::SUSPENDED) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('Your account has been suspended. Please contact support.'),
            ]);
        }

        if (empty($types)) {
            return $next($request);
        }

        $userTypeStr = is_string($user->user_type) ? $user->user_type : $user->user_type->value;

        if (in_array($userTypeStr, $types, true)) {
            return $next($request);
        }

        // Redirect based on actual user type
        return match ($userTypeStr) {
            'candidate' => redirect()->route('candidate.dashboard'),
            'employer' => redirect()->route('employer.dashboard'),
            'admin' => redirect()->to('/admin'),
            default => abort(403, 'Unauthorized access.'),
        };
    }
}
