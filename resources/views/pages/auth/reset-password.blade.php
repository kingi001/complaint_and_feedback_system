<x-layouts::auth :title="__('Reset Password — Bandari Maritime Academy')">
    <div class="flex flex-col gap-6">
        <!-- Institutional Badge & Header -->
        <div class="space-y-2 text-center sm:text-left">
            <div class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#075985] ring-1 ring-sky-200/80">
                <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                {{ __('Credential Reset') }}
            </div>

            <x-auth-header
                :title="__('Reset password')"
                :description="__('Choose a strong new password to secure your institutional account.')"
            />
        </div>

        <!-- Session Status -->
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-2xs">
                <x-auth-session-status class="text-left" :status="session('status')" />
            </div>
        @endif

        <!-- Reset Form Card -->
        <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-5 shadow-2xs">
            <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
                @csrf

                <!-- Token -->
                <input type="hidden" name="token" value="{{ request()->route('token') }}">

                <!-- Email Address -->
                <flux:input
                    name="email"
                    :value="old('email', request('email'))"
                    :label="__('Email address')"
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
                        class="w-full !rounded-xl !bg-[#073B65] !py-2.5 !text-xs !font-bold !text-white shadow-2xs transition hover:!bg-[#052e50] focus:!ring-2 focus:!ring-[#019ed5]"
                        data-test="reset-password-button"
                    >
                        <span class="inline-flex items-center justify-center gap-2">
                            <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                            <span>{{ __('Reset password') }}</span>
                        </span>
                    </flux:button>
                </div>
            </form>
        </div>

        <!-- Return to Login -->
        <div class="flex items-center justify-center gap-1.5 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
            <span>{{ __('Changed your mind?') }}</span>
            <a href="{{ route('login') }}" wire:navigate
                class="font-bold text-[#073B65] underline decoration-[#019ed5] decoration-2 underline-offset-4 transition hover:text-[#019ed5]">
                {{ __('Back to log in') }}
            </a>
        </div>
    </div>
</x-layouts::auth>