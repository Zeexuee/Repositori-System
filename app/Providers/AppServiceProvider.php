<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\BroadcastEmail;
use App\Models\Bureau;
use App\Models\Decree;
use App\Models\IncomingMail;
use App\Models\OutgoingMail;
use App\Models\User;
use App\Observers\AuditLogObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        IncomingMail::observe(AuditLogObserver::class);
        OutgoingMail::observe(AuditLogObserver::class);
        User::observe(AuditLogObserver::class);
        BroadcastEmail::observe(AuditLogObserver::class);
        Bureau::observe(AuditLogObserver::class);
        Decree::observe(AuditLogObserver::class);

        RateLimiter::for('decree-api', function (Request $request): Limit {
            $keyToken = (string) ($request->header('X-API-Key') ?: $request->bearerToken() ?: '');
            $identifier = $keyToken !== ''
                ? sha1($keyToken).'|'.$request->ip()
                : (string) $request->ip();

            return Limit::perMinute((int) config('decree_api.rate_limit_per_minute', 60))
                ->by($identifier);
        });

        RateLimiter::for('decree-api-files', function (Request $request): Limit {
            return Limit::perMinute((int) config('decree_api.file_rate_limit_per_minute', 120))
                ->by((string) $request->ip());
        });
    }
}
