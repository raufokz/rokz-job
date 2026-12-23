<?php

namespace App\Providers;

use App\Services\Search\MysqlFulltextDriver;
use App\Services\Search\SearchDriver;
use App\Support\SearchRateLimit;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // MVP has one search driver; a second one is added here, chosen by rokz.search.driver.
        $this->app->bind(SearchDriver::class, fn () => match (config('rokz.search.driver')) {
            default => new MysqlFulltextDriver,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Emails are Markdown. Without this, a job title such as "[Claim offer](https://…)"
        // would arrive as a working link in an email from ROKZ.
        Markdown::withSecuredEncoding();

        // CLAUDE.md: search 60/min per IP. Livewire filter changes share this budget (SearchRateLimit).
        RateLimiter::for(SearchRateLimit::LIMITER, fn (Request $request) => Limit::perMinute((int) config('rokz.search.per_minute'))
            ->by(SearchRateLimit::limiterKey((string) $request->ip())));
    }
}
