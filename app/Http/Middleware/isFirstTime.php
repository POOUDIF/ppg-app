<?php

namespace App\Http\Middleware;

use App\Models\UserConfig;
use App\Providers\RouteServiceProvider;
use Closure;

class isFirstTime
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
        if (auth()->user()->roles == 'user') {
            $config = UserConfig::where('id_user', auth()->user()->id)->first();
            if (!$config || is_null($config->limit_edit)) {
                return Redirect()->route('welcome');
            }
        }
        return $next($request);
    }
}
