<?php

namespace App\Providers;
use Illuminate\Support\Facades\{DB, Date, Event, Gate};
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Auth\Events\Login;
use Carbon\CarbonImmutable;

use App\Models\User;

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
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->is_active) {
                return false;
            }

            if ($user->hasRole(['Super Admin', 'super-admin'])) {
                return true;
            }

            return null; // Let Spatie Laravel Permission handle the check
        });
        $this->configureDefaults();
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && request()->hasSession()) {
                request()->session()->flash('toast', [
                    'type' => 'success',
                    'title' => 'Signed in',
                    'message' => 'Welcome back, ' . ($event->user->name ?? 'ICT Staff') . '.',
                ]);
            }
        });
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
