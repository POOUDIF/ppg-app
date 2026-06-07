<?php

namespace App\Providers;

use App\Models\Santri;
use App\Observers\SantriObserver;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\UrlWindow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        Inertia::setRootView('app');
        $this->registerLengthAwarePaginator();
    }

    public function boot()
    {
        config(['app.locale' => 'id']);
        Carbon::setLocale('id');
        Santri::observe(SantriObserver::class);

        // Flash messages
        Inertia::share('flash', function () {
            return [
                'success' => Session::get('success'),
                'error'   => Session::get('error'),
                'info'    => Session::get('info'),
            ];
        });

        // Validation errors
        Inertia::share('errors', function () {
            return Session::get('errors')
                ? Session::get('errors')->getBag('default')->getMessages()
                : (object) [];
        });

        // Global user info (authenticated only)
        Inertia::share('userinfo', function () {
            if (!Auth::check()) return null;

            $user = Auth::user()->load(['role', 'config']);

            return [
                'id'           => $user->id,
                'name'         => $user->name,
                'email'        => $user->email,
                'is_active'    => $user->is_active,
                'role'         => $user->role ? [
                    'id'    => $user->role->id,
                    'name'  => $user->role->name,
                    'slug'  => $user->role->slug,
                    'level' => $user->role->level,
                ] : null,
                'wilayah_type' => $user->wilayah_type,
                'wilayah_id'   => $user->wilayah_id,
                'config'       => $user->config,
                'is_super_admin' => $user->isSuperAdmin(),
                'is_admin'       => $user->isAdmin(),
            ];
        });
    }

    private function registerLengthAwarePaginator()
    {
        $this->app->bind(LengthAwarePaginator::class, function ($app, $values) {
            return new class(...array_values($values)) extends LengthAwarePaginator
            {
                public function only(...$attributes)
                {
                    return $this->transform(fn($item) => $item->only($attributes));
                }

                public function transform($callback)
                {
                    $this->items->transform($callback);
                    return $this;
                }

                public function toArray()
                {
                    return [
                        'data'  => $this->items->toArray(),
                        'links' => $this->links(),
                    ];
                }

                public function links($view = null, $data = [])
                {
                    $this->appends(Request::except('__config'));
                    $window   = UrlWindow::make($this);
                    $elements = array_filter([
                        $window['first'],
                        is_array($window['slider']) ? '...' : null,
                        $window['slider'],
                        is_array($window['last']) ? '...' : null,
                        $window['last'],
                    ]);

                    return Collection::make($elements)->flatMap(function ($item) {
                        if (is_array($item)) {
                            return Collection::make($item)->map(fn($url, $page) => [
                                'url'    => $url,
                                'label'  => $page,
                                'active' => $this->currentPage() === $page,
                            ]);
                        }
                        return [['url' => null, 'label' => '...', 'active' => false]];
                    })->prepend([
                        'url'    => $this->previousPageUrl(),
                        'label'  => 'Previous',
                        'active' => false,
                    ])->push([
                        'url'    => $this->nextPageUrl(),
                        'label'  => 'Next',
                        'active' => false,
                    ]);
                }
            };
        });
    }
}
