<?php

namespace App\Providers;

use App\Services\Search\MysqlFulltextDriver;
use App\Services\Search\SearchDriver;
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
        //
    }
}
