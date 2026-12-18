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
    <!-- Sticky BMA Brand Header -->
    <header
        class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative Rings -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-48 w-48 rounded-full border-[24px] border-white"></div>
            <div class="absolute -right-5 -bottom-24 h-56 w-56 rounded-full border-[16px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-1.5 sm:px-6 lg:px-8">
            <!-- Logo & Academy Branding -->
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="group flex min-w-0 items-center gap-3">
                <div
                    class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1 shadow-sm shadow-[#04233d]/30 ring-1 ring-white/15 transition-transform duration-200 group-hover:scale-105 sm:h-11 sm:w-11">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>

                <div class="min-w-0">
                    <h1
                        class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-base md:text-lg">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-0.5 flex items-center gap-1.5">
                        <div class="h-[2px] w-6 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/85">
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>
                </div>
            </a>

            <!-- Right Actions: Navigation & Log Out -->
            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('admin.dashboard') }}" wire:navigate
                    class="hidden items-center gap-1 rounded-lg border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold text-white backdrop-blur-sm transition hover:bg-white/20 sm:inline-flex">
                    <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Console</span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="group inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#F4C542]/40 bg-[#04233d]/60 px-3 py-1.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-150 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-3.5 w-3.5 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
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
    <main class="mx-auto max-w-4xl space-y-3.5 px-4 py-4 sm:px-6 lg:px-8">

        <!-- Sub-Navigation & Breadcrumb Bar -->
        <div
            class="flex flex-col gap-2 rounded-xl border border-slate-200/90 bg-white px-4 py-2.5 shadow-2xs sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                <a href="{{ route('admin.dashboard') }}" wire:navigate
                    class="inline-flex items-center gap-1 font-bold text-[#073B65] transition hover:text-[#019ed5]">
                    <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Overview</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="font-bold text-slate-800">Security &amp; Two-Factor Authentication</span>
            </div>

            <!-- Settings Section Switcher Pills -->
            <nav aria-label="Account settings navigation"
                class="flex items-center gap-1.5 rounded-lg bg-slate-100/80 p-0.5 ring-1 ring-slate-200/70">
                <a href="/settings/profile" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-bold text-slate-600 transition hover:bg-white hover:text-[#073B65]">
                    <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Profile</span>
                </a>

                <a href="/settings/security" wire:navigate aria-current="page"
                    class="inline-flex items-center gap-1.5 rounded-md bg-[#073B65] px-2.5 py-1 text-xs font-bold text-white shadow-2xs">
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
            class="relative overflow-hidden rounded-xl border border-slate-800/80 bg-gradient-to-br from-[#073B65] via-[#063256] to-[#04233d] px-4 py-3.5 text-white shadow-xs sm:px-5">
            <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-[#019ed5] via-sky-300 to-[#F4C542]"></div>
            <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-[#019ed5]/15 blur-xl">
            </div>

            <div class="relative flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#F4C542]/40 bg-white/10 text-[#F4C542] shadow-2xs ring-1 ring-white/10">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h2 class="text-base font-extrabold leading-tight tracking-tight text-white">
                                {{ __('Account Security & Access Protection') }}
                            </h2>
                            @php
                            $user = auth()->user();
                            $role = $user?->role;
                            $roleLabel = match (true) {
                            is_object($role) && method_exists($role, 'label') => $role->label(),
                            is_string($role) && filled($role) => \Illuminate\Support\Str::headline($role),
                            method_exists($user, 'getRoleNames') && $user->getRoleNames()->isNotEmpty()
                            => \Illuminate\Support\Str::headline($user->getRoleNames()->first()),
                            default => 'Staff Officer',
                            };
                            @endphp
                        </div>
                        <p class="mt-0.5 text-xs leading-snug text-sky-100/85">
                            {{ __('Protect sensitive complaint dossiers, resolution notes, and institutional reports.')
                            }}
                        </p>
                    </div>
                </div>
                @if ($canManageTwoFactor)
                <div
                    class="flex flex-row items-center justify-between gap-2 border-t border-white/10 pt-2 sm:flex-col sm:items-end sm:justify-center sm:gap-1 sm:border-t-0 sm:pt-0">
                    @if ($twoFactorEnabled)
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-[10px] font-bold leading-none text-emerald-200 ring-1 ring-emerald-400/40">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        2FA Active
                    </span>
                    @else
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/20 px-2.5 py-0.5 text-[10px] font-bold leading-none text-amber-200 ring-1 ring-amber-400/40">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                        2FA Recommended
                    </span>
                    @endif

                    <span class="truncate text-[11px] font-medium leading-tight text-sky-200/75">
                        {{ auth()->user()->email }}
                    </span>
                </div>
                @endif
            </div>
        </div>

        <!-- Update Password Card -->
        <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
            <div
                class="flex items-center justify-between gap-2 border-b border-slate-100 bg-gradient-to-r from-slate-50/90 to-white px-4 py-2.5 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#073B65]/8 text-[#073B65] ring-1 ring-[#073B65]/15">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </span>
                    <div>
                        <h3
                            class="text-xs font-extrabold uppercase tracking-wider text-[#073B65] sm:text-sm sm:normal-case sm:tracking-normal">
                            {{ __('Update Password') }}
                        </h3>
                        <p class="text-[11px] leading-snug text-slate-500">
                            {{ __('Ensure your account uses a long, random password to stay secure.') }}
                        </p>
                    </div>
                </div>
                <span
                    class="hidden shrink-0 rounded-md bg-sky-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#019ed5] ring-1 ring-sky-200/70 sm:inline-block">
                    Credentials
                </span>
            </div>

            <form method="POST" wire:submit="updatePassword" class="space-y-3.5 px-4 py-3.5 sm:px-5">
                <div class="max-w-md">
                    <flux:input wire:model="current_password" :label="__('Current password')" type="password" required
                        autocomplete="current-password" viewable />
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <flux:input wire:model="password" :label="__('New password')" type="password" required
                            autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable />
                    </div>

                    <div>
                        <flux:input wire:model="password_confirmation" :label="__('Confirm new password')"
                            type="password" required autocomplete="new-password"
                            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                            viewable />
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse items-center justify-between gap-2 border-t border-slate-100 pt-3 sm:flex-row">
                    <a href="{{ route('admin.dashboard') }}" wire:navigate
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:border-[#019ed5]/50 hover:bg-sky-50/50 hover:text-[#073B65] sm:w-auto">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>{{ __('Back to Console') }}</span>
                    </a>

                    <flux:button variant="primary" type="submit" wire:loading.attr="disabled"
                        wire:target="updatePassword"
                        class="w-full !rounded-lg !bg-[#073B65] !px-4 !py-1.5 !text-xs !font-bold !text-white shadow-2xs transition hover:!bg-[#052e50] focus:!ring-2 focus:!ring-[#019ed5] disabled:opacity-60 sm:w-auto"
                        data-test="update-password-button">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            <span wire:loading.remove wire:target="updatePassword">{{ __('Update Password') }}</span>
                            <span wire:loading wire:target="updatePassword">{{ __('Updating...') }}</span>
                        </span>
                    </flux:button>
                </div>
            </form>
        </div>

        <!-- Two-Factor Authentication Card -->
        @if ($canManageTwoFactor)
        <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs" wire:cloak>
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-gradient-to-r from-slate-50/90 to-white px-4 py-2.5 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-[#019ed5] ring-1 ring-sky-200/80">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <div>
                        <h3
                            class="text-xs font-extrabold uppercase tracking-wider text-[#073B65] sm:text-sm sm:normal-case sm:tracking-normal">
                            {{ __('Two-Factor Authentication (2FA)') }}
                        </h3>
                        <p class="text-[11px] leading-snug text-slate-500">
                            {{ __('Add an extra layer of verification using an authenticator app on your phone.') }}
                        </p>
                    </div>
                </div>

                @if ($twoFactorEnabled)
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold leading-none text-emerald-700 ring-1 ring-emerald-200/80">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ __('Enabled') }}
                </span>
                @else
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold leading-none text-slate-600 ring-1 ring-slate-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                    {{ __('Disabled') }}
                </span>
                @endif
            </div>

            <div class="space-y-3.5 px-4 py-3.5 text-xs sm:px-5">
                @if ($twoFactorEnabled)
                <div
                    class="flex items-start gap-2.5 rounded-lg border border-emerald-200/80 bg-emerald-50/70 px-3.5 py-2.5 text-xs leading-relaxed text-emerald-950">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p>
                        {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from
                        the TOTP-supported application on your phone.') }}
                    </p>
                </div>

                <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />

                <div class="flex justify-start border-t border-slate-100 pt-3">
                    <flux:button variant="danger" wire:click="disable"
                        class="!rounded-lg !px-3.5 !py-1.5 !text-xs !font-bold">
                        {{ __('Disable 2FA') }}
                    </flux:button>
                </div>
                @else
                <div
                    class="flex items-start gap-2.5 rounded-lg border border-sky-200/80 bg-sky-50/70 px-3.5 py-2.5 text-xs leading-relaxed text-[#075985]">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#019ed5]" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <p>
                        {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during
                        login. This pin can be retrieved from a TOTP-supported application on your phone (such as Google
                        Authenticator or Microsoft Authenticator).') }}
                    </p>
                </div>

                <div class="flex justify-start">
                    <flux:modal.trigger name="two-factor-setup-modal">
                        <flux:button variant="primary" wire:click="$dispatch('start-two-factor-setup')"
                            class="!rounded-lg !bg-[#073B65] !px-4 !py-1.5 !text-xs !font-bold !text-white shadow-2xs transition hover:!bg-[#052e50]">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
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