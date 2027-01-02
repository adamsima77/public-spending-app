<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\LotTender;
use App\Models\Notice;
use App\Models\NoticeLot;
use App\Models\Organization;
use App\Models\SettledContract;
use App\Services\NoticeLotService;
use App\Services\NoticeService;
use App\Services\OrganizationService;
use App\Services\SettledContractService;
use App\Services\TenderService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::bind('notice', fn(string $identifier): Notice
            => app(NoticeService::class)->resolveRouteIdentifier($identifier));
        Route::bind('noticeLot', fn(string $identifier): NoticeLot
            => app(NoticeLotService::class)->resolveRouteIdentifier($identifier));
        Route::bind('tender', fn(string $identifier): LotTender
            => app(TenderService::class)->resolveRouteIdentifier($identifier));
        Route::bind('settledContract', fn(string $identifier): SettledContract
            => app(SettledContractService::class)->resolveRouteIdentifier($identifier));
        Route::bind('organization', fn(string $identifier): Organization
            => app(OrganizationService::class)->getByIdentifier($identifier));

        RateLimiter::for('public-api', function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('admin-api', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        RateLimiter::for('contact-messages', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('exports-create', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        RateLimiter::for('exports-status', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        RateLimiter::for('exports-download', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });
    }
}
