<?php
namespace App\Http\Middleware;
use App\Services\Portal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
class EnsureActive {
    public function handle(Request $request, Closure $next): Response {
        if (!$request->user()?->active) {
            if ($user = $request->user()) Portal::audit('Signed out', 'Authentication', $user->name, (string) $user->id);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Your account is inactive.');
        }
        return $next($request);
    }
}
