<?php

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile Settings — Bandari Maritime Academy')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('admin.dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
        Flux::toast(variant: 'success', text: __('Verification link sent to your email.'));
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function initials(): string
    {
        return Str::of(Auth::user()->name)
            ->explode(' ')
            ->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }
}; ?>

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
                        Administration Console • Staff Account Settings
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
                <span class="font-bold text-slate-800">Profile Settings</span>
            </div>

            <!-- Settings Section Switcher Pills -->
            <nav aria-label="Account settings navigation" class="flex items-center gap-2">
                <a href="/settings/profile" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#073B65] px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs">
                    <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Profile</span>
                </a>

                <a href="/settings/security" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                    <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Security &amp; 2FA</span>
                </a>
            </nav>
        </div>

        <!-- Staff Identity Summary Banner -->
        <div
            class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-gradient-to-br from-[#073B65] via-[#063256] to-[#04233d] p-5 text-white shadow-2xs sm:px-7">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#019ed5] via-[#38bdf8] to-[#F4C542]"></div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div
                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-[#F4C542]/40 bg-white/10 text-lg font-extrabold tracking-wider text-[#F4C542] shadow-2xs">
                        {{ $this->initials }}
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="truncate text-base font-extrabold text-white sm:text-lg">
                                {{ auth()->user()->name }}
                            </h2>
                            <span
                                class="inline-flex items-center rounded-full bg-[#F4C542]/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#F4C542] ring-1 ring-[#F4C542]/30">
                                {{ auth()->user()->role?->label() ?? 'Staff Officer' }}
                            </span>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-sky-200/90 sm:text-sm">
                            {{ auth()->user()->email }}
                        </p>
                        <p class="mt-1 text-[11px] text-sky-300/75">
                            Bandari Maritime Academy • Administration Staff Member
                        </p>
                    </div>
                </div>

                <div class="flex flex-col items-start gap-2 sm:items-end">
                    @if ($this->hasUnverifiedEmail)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/20 px-3 py-1 text-[11px] font-bold text-amber-200 ring-1 ring-amber-400/40">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                            Unverified Email
                        </span>
                    @else
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-3 py-1 text-[11px] font-bold text-emerald-200 ring-1 ring-emerald-400/40">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            Verified Account
                        </span>
                    @endif

                    <span class="text-[11px] text-sky-200/70">
                        Member since {{ auth()->user()->created_at?->format('M Y') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Personal & Contact Details Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-7">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#073B65] sm:text-base">
                            {{ __('Personal & Contact Details') }}
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ __('Displayed on case activity logs, resolution records, and administrative notices.') }}
                        </p>
                    </div>
                    <span
                        class="hidden rounded-lg bg-sky-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-[#019ed5] ring-1 ring-sky-200/70 sm:inline-block">
                        BMA Staff
                    </span>
                </div>
            </div>

            <form wire:submit="updateProfileInformation" class="space-y-5 p-5 sm:p-7">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <!-- Full Name -->
                    <div>
                        <flux:input
                            wire:model="name"
                            :label="__('Full Name')"
                            type="text"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="e.g. Khamis Kingi Bahati"
                        />
                    </div>

                    <!-- Email Address -->
                    <div>
                        <flux:input
                            wire:model="email"
                            :label="__('Institutional Email Address')"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="officer@bma.ac.ke"
                        />
                    </div>
                </div>

                @if ($this->hasUnverifiedEmail)
                    <div class="rounded-xl border border-amber-200 bg-amber-50/80 p-3.5 text-xs text-amber-900">
                        <p class="font-semibold">
                            {{ __('Your email address is unverified.') }}
                            <button
                                type="button"
                                wire:click="resendVerificationNotification"
                                class="ml-1 cursor-pointer font-bold text-[#073B65] underline decoration-[#019ed5] underline-offset-2 hover:text-[#019ed5]"
                            >
                                {{ __('Click here to re-send the verification email.') }}
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-1.5 font-bold text-emerald-700">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </p>
                        @endif
                    </div>
                @endif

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
                        data-test="update-profile-button"
                    >
                        <span class="inline-flex items-center justify-center gap-2">
                            <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ __('Save Changes') }}</span>
                        </span>
                    </flux:button>
                </div>
            </form>
        </div>

        <!-- Danger Zone / Account Deletion -->
        <div class="overflow-hidden rounded-2xl border border-rose-200/80 bg-rose-50/30 p-5 shadow-2xs sm:p-7">
            <livewire:pages::settings.delete-user-form />
        </div>
    </main>
</div>