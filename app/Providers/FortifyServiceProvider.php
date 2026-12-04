<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, RateLimiter};
use Illuminate\Support\{ServiceProvider, Str};
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        
        Fortify::authenticateUsing(function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));

            if (! preg_match('/^[A-Za-z0-9._%+-]+@bma\.ac\.ke$/i', $email)) {
                throw ValidationException::withMessages([
                    'email' => __('Only @bma.ac.ke institutional email addresses can sign in to this portal.'),
                ]);
            }

            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            // Optional: block inactive staff accounts if you have an is_active column
            if (isset($user->is_active) && ! $user->is_active) {
                throw ValidationException::withMessages([
                    'email' => __('This staff account has been deactivated. Contact ICT.'),
                ]);
            }

            return $user;
        });
    
    }

    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $email = config('fortify.lowercase_usernames')
                ? Str::lower((string) $request->input(Fortify::username()))
                : (string) $request->input(Fortify::username());

            $user = User::where('email', $email)->first();

            if ($user && Hash::check((string) $request->input('password'), $user->password)) {
                if (! $user->is_active) {
                    throw ValidationException::withMessages([
                        Fortify::username() => __('This staff account is inactive. Please contact system administration.'),
                    ]);
                }

                return $user;
            }

            return null;
        });
    }

    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}