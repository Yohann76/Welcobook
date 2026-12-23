<?php

namespace App\Providers;

use App\Models\User;
use App\Support\AdminAccess;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The webhook route is declared in routes/webhooks.php, where it requires a signing secret.
        Cashier::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // The administration area looks like a missing page to everyone else.
        Gate::define(AdminAccess::ABILITY, fn (User $user): Response => AdminAccess::allows($user)
            ? Response::allow()
            : Response::denyAsNotFound());

        // Access is kept while Stripe retries a failed payment; it ends when Stripe cancels.
        Cashier::keepPastDueSubscriptionsActive();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
