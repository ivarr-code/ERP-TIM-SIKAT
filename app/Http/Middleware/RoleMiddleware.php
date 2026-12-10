<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->hasRole($roles)) {
            $allowedLabels = collect($roles)
                ->map(fn ($r) => \App\Models\User::ROLES[$r] ?? $r)
                ->implode(', ');

            return back()->with('error', "Otorisasi SAP ditolak untuk role [{$user->roleLabel()}]. Aksi ini memerlukan role: {$allowedLabels}. Gunakan dropdown 'Quick Switch Role' di Shell Bar untuk simulasi.");
        }

        return $next($request);
    }
}
