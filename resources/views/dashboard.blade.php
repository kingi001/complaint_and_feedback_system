<x-layouts::app :title="__('Dashboard — Bandari Maritime Academy')">
        @php
    $loginToast = session()->pull('toast');
    @endphp

    @if ($loginToast)
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-y-2 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" role="status" aria-live="polite"
        class="fixed top-5 right-5 z-[60] flex max-w-sm items-start gap-3 rounded-xl border border-emerald-200 bg-white px-4 py-3 shadow-lg ring-1 ring-[#005f82]/10">
        <span
            class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </span>

        <div class="min-w-0 flex-1 text-xs">
            <p class="font-extrabold text-[#005f82]">{{ $loginToast['title'] ?? 'Success' }}</p>
            <p class="mt-0.5 text-slate-600">{{ $loginToast['message'] ?? 'You are logged in.' }}</p>
        </div>

        <button type="button" @click="show = false"
            class="cursor-pointer rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
            aria-label="Dismiss notification">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    @endif
    <div
        x-data="{
            autoRedirect: true,
            seconds: 4,
            step: 0,
            steps: [
                '{{ __('Verifying staff session & RBAC permissions') }}',
                '{{ __('Syncing complaint & feedback queues') }}',
                '{{ __('Loading administrative telemetry') }}',
            ],
            init() {
                const stepTimer = setInterval(() => {
                    if (this.step < this.steps.length - 1) {
                        this.step++;
                    }
                }, 900);

                const countdown = setInterval(() => {
                    if (!this.autoRedirect) return;
                    if (this.seconds > 1) {
                        this.seconds--;
                    } else {
                        clearInterval(stepTimer);
                        clearInterval(countdown);
                        const link = this.$refs.dashboardLink;
                        if (link) link.click();
                    }
                }, 1000);
            },
            toggleAutoRedirect() {
                this.autoRedirect = !this.autoRedirect;
            }
        }"
        class="relative flex min-h-[calc(100vh-4rem)] w-full flex-1 items-center justify-center overflow-hidden bg-slate-50 p-4 sm:p-6">

        <!-- Subtle Nautical Grid & Ambient Glows -->
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div
                class="absolute inset-0 bg-[radial-gradient(#073B65_0.75px,transparent_0.75px)] opacity-[0.045] [background-size:20px_20px]">
            </div>
            <div class="absolute -left-28 -top-28 h-96 w-96 rounded-full bg-[#019ed5]/15 blur-3xl"></div>
            <div class="absolute -bottom-28 -right-28 h-96 w-96 rounded-full bg-[#073B65]/15 blur-3xl"></div>
        </div>

        <!-- Main Card -->
        <div
            class="relative w-full max-w-xl overflow-hidden rounded-3xl border border-slate-200/90 bg-white/95 shadow-2xl shadow-slate-900/10 backdrop-blur">

            <!-- Top Tricolor Accent Bar -->
            <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <!-- Institutional Header Banner -->
            <div
                class="relative overflow-hidden bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] px-6 py-6 text-white sm:px-8">
                <div class="pointer-events-none absolute inset-0 opacity-15">
                    <div class="absolute -right-14 -top-14 h-44 w-44 rounded-full border-[22px] border-white"></div>
                    <div class="absolute -bottom-16 left-1/3 h-32 w-32 rounded-full border-[12px] border-[#F4C542]/60"></div>
                </div>

                <div class="relative flex items-center gap-4">
                    <div class="relative flex h-16 w-16 shrink-0 items-center justify-center">
                        <!-- Subtle rotating halo behind crest -->
                        <span
                            class="absolute inset-0 rounded-2xl border border-[#F4C542]/60 animate-[spin_10s_linear_infinite]"></span>
                        <div
                            class="relative flex h-14 w-14 items-center justify-center rounded-2xl border border-white/50 bg-gradient-to-br from-white via-white to-sky-50 p-2 shadow-lg shadow-[#04233d]/35 ring-2 ring-white/20">
                            <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                                class="h-full w-full object-contain" />
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#F4C542]">
                            Bandari Maritime Academy
                        </p>
                        <h1 class="mt-0.5 truncate text-lg font-extrabold tracking-tight text-white sm:text-xl">
                            Complaint &amp; Feedback Portal
                        </h1>
                        <p class="mt-0.5 text-xs text-sky-100/90">
                            Staff Administration Workspace
                        </p>
                    </div>
                </div>
            </div>

            <!-- Card Body -->
            <div class="p-6 sm:p-8">
                <!-- Active Session & Role Pill -->
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-sky-200/90 bg-sky-50/90 px-3.5 py-1 text-xs font-bold text-[#075985]">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                        </span>
                        <span>{{ __('Signed in as') }} {{ auth()->user()?->name ?? __('Staff Officer') }}</span>
                        @if (auth()->user()?->roles?->isNotEmpty())
                            <span class="rounded-full bg-[#073B65] px-2 py-0.5 text-[10px] font-bold text-[#F4C542]">
                                {{ \Illuminate\Support\Str::headline(auth()->user()->roles->first()->name) }}
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Spinner + Preparing Heading -->
                <div class="mt-6 flex flex-col items-center text-center" role="status" aria-live="polite">
                    <div class="relative flex h-16 w-16 items-center justify-center">
                        <!-- Outer Navy Ring -->
                        <div class="h-16 w-16 animate-spin rounded-full border-[3px] border-slate-200 border-t-[#073B65]"></div>
                        <!-- Inner Cyan Counter-Spinner -->
                        <div
                            class="absolute h-11 w-11 animate-[spin_1.4s_linear_infinite_reverse] rounded-full border-[3px] border-transparent border-r-[#019ed5] border-t-[#F4C542]">
                        </div>
                        <!-- Center Dot -->
                        <span class="h-2.5 w-2.5 rounded-full bg-[#073B65]"></span>
                    </div>

                    <h2 class="mt-4 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                        {{ __('Preparing Admin Dashboard') }}
                    </h2>
                    <p class="mt-1.5 max-w-md text-xs leading-relaxed text-slate-600 sm:text-sm" x-text="steps[step]">
                        {{ __('Verifying staff session & RBAC permissions') }}
                    </p>
                </div>

                <!-- Indeterminate Progress Bar -->
                <div class="mt-5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div
                        class="h-full w-1/2 rounded-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542] animate-[pulse_1.6s_ease-in-out_infinite]">
                    </div>
                </div>

                <!-- Workspace Preparation Checklist -->
                <div class="mt-5 space-y-2 rounded-2xl border border-slate-200/80 bg-slate-50/80 p-4 text-left">
                    <template x-for="(label, idx) in steps" :key="idx">
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2.5">
                                <!-- Completed -->
                                <template x-if="idx < step">
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    </span>
                                </template>
                                <!-- Active Spinner -->
                                <template x-if="idx === step">
                                    <span class="flex h-5 w-5 items-center justify-center">
                                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-[#019ed5]/30 border-t-[#073B65]"></span>
                                    </span>
                                </template>
                                <!-- Pending -->
                                <template x-if="idx > step">
                                    <span class="flex h-5 w-5 items-center justify-center">
                                        <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                                    </span>
                                </template>

                                <span
                                    :class="idx <= step ? 'font-semibold text-slate-800' : 'text-slate-400'"
                                    x-text="label">
                                </span>
                            </div>

                            <span
                                class="text-[11px] font-medium"
                                :class="idx < step ? 'text-emerald-600' : (idx === step ? 'text-[#019ed5]' : 'text-slate-400')"
                                x-text="idx < step ? '{{ __('Ready') }}' : (idx === step ? '{{ __('Syncing') }}' : '{{ __('Queued') }}')">
                            </span>
                        </div>
                    </template>
                </div>

                <!-- Primary CTA + Auto-Redirect Controls -->
                <div class="mt-6 space-y-3">
                    <a x-ref="dashboardLink" href="{{ route('admin.dashboard') }}" wire:navigate
                        class="group inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#073B65]/25 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/30">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-[#F4C542]"></span>
                        <span>{{ __('Proceed to Main Administrative Dashboard') }}</span>
                        <svg class="h-4 w-4 text-[#F4C542] transition-transform duration-150 group-hover:translate-x-0.5"
                            fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>

                    <div class="flex items-center justify-between px-1 text-xs text-slate-500">
                        <span x-show="autoRedirect">
                            {{ __('Opening automatically in') }} <strong class="text-[#073B65]" x-text="seconds"></strong>s
                        </span>
                        <span x-show="!autoRedirect">
                            {{ __('Auto-redirect paused') }}
                        </span>

                        <button type="button" @click="toggleAutoRedirect()"
                            class="font-semibold text-[#075985] underline-offset-2 hover:text-[#073B65] hover:underline">
                            <span x-show="autoRedirect">{{ __('Stay on this screen') }}</span>
                            <span x-show="!autoRedirect">{{ __('Resume auto-open') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>