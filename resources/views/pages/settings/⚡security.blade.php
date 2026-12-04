<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Attributes\On;

new #[Title('Security settings')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;


    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }


    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }
}; 
?>

<div class="min-h-screen w-full bg-slate-50/80">
    <!-- Sticky BMA Brand Header -->
    <header class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative Rings -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2.5 sm:px-8 lg:px-10">
            <!-- Logo & Academy Branding -->
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="group flex min-w-0 items-center gap-3.5 sm:gap-4">
                <div
                    class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15 transition-all duration-300 group-hover:scale-105 group-hover:ring-white/30 sm:h-14 sm:w-14">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>

                <div class="min-w-0">
                    <h1 class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-lg md:text-xl">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-7 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/85 sm:text-xs">
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>

                    <p class="mt-0.5 hidden text-[11px] text-sky-100/90 sm:block">
                        Administration Console • Staff Account Security
                    </p>
                </div>
            </a>

            <!-- Right Actions: Navigation & Log Out -->
            <div class="flex shrink-0 items-center gap-2.5">
                <a href="{{ route('admin.dashboard') }}" wire:navigate
                    class="hidden items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold text-white backdrop-blur-sm transition hover:bg-white/20 sm:inline-flex">
                    <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Console</span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="group inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-3.5 py-2 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60 sm:px-4">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Log Out</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Centered Content Container -->
    <main class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <!-- Sub-Navigation & Breadcrumb Bar -->
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                <a href="{{ route('admin.dashboard') }}" wire:navigate class="text-[#073B65] transition hover:text-[#019ed5]">
                    Overview
                </a>
                <span class="text-slate-300">/</span>
                <span class="font-bold text-slate-800">Security &amp; Two-Factor Authentication</span>
            </div>

            <!-- Settings Section Switcher Pills -->
            <nav aria-label="Account settings navigation" class="flex items-center gap-2">
                <a href="/settings/profile" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                    <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Profile</span>
                </a>

                <a href="/settings/security" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#073B65] px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs">
                    <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Security &amp; 2FA</span>
                </a>
            </nav>
        </div>

        <!-- Account Security Posture Banner -->
        <div
            class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-gradient-to-br from-[#073B65] via-[#063256] to-[#04233d] p-5 text-white shadow-2xs sm:px-7">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#019ed5] via-[#38bdf8] to-[#F4C542]"></div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div
                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-[#F4C542]/40 bg-white/10 text-[#F4C542] shadow-2xs">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-extrabold text-white sm:text-lg">
                                {{ __('Account Security & Access Protection') }}
                            </h2>
                            <span
                                class="inline-flex items-center rounded-full bg-[#F4C542]/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#F4C542] ring-1 ring-[#F4C542]/30">
                                {{ auth()->user()->role?->label() ?? 'Staff Officer' }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-sky-200/90 sm:text-sm">
                            {{ __('Protect sensitive complaint dossiers, resolution notes, and institutional reports.') }}
                        </p>
                    </div>
                </div>

                @if ($canManageTwoFactor)
                    <div class="flex flex-col items-start gap-1.5 sm:items-end">
                        @if ($twoFactorEnabled)
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-3 py-1 text-[11px] font-bold text-emerald-200 ring-1 ring-emerald-400/40">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                2FA Active
                            </span>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/20 px-3 py-1 text-[11px] font-bold text-amber-200 ring-1 ring-amber-400/40">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                2FA Recommended
                            </span>
                        @endif

                        <span class="text-[11px] text-sky-200/70">
                            {{ auth()->user()->email }}
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Update Password Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-7">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#073B65] sm:text-base">
                            {{ __('Update Password') }}
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ __('Ensure your account uses a long, random password to stay secure.') }}
                        </p>
                    </div>
                    <span
                        class="hidden rounded-lg bg-sky-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-[#019ed5] ring-1 ring-sky-200/70 sm:inline-block">
                        Credentials
                    </span>
                </div>
            </div>

            <form method="POST" wire:submit="updatePassword" class="space-y-5 p-5 sm:p-7">
                <div class="max-w-md">
                    <flux:input
                        wire:model="current_password"
                        :label="__('Current password')"
                        type="password"
                        required
                        autocomplete="current-password"
                        viewable
                    />
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <flux:input
                            wire:model="password"
                            :label="__('New password')"
                            type="password"
                            required
                            autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable
                        />
                    </div>

                    <div>
                        <flux:input
                            wire:model="password_confirmation"
                            :label="__('Confirm new password')"
                            type="password"
                            required
                            autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable
                        />
                    </div>
                </div>

                <div class="flex flex-col-reverse items-center justify-between gap-3 border-t border-slate-100 pt-4 sm:flex-row">
                    <a href="{{ route('admin.dashboard') }}" wire:navigate
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-100 hover:text-[#073B65] sm:w-auto">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>{{ __('Back to Console') }}</span>
                    </a>

                    <flux:button
                        variant="primary"
                        type="submit"
                        class="w-full !rounded-xl !bg-[#073B65] !px-5 !py-2 !text-xs !font-bold !text-white shadow-2xs transition hover:!bg-[#052e50] focus:!ring-2 focus:!ring-[#019ed5] sm:w-auto"
                        data-test="update-password-button"
                    >
                        <span class="inline-flex items-center justify-center gap-2">
                            <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ __('Update Password') }}</span>
                        </span>
                    </flux:button>
                </div>
            </form>
        </div>

        <!-- Two-Factor Authentication Card -->
        @if ($canManageTwoFactor)
            <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs" wire:cloak>
                <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-7">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#073B65] sm:text-base">
                                {{ __('Two-Factor Authentication (2FA)') }}
                            </h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ __('Add an extra layer of verification using an authenticator app on your phone.') }}
                            </p>
                        </div>

                        @if ($twoFactorEnabled)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200/80">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                {{ __('Enabled') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold text-slate-600 ring-1 ring-slate-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                {{ __('Disabled') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="space-y-5 p-5 text-sm sm:p-7">
                    @if ($twoFactorEnabled)
                        <div class="flex items-start gap-3 rounded-xl border border-emerald-200/80 bg-emerald-50/60 p-4 text-xs leading-relaxed text-emerald-900">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p>
                                {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                            </p>
                        </div>

                        <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />

                        <div class="flex justify-start border-t border-slate-100 pt-4">
                            <flux:button
                                variant="danger"
                                wire:click="disable"
                                class="!rounded-xl !px-4 !py-2 !text-xs !font-bold"
                            >
                                {{ __('Disable 2FA') }}
                            </flux:button>
                        </div>
                    @else
                        <div class="flex items-start gap-3 rounded-xl border border-sky-200/80 bg-sky-50/60 p-4 text-xs leading-relaxed text-[#075985]">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <p>
                                {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone (such as Google Authenticator or Microsoft Authenticator).') }}
                            </p>
                        </div>

                        <div class="flex justify-start pt-1">
                            <flux:modal.trigger name="two-factor-setup-modal">
                                <flux:button
                                    variant="primary"
                                    wire:click="$dispatch('start-two-factor-setup')"
                                    class="!rounded-xl !bg-[#073B65] !px-5 !py-2 !text-xs !font-bold !text-white shadow-2xs transition hover:!bg-[#052e50]"
                                >
                                    <span class="inline-flex items-center gap-2">
                                        <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        <span>{{ __('Enable 2FA') }}</span>
                                    </span>
                                </flux:button>
                            </flux:modal.trigger>

                            <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </main>
</div>
