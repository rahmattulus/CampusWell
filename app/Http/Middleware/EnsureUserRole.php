<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, $roles)) {
            abort(403, 'Akses ditolak. Halaman ini hanya dapat diakses oleh peran: '.implode(', ', $roles).'.');
        }

        $staffAccountIsNotVerified = in_array($user->role, ['doctor', 'admin'], true)
            && ! $user->isVerified();

        if ($user->verification_status === 'rejected' || $staffAccountIsNotVerified) {
            $loginRoute = $user->isStudent() ? 'login' : 'login.staff';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route($loginRoute)
                ->withErrors([
                    'email' => 'Akun ini tidak lagi memiliki akses. Hubungi administrator atau klinik kampus.',
                ]);
        }

        return $next($request);
    }
}
