<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body
    class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased selection:bg-[#019ed5]/20 selection:text-[#073B65]">
    <div class="relative grid min-h-dvh grid-cols-1 lg:grid-cols-2">
        <!-- Left Brand Panel (Desktop) -->
        <div
            class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#04233d] via-[#073B65] to-[#075985] p-10 text-white lg:flex xl:p-12">
            <!-- Top BMA Gold / Sky Accent Strip -->
            <div class="absolute inset-x-0 top-0 z-20 h-1 bg-gradient-to-r from-[#019ed5] via-[#38bdf8] to-[#F4C542]">
            </div>

            <!-- Subtle Decorative Rings & Radial Glow -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -left-24 -top-24 h-80 w-80 rounded-full bg-[#019ed5]/15 blur-3xl"></div>
                <div class="absolute -bottom-28 -right-20 h-96 w-96 rounded-full border-[28px] border-white/[0.05]">
                </div>
                <div class="absolute right-12 top-24 h-48 w-48 rounded-full border border-[#F4C542]/15"></div>
            </div>

            <!-- Brand Header -->
            <div class="relative z-20 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="group inline-flex items-center gap-3.5" wire:navigate>
                    <span
                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/30 bg-white/95 p-2 shadow-lg shadow-[#04233d]/40 ring-2 ring-[#F4C542]/30 transition duration-300 group-hover:scale-105 group-hover:ring-[#F4C542]/60">
                        <x-app-logo-icon class="h-full w-full object-contain text-[#073B65]" />
                    </span>

                    <div>
                        <span class="block text-base font-extrabold tracking-wide text-white xl:text-lg">
                            BANDARI MARITIME ACADEMY
                        </span>
                        <span
                            class="mt-0.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-sky-200/90">
                            <span class="h-0.5 w-5 rounded-full bg-[#F4C542]"></span>
                            {{ config('app.name', 'Complaint & Feedback Portal') }}
                        </span>
                    </div>
                </a>
            </div>

            <!-- Center Institutional Value Proposition -->
            <div class="relative z-20 my-auto max-w-md space-y-4 py-8">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#F4C542] backdrop-blur-xs">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#F4C542]"></span>
                    Institutional Service &amp; Governance
                </span>

                <h2 class="text-2xl font-extrabold leading-snug tracking-tight text-white xl:text-3xl">
                    Accountable service, transparent resolution.
                </h2>

                <p class="text-sm leading-relaxed text-sky-100/85">
                    Securely manage service feedback, track case progress, and uphold institutional standards across
                    Bandari Maritime Academy.
                </p>
            </div>

            <!-- Quote Footer -->
            {{-- @php
            [$message, $author] = str(Illuminate\Foundation\Inspiring::quotes()->random())->explode('-');
            @endphp --}}

            <div class="relative z-20 mt-auto rounded-2xl border border-white/15 bg-white/[0.07] p-5 backdrop-blur-md">
                <blockquote class="space-y-2.5">
                    <p class="text-sm font-medium leading-relaxed text-white/95">
                        {{-- &ldquo;{{ trim($message) }}&rdquo; --}}
                        A world class Centre for Maritime Education Training
                    </p>
                    <footer class="flex items-center gap-2 text-xs font-bold tracking-wide text-[#F4C542]">
                        <span class="h-px w-4 bg-[#F4C542]/70"></span>
                        {{-- <span>{{ trim($author) }}</span> --}}
                    </footer>
                </blockquote>
            </div>
        </div>

        <!-- Right Form Column -->
        <div class="flex flex-col justify-center bg-white px-6 py-10 sm:px-10 lg:p-12">
            <div class="mx-auto flex w-full max-w-[380px] flex-col justify-center space-y-6">
                <!-- Mobile Brand Header -->
                <a href="{{ route('home') }}" class="group flex flex-col items-center gap-2.5 text-center lg:hidden"
                    wire:navigate>
                    <span
                        class="flex h-14 w-14 items-center justify-center rounded-2xl border border-slate-200 bg-white p-2 shadow-2xs ring-1 ring-slate-900/5 transition group-hover:border-[#019ed5]">
                        <x-app-logo-icon class="h-full w-full object-contain text-[#073B65]" />
                    </span>

                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#073B65]">
                            Bandari Maritime Academy
                        </p>
                        <p class="text-[11px] font-medium text-slate-500">
                            {{ config('app.name', 'Complaint & Feedback Portal') }}
                        </p>
                    </div>
                </a>

                {{ $slot }}
            </div>
        </div>
    </div>

    @persist('toast')
    <flux:toast.group>
        <flux:toast />
    </flux:toast.group>
    @endpersist

    @fluxScripts
</body>

</html>