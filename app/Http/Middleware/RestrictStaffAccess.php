<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RestrictStaffAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $user?->unsetRelation('collectionStaff');
        if (! $user || ! $user->isStaff()) return $next($request);

        if (! $user->collectionStaff->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return to_route('login')->withErrors(['email' => __('Akun petugas dinonaktifkan. Hubungi admin.')]);
        }

        $name = $request->route()?->getName() ?? '';
        if (in_array($name, ['beranda', 'login', 'register'], true)) return to_route('worker.index');
        $allowed = $name === 'logout'
            || str_starts_with($name, 'worker.')
            || str_starts_with($name, 'settings.')
            || str_starts_with($name, 'notices.');
        abort_unless($allowed, 403);
        return $next($request);
    }
}
