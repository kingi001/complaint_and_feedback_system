<x-layouts::auth :title="__('Reset Password — Bandari Maritime Academy')">
    <div x-data="{ submitting: false }" class="flex flex-col gap-6">

        <!-- Institutional Header & Brand Accent -->
        <div class="relative overflow-hidden rounded-2xl border border-[#073B65]/20 bg-gradient-to-br from-[#073B65] via-[#075985] to-[#019ed5] p-5 text-white shadow-md shadow-[#073B65]/15">
            <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#073B65] via-[#38bdf8] to-[#F4C542]"></div>

            <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full border-[12px] border-white/10" aria-hidden="true"></div>

            <div class="relative flex items-center gap-3.5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-white p-1.5 shadow-sm ring-2 ring-white/15">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>

                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#F4C542] ring-1 ring-white/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#F4C542]" aria-hidden="true"></span>
                        {{ __('Credential Reset') }}
                    </span>
                    <h1 class="mt-1 text-base font-extrabold tracking-tight text-white sm:text-lg">
                        {{ __('Reset Password') }}
                    </h1>
                    <p class="text-xs text-sky-100/90">
                        {{ __('Choose a strong new password to secure your institutional account.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Session Status -->
        @if (session('status'))
            <div role="status" aria-live="polite"
                class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/95 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-2xs">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                <x-auth-session-status class="text-left" :status="session('status')" />
            </div>
        @endif

        <!-- Reset Form Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm ring-1 ring-slate-900/[0.02]">
            <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <form method="POST" action="{{ route('password.update') }}" @submit="submitting = true" class="flex flex-col gap-5 p-5">
                @csrf

                <!-- Token -->
                <input type="hidden" name="token" value="{{ request()->route('token') }}">

                <!-- Email Address -->
                <flux:input
                    name="email"
                    :value="old('email', request('email'))"
                    :label="__('Institutional Email Address')"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="officer@bma.ac.ke"
                />

                <!-- Password -->
                <flux:input
                    name="password"
                    :label="__('New password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Enter new password')"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />

                <!-- Confirm Password -->
                <flux:input
                    name="password_confirmation"
                    :label="__('Confirm new password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Re-enter new password')"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />

                <div class="pt-1">
                    <flux:button
                        type="submit"
                        variant="primary"
                        x-bind:disabled="submitting"
                        class="w-full !rounded-xl !bg-gradient-to-r !from-[#073B65] !to-[#0a4d82] !py-2.5 !text-xs !font-bold !text-white shadow-sm shadow-[#073B65]/20 transition-all duration-150 hover:!from-[#052e50] hover:!to-[#073B65] focus:!ring-2 focus:!ring-[#019ed5] disabled:cursor-not-allowed disabled:opacity-75 sm:!text-sm"
                        data-test="reset-password-button"
                    >
                        <span x-show="!submitting" class="inline-flex items-center justify-center gap-2">
                            <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                            <span>{{ __('Reset password') }}</span>
                        </span>

                        <span x-cloak x-show="submitting" class="inline-flex items-center justify-center gap-2">
                            <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-[#F4C542]" aria-hidden="true"></span>
                            <span>{{ __('Updating password...') }}</span>
                        </span>
                    </flux:button>
                </div>
            </form>
        </div>

        <!-- Return to Login -->
        <div class="flex items-center justify-between border-t border-slate-200/80 pt-4 text-xs text-slate-500">
            <a href="{{ route('login') }}" wire:navigate
                class="inline-flex items-center gap-1.5 font-bold text-[#073B65] transition hover:text-[#019ed5]">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>{{ __('Back to log in') }}</span>
            </a>

            <span class="text-[11px] font-medium text-slate-400">
                {{ __('Fortify Protected') }}
            </span>
        </div>
    </div>
</x-layouts::auth>