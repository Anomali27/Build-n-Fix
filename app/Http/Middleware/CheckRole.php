<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  $roles  Comma-separated list of allowed roles
     */
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        // If the user is not authenticated, redirect to login (or abort)
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $allowed = array_map('trim', explode(',', $roles));

        $hasRole = false;
        if (method_exists($user, 'hasRole')) {
            foreach ($allowed as $role) {
                if ($user->hasRole($role)) {
                    $hasRole = true;
                    break;
                }
            }
        } else {
            $hasRole = in_array($user->role, $allowed, true);
        }

        if (! $hasRole) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
