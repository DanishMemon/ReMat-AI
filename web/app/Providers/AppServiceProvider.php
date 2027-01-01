<?php

namespace App\Providers;

use App\Models\MaterialListing;
use App\Models\MaterialRequirement;
use App\Observers\MaterialListingObserver;
use App\Observers\MaterialRequirementObserver;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        MaterialListing::observe(MaterialListingObserver::class);
        MaterialRequirement::observe(MaterialRequirementObserver::class);
    }
}
