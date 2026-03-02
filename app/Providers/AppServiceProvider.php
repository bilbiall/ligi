<?php

namespace App\Providers;

use App\Models\Blog;
use App\Models\TeamMatch;
use App\Policies\BlogPolicy;
use App\Policies\MatchPolicy;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Blog::class, BlogPolicy::class);
        Gate::policy(TeamMatch::class, MatchPolicy::class);

        Vite::prefetch(concurrency: 3);
    }
}
