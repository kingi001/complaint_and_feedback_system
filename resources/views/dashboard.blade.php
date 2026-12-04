<x-layouts::app :title="__('Dashboard — Bandari Maritime Academy')">
    <div class="relative flex min-h-[calc(100vh-4rem)] w-full flex-1 items-center justify-center overflow-hidden bg-gradient-to-b from-slate-100/80 via-slate-50 to-slate-100/60 p-4 sm:p-6">
        <!-- Subtle Maritime Geometric Background Accents -->
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -left-24 -top-24 h-80 w-80 rounded-full bg-[#019ed5]/10 blur-3xl"></div>
            <div class="absolute -bottom-24 -right-24 h-80 w-80 rounded-full bg-[#073B65]/10 blur-3xl"></div>
        </div>

        <div class="relative w-full max-w-lg overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl shadow-slate-200/60">
            <!-- Top Tricolor Accent Bar -->
            <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <!-- Institutional Header Banner -->
            <div class="relative overflow-hidden bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] px-6 py-6 text-white sm:px-8">
                <div class="pointer-events-none absolute inset-0 opacity-10">
                    <div class="absolute -right-12 -top-12 h-40 w-40 rounded-full border-[20px] border-white"></div>
                </div>

                <div class="relative flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-2 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15">
                        <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                            class="h-full w-full object-contain" />
                    </div>

                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#F4C542]">
                            Bandari Maritime Academy
                        </p>
                        <h1 class="mt-0.5 truncate text-base font-extrabold tracking-tight text-white sm:text-lg">
                            Complaint &amp; Feedback Portal
                        </h1>
                        <p class="mt-0.5 text-xs text-sky-100/90">
                            Staff Administration Workspace
                        </p>
                    </div>
                </div>
            </div>

            <!-- Card Body -->
            <div class="p-6 text-center sm:p-8">
                <!-- Active Session & Role Pill -->
                <div class="inline-flex items-center gap-2 rounded-full border border-sky-200/80 bg-sky-50/90 px-3 py-1 text-[11px] font-bold text-[#075985]">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span>{{ __('Signed in as') }} {{ auth()->user()?->name ?? __('Staff Officer') }}</span>
                    @if (auth()->user()?->roles?->isNotEmpty())
                        <span class="rounded-full bg-[#073B65] px-2 py-0.5 text-[10px] font-bold text-[#F4C542]">
                            {{ \Illuminate\Support\Str::headline(auth()->user()->roles->first()->name) }}
                        </span>
                    @endif
                </div>

                <h2 class="mt-4 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                    {{ __('Welcome Back') }}
                </h2>

                <p class="mx-auto mt-2 max-w-md text-xs leading-relaxed text-slate-600 sm:text-sm">
                    {{ __('Your workspace is ready. Continue to the administrative console to review, track, and resolve institutional Complaints and Feedback.') }}
                </p>

                <!-- Primary CTA -->
                <div class="mt-6">
                    <a href="{{ route('admin.dashboard') }}" wire:navigate
                        class="group inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-3 text-sm font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/25">
                        <span>{{ __('Proceed to Main Administrative Dashboard') }}</span>
                        <svg class="h-4 w-4 text-[#F4C542] transition-transform duration-150 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>

                <!-- Permission-Aware Quick Links -->
                {{-- <div class="mt-5 flex flex-wrap items-center justify-center gap-2 border-t border-slate-100 pt-4 text-xs">
                    @can('complaints.manage')
                        <a href="{{ route('admin.complaints') }}" wire:navigate
                            class="rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-1.5 font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                            {{ __('All Complaints') }}
                        </a>
                    @endcan

                    @can('reports.view')
                        <a href="{{ route('admin.reports') }}" wire:navigate
                            class="rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-1.5 font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                            {{ __('Reports') }}
                        </a>
                    @endcan

                    @can('users.manage')
                        <a href="{{ route('admin.users') }}" wire:navigate
                            class="rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-1.5 font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                            {{ __('Staff Accounts') }}
                        </a>
                    @endcan
                </div> --}}
            </div>
        </div>
    </div>
</x-layouts::app>