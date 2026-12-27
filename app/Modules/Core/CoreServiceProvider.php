<?php

declare(strict_types=1);

namespace App\Modules\Core;

use App\Models\User;
use App\Modules\Core\Application\Policies\SchoolPolicy;
use App\Modules\Core\Application\Policies\UserPolicy;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Core\Interface\Console\MigratePublicContentSettings;
use App\Modules\Core\Interface\Console\NeutralizePublicContentDefaults;
use App\Modules\Core\Interface\Console\PrunePublicContentMedia;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    /**
     * Register Core module bindings.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap Core module policies and bindings.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(School::class, SchoolPolicy::class);

        Gate::define('public-content.edit', static fn (User $user): bool => $user->is_active && $user->hasRole(['admin', 'operator']));
        Gate::define('public-content.publish', static fn (User $user): bool => $user->is_active && $user->hasRole('admin'));

        if ($this->app->runningInConsole()) {
            $this->commands([
                MigratePublicContentSettings::class,
                NeutralizePublicContentDefaults::class,
                PrunePublicContentMedia::class,
            ]);
        }
    }
}
