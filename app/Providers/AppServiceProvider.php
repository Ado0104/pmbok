<?php

declare(strict_types=1);

namespace App\Providers;

use App\Policies\CmiPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('view-portfolio-cmi', [CmiPolicy::class, 'viewPortfolio']);
        Gate::define('view-project-cmi', [CmiPolicy::class, 'viewProject']);
    }
}
