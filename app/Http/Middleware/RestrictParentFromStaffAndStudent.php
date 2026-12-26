<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictParentFromStaffAndStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $role = strtolower(trim((string) ($user->role ?? $user->user_type ?? $user->type ?? '')));
            $isParent = in_array($role, ['parent', 'guardian', 'ولي أمر', 'ولي_أمر'], true)
                || (bool) ($user->is_parent ?? false);

            $allowedRoutes = ['parent.*', 'logout', 'notifications.*', 'hub.notifications.*'];

            if ($isParent && ! $request->routeIs(...$allowedRoutes)) {
                return redirect()
                    ->route('parent.dashboard')
                    ->with('error', 'صلاحية ولي الأمر تقتصر على المتابعة وإرسال الرسائل للمعلم.');
            }
        }

        return $next($request);
    }
}