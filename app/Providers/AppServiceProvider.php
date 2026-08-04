<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12)
            ->mixedCase()
            ->numbers()
            ->symbols());

        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('appointment-booking', function (Request $request) {
            $ipKey = hash('sha256', (string) $request->ip());
            $rateLimitResponse = function (Request $request, array $headers) {
                $retryMinutes = max(1, (int) ceil(($headers['Retry-After'] ?? 60) / 60));

                return redirect()
                    ->route('appointments.book')
                    ->withInput($request->except(['_token', 'captcha_token', 'captcha_answer']))
                    ->withErrors([
                        'booking' => "Too many appointment attempts. Please wait {$retryMinutes} minute(s) and try again.",
                    ])
                    ->withHeaders($headers);
            };

            return [
                Limit::perMinute(max(1, (int) config('appointments.booking.rate_limits.per_minute', 5)))
                    ->by("appointment-booking-minute:{$ipKey}")
                    ->response($rateLimitResponse),
                Limit::perHour(max(1, (int) config('appointments.booking.rate_limits.per_hour', 20)))
                    ->by("appointment-booking-hour:{$ipKey}")
                    ->response($rateLimitResponse),
            ];
        });
    }
}
