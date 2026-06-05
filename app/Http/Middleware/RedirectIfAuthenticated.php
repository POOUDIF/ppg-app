<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $guard = null)
    {

        if (Auth::guard($guard)->check()) {
            // $role = auth()->user()->role;
            // if ($role == 2) {
            //     return Redirect()->route(RouteServiceProvider::HOMESUPER);
            // } elseif ($role == 1) {
            //     return Redirect()->route(RouteServiceProvider::HOMEADMIN);
            // } else {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Already authenticated.'], 400);
            }
            Inertia::share('userinfo', auth()->user());
            return redirect()->route(RouteServiceProvider::HOME);

            // }
        }

        return $next($request);
    }
}
