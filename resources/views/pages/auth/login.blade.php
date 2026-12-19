<x-layouts::auth :title="__('Staff Sign In — Bandari Maritime Academy')">
    <div x-data="{ submitting: false }" class="flex flex-col gap-6">

        <!-- Institutional Header & Brand Accent -->
        <div class="relative overflow-hidden rounded-2xl border border-[#073B65]/20 bg-gradient-to-br from-[#073B65] via-[#075985] to-[#019ed5] p-6 text-white shadow-lg shadow-[#073B65]/15">
            <!-- Top Tricolor Accent -->
            <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#073B65] via-[#38bdf8] to-[#F4C542]"></div>

            <!-- Decorative Nautical Rings -->
            <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full border-[14px] border-white/10"></div>
            <div class="pointer-events-none absolute -bottom-12 left-1/3 h-24 w-24 rounded-full border-[10px] border-[#F4C542]/20"></div>

            <div class="relative flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/40 bg-white p-2 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>

                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#F4C542] ring-1 ring-white/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#F4C542]"></span>
                        {{ __('Staff Console') }}
                    </span>
                    <h1 class="mt-1 truncate text-lg font-extrabold tracking-tight text-white">
                        {{ __('Bandari Maritime Academy') }}
                    </h1>
                    <p class="text-xs text-sky-100/90">
                        {{ __('Complaints & Feedback Administration Portal') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="rounded-xl border border-sky-200/80 bg-sky-50/80 px-4 py-2.5 text-center text-xs font-semibold text-[#075985]" :status="session('status')" />

        <!-- Login Form -->
        <form method="POST" action="{{ route('login.store') }}" @submit="submitting = true" class="flex flex-col gap-5">
            @csrf

            <!-- Email Address -->
            <div>
                <flux:input
                    name="email"
                    :label="__('Institutional Email Address')"
                    :value="old('email')"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="officer@bma.ac.ke"
                />
                <p class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#019ed5]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                    <span>{{ __('Restricted to official @bma.ac.ke accounts.') }}</span>
                </p>
            </div>

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Enter your password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link
                        class="absolute top-0 end-0 text-xs font-semibold text-[#019ed5] transition hover:text-[#073B65]"
                        :href="route('password.request')"
                        wire:navigate
                    >
                        {{ __('Forgot password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <div class="flex items-center justify-between">
                <flux:checkbox name="remember" :label="__('Keep me signed in')" :checked="old('remember')" />
                <span class="text-[11px] font-medium text-slate-400">
                    {{ __('Fortify Session') }}
                </span>
            </div>

            <!-- Primary BMA Navy Submit Button -->
            <div class="pt-1">
                <flux:button
                    variant="primary"
                    type="submit"
                    x-bind:disabled="submitting"
                    class="w-full !rounded-xl !bg-gradient-to-r !from-[#073B65] !to-[#0a4d82] !py-3 !text-sm !font-bold !text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:!from-[#052e50] hover:!to-[#073B65] focus:!ring-4 focus:!ring-[#019ed5]/25 disabled:cursor-not-allowed disabled:opacity-75"
                    data-test="login-button"
                >
                    <span x-show="!submitting" class="inline-flex items-center justify-center gap-2">
                        <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>{{ __('Sign In to Console') }}</span>
                    </span>

                    <span x-cloak x-show="submitting" class="inline-flex items-center justify-center gap-2">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-[#F4C542]"></span>
                        <span>{{ __('Signing in...') }}</span>
                    </span>
                </flux:button>
            </div>
        </form>

        <!-- Footer Navigation Back to Public Portal -->
        <div class="flex items-center justify-between border-t border-slate-200/80 pt-4 text-xs text-slate-500">
            <a href="{{ route('home') }}" wire:navigate
                class="inline-flex items-center gap-1.5 font-bold text-[#073B65] transition hover:text-[#019ed5]">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>{{ __('Back to Public Portal') }}</span>
            </a>

            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200/70">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                {{ __('2FA Protected') }}
            </span>
        </div>

    </div>
</x-layouts::auth>