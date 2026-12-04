<x-layouts::auth :title="__('Forgot Password — Bandari Maritime Academy')">
    <div class="flex flex-col gap-6">
        <!-- Institutional Badge & Header -->
        <div class="space-y-2 text-center sm:text-left">
            <div class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#075985] ring-1 ring-sky-200/80">
                <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                {{ __('Account Recovery') }}
            </div>

            <x-auth-header
                :title="__('Forgot password?')"
                :description="__('Enter your registered email address and we will send you a link to reset your password.')"
            />
        </div>

        <!-- Session Status -->
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-2xs">
                <x-auth-session-status class="text-left" :status="session('status')" />
            </div>
        @endif

        <!-- Recovery Form Card -->
        <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-5 shadow-2xs">
            <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
                @csrf

                <!-- Email Address -->
                <flux:input
                    name="email"
                    :label="__('Email address')"
                    type="email"
                    :value="old('email')"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="officer@bma.ac.ke"
                />

                <flux:button
                    variant="primary"
                    type="submit"
                    class="w-full !rounded-xl !bg-[#073B65] !py-2.5 !text-xs !font-bold !text-white shadow-2xs transition hover:!bg-[#052e50] focus:!ring-2 focus:!ring-[#019ed5]"
                    data-test="email-password-reset-link-button"
                >
                    <span class="inline-flex items-center justify-center gap-2">
                        <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>{{ __('Email password reset link') }}</span>
                    </span>
                </flux:button>
            </form>
        </div>

        <!-- Return to Login -->
        <div class="flex items-center justify-center gap-1.5 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
            <span>{{ __('Remembered your password?') }}</span>
            <a href="{{ route('login') }}" wire:navigate
                class="font-bold text-[#073B65] underline decoration-[#019ed5] decoration-2 underline-offset-4 transition hover:text-[#019ed5]">
                {{ __('Return to log in') }}
            </a>
        </div>
    </div>
</x-layouts::auth>