<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a SuperAdmin or Admin Global preview the UI as another user without triggering
 * LoginLog entries or losing their own session. Re-checks the real actor's permission on
 * every request so stale or tampered session state is cleared immediately.
 */
class ApplyImpersonation
{
    public function handle(Request $request, Closure $next): Response
    {
        $targetId = $request->session()->get('impersonating_user_id');

        if (! $targetId) {
            return $next($request);
        }

        $realUser = $request->user();

        if (! $realUser || ! ($realUser->role?->hasGlobalAccess() ?? false)) {
            $request->session()->forget(['impersonating_user_id', 'impersonator_id']);

            return $next($request);
        }

        $target = User::find($targetId);

        if (! $target || ! $realUser->can('impersonate', $target)) {
            $request->session()->forget(['impersonating_user_id', 'impersonator_id']);

            return $next($request);
        }

        Auth::setUser($target);

        return $next($request);
    }
}
