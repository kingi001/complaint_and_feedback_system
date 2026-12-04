<x-layouts::auth :title="__('Staff Sign In — Bandari Maritime Academy')">
    <div class="flex flex-col gap-6">

        <!-- Institutional Header & Brand Accent -->
        <div class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-br from-[#073B65] via-[#063256] to-[#04233d] p-6 text-white shadow-sm">
            <!-- Gold & Sky Blue Top Bar -->
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#019ed5] via-[#38bdf8] to-[#F4C542]"></div>

            <div class="flex items-center gap-3.5">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#F4C542]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#F4C542]"></span>
                        Staff Console
                    </span>
                    <h1 class="mt-1 text-lg font-extrabold tracking-tight text-white">
                        {{ __('Bandari Maritime Academy') }}
                    </h1>
                    <p class="text-xs text-sky-200/90">
                        {{ __('Complaints & Feedback Administration Portal') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <!-- Login Form -->
        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <!-- Email Address -->
            <div>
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
    <p class="mt-1.5 text-[11px] text-slate-500">
        {{ __('Restricted to official @bma.ac.ke accounts.') }}
    </p>
</div>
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
                        class="absolute top-0 end-0 text-xs font-semibold text-[#019ed5] hover:text-[#073B65]"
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
            </div>

            <!-- Primary BMA Navy Submit Button -->
            <div class="pt-1">
                <flux:button
                    variant="primary"
                    type="submit"
                    class="w-full !rounded-xl !bg-[#073B65] !py-2.5 !text-sm !font-bold !text-white shadow-sm transition hover:!bg-[#052e50] focus:!ring-2 focus:!ring-[#019ed5]"
                    data-test="login-button"
                >
                    <span class="inline-flex items-center justify-center gap-2">
                        <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>{{ __('Sign In to Console') }}</span>
                    </span>
                </flux:button>
            </div>
        </form>

        <!-- Footer Navigation Back to Public Portal -->
        <div class="flex items-center justify-between border-t border-slate-200/80 pt-4 text-xs text-slate-500">
            <a href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 font-bold text-[#073B65] transition hover:text-[#019ed5]">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>{{ __('Back to Public Portal') }}</span>
            </a>

            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-400">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                2FA Protected
            </span>
        </div>

    </div>
</x-layouts::auth>