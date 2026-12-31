<?php

namespace App\Providers;

use App\Http\Responses\PasskeyLoginResponse;
use App\Models\Admin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Laravel\Passkeys\Passkeys;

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
        // The Super Administrator passes every permission check (social-cart-app pattern).
        Gate::before(fn (mixed $user): ?bool => $user instanceof Admin && $user->isSuperAdmin() ? true : null);

        // Stored in UTC, shown in the viewer's zone: $model->created_at->forViewer()->format(…).
        // Only for moments; a plain date such as a value date must not be shifted.
        Carbon::macro('forViewer', fn () => $this->copy()->setTimezone(config('app.display_timezone')));

        $this->configureRateLimiters();
        $this->configurePasskeys();
    }

    private function configurePasskeys(): void
    {
        $this->app->singleton(PasskeyLoginResponseContract::class, PasskeyLoginResponse::class);

        // Never "remember me": a remembered login would survive "log out other sessions".
        Passkeys::authorizeLoginUsing(function (Request $request): bool {
            $request->merge(['remember' => false]);

            return true;
        });
    }

    private function configureRateLimiters(): void
    {
        // Customer API: keyed by user when signed in, by IP otherwise.
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by(
            $request->user()?->getAuthIdentifier() ?: $request->ip(),
        ));

        // Sign-up, login and forgot password: 10 requests a minute per IP. Wrong passwords
        // also lock the account + IP pair (Api\V1\Auth\AuthService) and each code allows 5 tries.
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(10)->by('auth:'.$request->ip()));

        // KYC uploads: 30 files a minute per customer.
        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinute(30)->by('uploads:'.($request->user()?->getAuthIdentifier() ?: $request->ip())));

        // Selfie links: 10 requests a minute per IP (the link itself is the secret).
        RateLimiter::for('selfie-links', fn (Request $request): Limit => Limit::perMinute(10)->by('selfie-links:'.$request->ip()));

        // Website contact form: 5 messages a minute per IP.
        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perMinute(5)->by('contact:'.$request->ip()));
    }
}
