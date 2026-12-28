<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $administrator = Auth::guard('admin')->user();
        if ($administrator === null) {
            if ($request->expectsJson()) {
                abort(401);
            }

            return redirect()->route('admin.login');
        }

        abort_unless($administrator->is_admin, 403);

        return $next($request);
    }
}
