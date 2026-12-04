<x-layouts::auth :title="__('Two-Factor Verification — Bandari Maritime Academy')">
    <div class="flex flex-col gap-6">
        <div
            class="relative h-auto w-full"
            x-cloak
            x-data="{
                showRecoveryInput: @js($errors->has('recovery_code')),
                code: '',
                recovery_code: '',
                focusOtp() {
                    this.$nextTick(() => this.$refs.otp?.querySelector('input')?.focus());
                },
                init() {
                    if (! this.showRecoveryInput) {
                        this.focusOtp();
                    }
                },
                toggleInput() {
                    this.showRecoveryInput = !this.showRecoveryInput;

                    this.code = '';
                    this.recovery_code = '';

                    $nextTick(() => {
                        this.showRecoveryInput
                            ? this.$refs.recovery_code?.focus()
                            : this.focusOtp();
                    });
                },
            }"
        >
            <!-- Institutional Header & Security Banner -->
            <div class="relative mb-6 overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-br from-[#073B65] via-[#063256] to-[#04233d] p-6 text-white shadow-sm">
                <!-- Sky Blue to Gold Top Accent Strip -->
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#019ed5] via-[#38bdf8] to-[#F4C542]"></div>

                <div class="flex items-center gap-3.5">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-xs">
                        <img src="{{ asset('images/bma_logo.png') }}"
                            alt="Bandari Maritime Academy Logo"
                            class="h-full w-full object-contain" />
                    </div>

                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#F4C542]">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            Security Verification
                        </span>

                        <h1 x-show="!showRecoveryInput" class="mt-1 text-lg font-extrabold tracking-tight text-white">
                            {{ __('Authenticator Code') }}
                        </h1>
                        <h1 x-show="showRecoveryInput" class="mt-1 text-lg font-extrabold tracking-tight text-white">
                            {{ __('Emergency Recovery Code') }}
                        </h1>

                        <p x-show="!showRecoveryInput" class="mt-0.5 text-xs leading-relaxed text-sky-200/90">
                            {{ __('Enter the 6-digit code from your authenticator app.') }}
                        </p>
                        <p x-show="showRecoveryInput" class="mt-0.5 text-xs leading-relaxed text-sky-200/90">
                            {{ __('Confirm access using one of your saved recovery codes.') }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Verification Form -->
            <form method="POST" action="{{ route('two-factor.login.store') }}">
                @csrf

                <div class="space-y-5 text-center">
                    <!-- 6-Digit OTP Input -->
                    <div x-show="!showRecoveryInput" class="rounded-2xl border border-slate-200/90 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            {{ __('One-Time Security Code') }}
                        </p>

                        <div class="my-4 flex items-center justify-center" x-ref="otp">
                            <flux:otp
                                x-model="code"
                                length="6"
                                name="code"
                                label="OTP Code"
                                label:sr-only
                                class="mx-auto"
                            />
                        </div>

                        @error('code')
                            <p class="mt-1 text-xs font-semibold text-rose-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Emergency Recovery Code Input -->
                    <div x-show="showRecoveryInput" class="rounded-2xl border border-slate-200/90 bg-slate-50/70 p-4 text-left">
                        <flux:input
                            type="text"
                            name="recovery_code"
                            :label="__('Emergency Recovery Code')"
                            placeholder="xxxxx-xxxxx"
                            x-ref="recovery_code"
                            x-bind:required="showRecoveryInput"
                            autocomplete="one-time-code"
                            x-model="recovery_code"
                        />

                        @error('recovery_code')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Primary BMA Navy Submit Button -->
                    <flux:button
                        variant="primary"
                        type="submit"
                        class="w-full !rounded-xl !bg-[#073B65] !py-2.5 !text-sm !font-bold !text-white shadow-sm transition hover:!bg-[#052e50] focus:!ring-2 focus:!ring-[#019ed5]"
                    >
                        <span class="inline-flex items-center justify-center gap-2">
                            <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>{{ __('Verify & Continue') }}</span>
                        </span>
                    </flux:button>
                </div>

                <!-- Toggle Between Authenticator Code & Recovery Code -->
                <div class="mt-5 text-center text-xs leading-5 text-slate-500">
                    <span>{{ __('Having trouble with your device?') }}</span>
                    <button
                        type="button"
                        @click="toggleInput()"
                        class="ml-1 cursor-pointer font-bold text-[#019ed5] underline decoration-[#019ed5]/50 underline-offset-2 transition hover:text-[#073B65]"
                    >
                        <span x-show="!showRecoveryInput">{{ __('Use a recovery code') }}</span>
                        <span x-show="showRecoveryInput">{{ __('Use an authentication code') }}</span>
                    </button>
                </div>
            </form>

            <!-- Footer Link Back to Login -->
            <div class="mt-6 flex items-center justify-between border-t border-slate-200/80 pt-4 text-xs text-slate-500">
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-1.5 font-bold text-[#073B65] transition hover:text-[#019ed5]">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>{{ __('Back to Sign In') }}</span>
                </a>

                <span class="text-[11px] font-medium text-slate-400">
                    Bandari Maritime Academy
                </span>
            </div>
        </div>
    </div>
</x-layouts::auth>