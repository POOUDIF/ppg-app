<?php

namespace App\Http\Middleware;

use Closure;

class SocketAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = auth('api_mobile')->User();
        if ($user !== null) {
            if ($request->channel_name == "private-App.User." . $user->id) {
                return $next($request);
            } else {
                return response()->json(["message" => "Unauthenticated."], 401);
            }
        }

        return response()->json(["message" => "Unauthenticated."], 401);
    }
}
