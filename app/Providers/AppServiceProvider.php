<?php

namespace App\Providers;

use App\Support\ContentResolver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One request-scoped resolver shared by page controllers and Blade
        // components so preview state and query caches stay consistent.
        $this->app->singleton(ContentResolver::class, fn (): ContentResolver => new ContentResolver());
    }

    public function boot(): void
    {
        // Drop the request-scoped resolver after each request so preview mode
        // and query caches never leak into the next request. Feature tests
        // handle several requests within one application instance, so this
        // keeps every request as fresh as it is under a real web server.
        $this->app->terminating(function (): void {
            $this->app->forgetInstance(ContentResolver::class);
        });
    }
}
