<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureReactoriaAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('reactoria_admin_authenticated') !== true) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Admin access code required.'], 401);
            }

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
