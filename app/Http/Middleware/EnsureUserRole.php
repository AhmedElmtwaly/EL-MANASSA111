<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $userRole = strtolower(trim((string) ($user->role ?? $user->user_type ?? $user->type ?? '')));
        $allowedRoles = array_map(fn ($r) => strtolower(trim((string) $r)), $roles);

        if (empty($allowedRoles)) {
            return $next($request);
        }

        foreach ($allowedRoles as $role) {
            if ($userRole === $role) {
                return $next($request);
            }

            if (in_array($role, ['parent', 'guardian'], true)) {
                $isParent = in_array($userRole, ['parent', 'guardian', 'ولي أمر', 'ولي_أمر'], true)
                    || (bool) ($user->is_parent ?? false);
                if ($isParent) {
                    return $next($request);
                }
            }
        }

        abort(403, 'غير مصرح لك بالدخول إلى هذه الصفحة.');
    }
}