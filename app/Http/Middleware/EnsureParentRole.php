<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParentRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $role = strtolower(trim((string) ($user->role ?? $user->user_type ?? $user->type ?? '')));
        $isParent = in_array($role, ['parent', 'guardian', 'ولي أمر', 'ولي_أمر'], true)
            || (bool) ($user->is_parent ?? false);

        if (! $isParent) {
            abort(403, 'هذا القسم مخصص لصلاحية ولي الأمر فقط.');
        }

        return $next($request);
    }
}