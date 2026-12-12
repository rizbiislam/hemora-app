<?php

namespace App\Providers;

use App\Models\AbuseReport;
use App\Models\DirectChat;
use App\Models\SiteSetting;
use App\Models\User;
use App\Policies\AbuseReportPolicy;
use App\Policies\DirectChatPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        Gate::policy(DirectChat::class, DirectChatPolicy::class);
        Gate::policy(AbuseReport::class, AbuseReportPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('roktodesk-login', function (Request $request): Limit {
            $perMin = SiteSetting::getInt('rate_limit_login_per_min', 2, 60);
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute($perMin)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('roktodesk-register', function (Request $request): Limit {
            $perMin = SiteSetting::getInt('rate_limit_register_per_min', 1, 30);

            return Limit::perMinute($perMin)->by($request->ip());
        });

        RateLimiter::for('roktodesk-chat', function (Request $request): Limit {
            $perMin = SiteSetting::getInt('rate_limit_chat_per_min', 3, 120);

            return Limit::perMinute($perMin)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('roktodesk-report', function (Request $request): Limit {
            $perMin = SiteSetting::getInt('rate_limit_report_per_min', 1, 30);

            return Limit::perMinute($perMin)->by((string) ($request->user()?->id ?? $request->ip()));
        });
    }
}
