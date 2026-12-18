<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(600)->by(optional($request->user())->id ?: $request->ip());
        });

        RateLimiter::for('password-reset-send', fn (Request $request) => [
            Limit::perMinute(10)->by($request->route()->getName() . ':ip:' . $request->ip()),
            Limit::perMinute(1)->by($this->passwordResetAccountKey($request)),
        ]);

        RateLimiter::for('password-reset-verify', fn (Request $request) => [
            Limit::perMinute(30)->by($request->route()->getName() . ':ip:' . $request->ip()),
            Limit::perMinutes(10, 15)->by($this->passwordResetAccountKey($request)),
        ]);
    }

    private function passwordResetAccountKey(Request $request): string
    {
        $email = $request->input('email');
        $email = is_string($email) ? strtolower(trim($email)) : '';

        return $request->route()->getName() . ':account:' . hash('sha256', $email);
    }
}
