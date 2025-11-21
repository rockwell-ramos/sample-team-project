<?php

namespace App\Providers;

use App\Models\Part;
use App\Models\Team;
use App\Models\TeamPartPrice;
use App\Policies\PartPolicy;
use App\Policies\TeamPartPricePolicy;
use App\Policies\TeamPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Part::class => PartPolicy::class,
        TeamPartPrice::class => TeamPartPricePolicy::class,
        Team::class => TeamPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('is-admin', fn($user) => $user->role === 'system_admin');
        Gate::define('is-team-lead', fn($user) => $user->role === 'team_admin');
        Gate::define('is-member', fn($user) => $user->role === 'team_member');
    }
}
