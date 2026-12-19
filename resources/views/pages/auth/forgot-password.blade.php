<x-layouts::auth :title="__('Forgot Password — Bandari Maritime Academy')">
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
                        {{ __('Account Recovery') }}
                    </span>
                    <h1 class="mt-1 text-base font-extrabold tracking-tight text-white sm:text-lg">
                        {{ __('Forgot Password?') }}
                    </h1>
                    <p class="text-xs text-sky-100/90">
                        {{ __('Enter your registered @bma.ac.ke email to receive a reset link.') }}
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

        <!-- Recovery Form Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm ring-1 ring-slate-900/[0.02]">
            <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <form method="POST" action="{{ route('password.email') }}" @submit="submitting = true" class="flex flex-col gap-5 p-5">
                @csrf

                <!-- Email Address -->
                <div>
                    <flux:input
                        name="email"
                        :label="__('Institutional Email Address')"
                        type="email"
                        :value="old('email')"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="officer@bma.ac.ke"
                    />
                    <p class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                        <svg class="h-3.5 w-3.5 shrink-0 text-[#019ed5]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Zm0 0c0 1.657 1.007 3 2.25 3S21 13.657 21 12a9 9 0 1 0-2.636 6.364M16.5 12V8.25" />
                        </svg>
                        <span>{{ __('Reset links expire automatically for staff security.') }}</span>
                    </p>
                </div>

                <flux:button
                    variant="primary"
                    type="submit"
                    x-bind:disabled="submitting"
                    class="w-full !rounded-xl !bg-gradient-to-r !from-[#073B65] !to-[#0a4d82] !py-2.5 !text-xs !font-bold !text-white shadow-sm shadow-[#073B65]/20 transition-all duration-150 hover:!from-[#052e50] hover:!to-[#073B65] focus:!ring-2 focus:!ring-[#019ed5] disabled:cursor-not-allowed disabled:opacity-75 sm:!text-sm"
                    data-test="email-password-reset-link-button"
                >
                    <span x-show="!submitting" class="inline-flex items-center justify-center gap-2">
                        <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>{{ __('Email password reset link') }}</span>
                    </span>

                    <span x-cloak x-show="submitting" class="inline-flex items-center justify-center gap-2">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-[#F4C542]" aria-hidden="true"></span>
                        <span>{{ __('Sending reset link...') }}</span>
                    </span>
                </flux:button>
            </form>
        </div>

        <!-- Return to Login -->
        <div class="flex items-center justify-between border-t border-slate-200/80 pt-4 text-xs text-slate-500">
            <a href="{{ route('login') }}" wire:navigate
                class="inline-flex items-center gap-1.5 font-bold text-[#073B65] transition hover:text-[#019ed5]">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>{{ __('Return to log in') }}</span>
            </a>

            <span class="text-[11px] font-medium text-slate-400">
                {{ __('BMA ICT Support') }}
            </span>
        </div>
    </div>
</x-layouts::auth>