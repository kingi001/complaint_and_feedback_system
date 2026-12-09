<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMA Feedback Portal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-900">
    <!-- Top branding header -->
    <!-- FULL-WIDTH HEADER -->
    <header
        class="sticky top-0 z-50 relative w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-6xl items-center justify-between px-4 py-1 sm:px-8 lg:px-10">

            <!-- Logo and branding -->
            <div class="flex min-w-0 items-center gap-4">

                <!-- Logo container -->
                <!-- Logo container -->
                <!-- Logo container -->
                <div
                    class="group relative flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15 transition-all duration-300 hover:scale-105 hover:ring-white/25 sm:h-16 sm:w-16">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105" />
                </div>

                <!-- Academy information -->
                <div class="min-w-0">
                    <h1 class="text-sm font-extrabold leading-tight tracking-wide text-white sm:text-xl md:text-2xl">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-8 rounded-full bg-[#F4C542]"></div>

                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/80 sm:text-xs">
                            Complaint and Feedback Management Portal
                        </p>
                    </div>

                    <p class="mt-1 hidden text-xs text-sky-100 sm:block">
                        Listening to you. Improving our services.
                    </p>
                </div>
            </div>

            <!-- Right side message -->
            <!-- Right side: Promise & Admin Login -->
            <div class="hidden md:flex items-center gap-3">

                <!-- Your voice matters card -->
                <div
                    class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 backdrop-blur-sm transition hover:bg-white/15">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#019ed5]/25 ring-1 ring-white/20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-white" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 10h8M8 14h5m-9 5l3.5-3H17a3 3 0 003-3V6a3 3 0 00-3-3H7a3 3 0 00-3 3v10a3 3 0 001 3z" />
                        </svg>
                    </div>

                    <div>
                        <p class="text-xs font-bold leading-tight text-white">
                            Your voice matters
                        </p>
                        <p class="mt-0.5 text-[11px] leading-tight text-sky-100">
                            We listen. We act.
                        </p>
                    </div>
                </div>

                <!-- Admin Login CTA -->
                <a href="{{ auth()->check() ? route('admin.dashboard') : (Route::has('login') ? route('login') : '#') }}"
                    class="group inline-flex items-center gap-2 rounded-lg border border-[#F4C542]/60 bg-[#04233d]/70 px-3.5 py-2 text-xs font-bold text-white transition hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="h-3.5 w-3.5 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>{{ auth()->check() ? 'Admin Panel' : 'Staff Login' }}</span>
                </a>
            </div>
        </div>
    </header>

    <!-- FULL-WIDTH MAIN WRAPPER -->
    <main class="relative w-full">

        <!-- FULL-WIDTH HERO SECTION (Flush with header: no margin-top, no rounded corners) -->
        <section
            class="relative w-full overflow-hidden border-b border-sky-100 bg-gradient-to-b from-white via-sky-50/40 to-white px-4 py-6 text-[#073B65] shadow-xs sm:px-6 sm:py-8">

            <!-- Subtle Decorative Background Glows -->
            <div class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-[#019ed5]/10 blur-2xl">
            </div>
            <div
                class="pointer-events-none absolute -bottom-12 -left-12 h-40 w-40 rounded-full bg-[#073B65]/5 blur-2xl">
            </div>

            <div class="relative mx-auto flex max-w-3xl flex-col items-center text-center">

                <!-- Brand Logo Container (Clean white surface so logo stands out clearly) -->
                <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                    class="mb-3 h-24 w-24 object-contain drop-shadow-sm transition-transform duration-300 hover:scale-105 sm:h-28 sm:w-28" />

                <!-- Main Title -->
                <h2 class="text-xl font-extrabold leading-snug tracking-tight text-[#073B65] sm:text-2xl md:text-3xl">
                    Complaint &amp; Feedback <br class="hidden sm:inline" />
                    <span class="text-[#019ed5]">Management System</span>
                </h2>

                <!-- Organization Subtitle -->
                <p class="mt-1.5 text-xs font-semibold text-[#075985] sm:text-sm">
                    Bandari Maritime Academy — Customer Experience Portal
                </p>

                <!-- Actionable Description -->
                <p class="mt-1 max-w-lg text-xs leading-relaxed text-slate-600 sm:text-sm">
                    Submit, track, and manage complaints, compliments, and service feedback. Your voice helps us serve
                    better.
                </p>

                <!-- Pill-Shaped Trust Badges -->
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">

                    <!-- Badge 1: Secure -->
                    <div
                        class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-white px-3 py-1 text-[11px] font-medium text-[#073B65] shadow-2xs transition hover:border-[#019ed5]/50 hover:bg-sky-50/60 sm:text-xs">
                        <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>Secure</span>
                    </div>

                    <!-- Badge 2: Fast Response -->
                    <div
                        class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-white px-3 py-1 text-[11px] font-medium text-[#073B65] shadow-2xs transition hover:border-[#019ed5]/50 hover:bg-sky-50/60 sm:text-xs">
                        <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>Fast Response</span>
                    </div>

                    <!-- Badge 3: Anonymous & Transparent -->
                    <div
                        class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-white px-3 py-1 text-[11px] font-medium text-[#073B65] shadow-2xs transition hover:border-[#019ed5]/50 hover:bg-sky-50/60 sm:text-xs">
                        <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                            <path fill-rule="evenodd"
                                d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>Anonymous &amp; Transparent</span>
                    </div>

                    <!-- Badge 4: Mobile Friendly -->
                    <div
                        class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-white px-3 py-1 text-[11px] font-medium text-[#073B65] shadow-2xs transition hover:border-[#019ed5]/50 hover:bg-sky-50/60 sm:text-xs">
                        <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M7 2a2 2 0 00-2 2v12a2 2 0 002 2h6a2 2 0 002-2V4a2 2 0 00-2-2H7zm3 14a1 1 0 100-2 1 1 0 000 2z"
                                clip-rule="evenodd" />
                        </svg>
                        <span>Mobile Friendly</span>
                    </div>

                </div>

            </div>
        </section>

        <!-- CENTERED CONTENT CONTAINER FOR CARDS & PRIVACY SECTION -->
        <!-- Change py-12 sm:py-16 to pt-6 pb-12 sm:pt-8 sm:pb-16 -->
        <div class="mx-auto max-w-6xl px-4 pt-6 pb-12 sm:px-8 sm:pt-8 sm:pb-16 lg:px-10">
            <!-- SERVICES SECTION -->
            <section>

                <!-- Section heading -->
                <div class="mb-6 flex flex-col items-center text-center">

                    <!-- Eyebrow Pill -->
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1 text-xs font-bold uppercase tracking-[0.15em] text-[#019ed5] ring-1 ring-sky-100">
                        Online Services
                    </span>

                    <!-- Main Heading -->
                    <h2 class="mt-2.5 text-2xl font-extrabold tracking-tight text-[#073B65] sm:text-3xl">
                        How Can We Help You?
                    </h2>

                    <!-- Subtitle -->
                    <p class="mt-1.5 max-w-md text-sm text-slate-500 sm:text-base">
                        No Account Needed, Select a service below to get started.
                    </p>

                    <!-- Live Status Pill -->
                    <div
                        class="mt-3 inline-flex items-center gap-2 rounded-full border border-slate-200/80 bg-slate-50/80 px-3 py-1 text-xs font-medium text-slate-500">
                        <span class="relative flex h-2 w-2">
                            <span
                                class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                        </span>
                        Service portal available
                    </div>

                </div>

                <!-- SERVICE CARDS -->
                {{-- <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

                    <!-- COMPLAINT CARD -->
                    <article
                        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-xl">

                        <div class="h-1.5 bg-[#073B65]"></div>

                        <div class="flex flex-1 flex-col p-7 sm:p-8">

                            <div class="flex items-center justify-between">

                                <div
                                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-[#075985] ring-1 ring-sky-100 transition group-hover:bg-[#073B65] group-hover:text-white">

                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M7 3h8l4 4v13a1 1 0 01-1 1H6a1 1 0 01-1-1V4a1 1 0 011-1z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M14 3v5h5M8 12h8M8 16h8" />
                                    </svg>

                                </div>

                                <span class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-500">
                                    Report an issue
                                </span>

                            </div>

                            <h3 class="mt-6 text-xl font-bold text-[#073B65]">
                                Submit a Complaint
                            </h3>

                            <p class="mt-3 flex-grow text-sm leading-7 text-slate-600">
                                Report a concern involving our services, facilities,
                                staff or student experience. Your complaint will be
                                recorded for review and appropriate action.
                            </p>

                            <a href="/complaints/create"
                                class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#073B65] px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#052e50] focus:outline-none focus:ring-4 focus:ring-sky-100">

                                Submit a Complaint

                                <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 12h14m-6-6l6 6-6 6" />
                                </svg>

                            </a>

                        </div>
                    </article>

                    <!-- FEEDBACK CARD -->
                    <article
                        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-xl">

                        <div class="h-1.5 bg-[#019ed5]"></div>

                        <div class="flex flex-1 flex-col p-7 sm:p-8">

                            <div class="flex items-center justify-between">

                                <div
                                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-[#019ed5] ring-1 ring-sky-100 transition group-hover:bg-[#019ed5] group-hover:text-white">

                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M12 3l2.8 5.7 6.3.9-4.6 4.5 1.1 6.4L12 17.5l-5.7 3 1.1-6.4-4.6-4.5 6.3-.9L12 3z" />
                                    </svg>

                                </div>

                                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-[#075985]">
                                    Share your experience
                                </span>

                            </div>

                            <h3 class="mt-6 text-xl font-bold text-[#073B65]">
                                Give Feedback
                            </h3>

                            <p class="mt-3 flex-grow text-sm leading-7 text-slate-600">
                                Share an idea, suggestion, compliment or rate
                                a service. Your feedback helps us identify
                                opportunities to improve the Academy.
                            </p>

                            <a href="/feedback/create"
                                class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-[#019ed5] bg-white px-5 py-3.5 text-sm font-bold text-[#075985] transition hover:bg-[#019ed5] hover:text-white focus:outline-none focus:ring-4 focus:ring-sky-100">

                                Give Feedback

                                <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 12h14m-6-6l6 6-6 6" />
                                </svg>

                            </a>

                        </div>
                    </article>

                    <!-- TRACK COMPLAINT CARD -->
                    <article
                        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-amber-200 hover:shadow-xl">

                        <div class="h-1.5 bg-amber-500"></div>

                        <div class="flex flex-1 flex-col p-7 sm:p-8">

                            <div class="flex items-center justify-between">

                                <div
                                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100 transition group-hover:bg-amber-500 group-hover:text-white">

                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="1.8" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M15.5 15.5L21 21M10.5 7v3.5" />
                                    </svg>

                                </div>

                                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                                    Check progress
                                </span>

                            </div>

                            <h3 class="mt-6 text-xl font-bold text-[#073B65]">
                                Track Your Complaint
                            </h3>

                            <p class="mt-3 flex-grow text-sm leading-7 text-slate-600">
                                View the progress of your submitted complaint
                                and check available updates using your unique
                                complaint reference number.
                            </p>

                            <a href="/complaints/track"
                                class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-amber-500 px-5 py-3.5 text-sm font-bold text-slate-900 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100">

                                Track Complaint

                                <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 12h14m-6-6l6 6-6 6" />
                                </svg>

                            </a>

                        </div>
                    </article>

                </div> --}}
                <!-- SERVICE CARDS -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

                    <!-- COMPLAINT CARD -->
                    <article
                        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:border-[#073B65]/30 hover:shadow-xl hover:shadow-[#073B65]/10">

                        <!-- Subtle Decorative Corner Glow -->
                        <div
                            class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-[#073B65]/[0.03] transition-transform duration-500 group-hover:scale-150">
                        </div>

                        <!-- Top Accent Bar -->
                        <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] to-[#075985]"></div>

                        <div class="relative flex flex-1 flex-col p-6 sm:p-7">

                            <!-- Icon & Eyebrow Pill -->
                            <div class="flex items-center justify-between gap-2">
                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-[#073B65] shadow-sm ring-1 ring-sky-100 transition-all duration-300 group-hover:scale-105 group-hover:bg-[#073B65] group-hover:text-white group-hover:ring-[#073B65]">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>

                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-slate-50 px-3 py-1 text-[11px] font-semibold text-slate-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#073B65]"></span>
                                    Report an issue
                                </span>
                            </div>

                            <!-- Title & Description -->
                            <h3 class="mt-5 text-lg font-extrabold tracking-tight text-[#073B65] sm:text-xl">
                                Submit a Complaint
                            </h3>

                            <p class="mt-2.5 flex-grow text-sm leading-relaxed text-slate-600">
                                Report a concern involving our services, facilities, staff, or student experience. Your
                                complaint is logged for formal review and action.
                            </p>

                            <!-- Feature Checklist -->
                            <ul
                                class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-xs font-medium text-slate-500">
                                <li class="flex items-center gap-2">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#073B65]" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Generates instant tracking reference</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#073B65]" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Anonymous submission supported</span>
                                </li>
                            </ul>

                            <!-- CTA Button -->
                            <a href="/complaints/create"
                                class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#073B65] px-5 py-3 text-sm font-bold text-white shadow-sm transition-all duration-200 hover:bg-[#052e50] hover:shadow focus:outline-none focus:ring-4 focus:ring-sky-100">
                                <span>Submit a Complaint</span>
                                <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>

                        </div>
                    </article>

                    <!-- FEEDBACK CARD -->
                    <article
                        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:border-[#019ed5]/40 hover:shadow-xl hover:shadow-[#019ed5]/10">

                        <!-- Subtle Decorative Corner Glow -->
                        <div
                            class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-[#019ed5]/[0.05] transition-transform duration-500 group-hover:scale-150">
                        </div>

                        <!-- Top Accent Bar -->
                        <div class="h-1.5 w-full bg-gradient-to-r from-[#019ed5] to-[#38bdf8]"></div>

                        <div class="relative flex flex-1 flex-col p-6 sm:p-7">

                            <!-- Icon & Eyebrow Pill -->
                            <div class="flex items-center justify-between gap-2">
                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-[#019ed5] shadow-sm ring-1 ring-sky-100 transition-all duration-300 group-hover:scale-105 group-hover:bg-[#019ed5] group-hover:text-white group-hover:ring-[#019ed5]">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                    </svg>
                                </div>

                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-sky-100 bg-sky-50/80 px-3 py-1 text-[11px] font-semibold text-[#075985]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                                    Share your experience
                                </span>
                            </div>

                            <!-- Title & Description -->
                            <h3 class="mt-5 text-lg font-extrabold tracking-tight text-[#073B65] sm:text-xl">
                                Give Feedback
                            </h3>

                            <p class="mt-2.5 flex-grow text-sm leading-relaxed text-slate-600">
                                Share an idea, suggestion, compliment, or rate a service. Your input helps us
                                continuously improve Academy operations.
                            </p>

                            <!-- Feature Checklist -->
                            <ul
                                class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-xs font-medium text-slate-500">
                                <li class="flex items-center gap-2">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#019ed5]" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Compliments, suggestions & ratings</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#019ed5]" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Quick 1-minute submission</span>
                                </li>
                            </ul>

                            <!-- CTA Button -->
                            <a href="/feedback/create"
                                class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl border-2 border-[#019ed5] bg-white px-5 py-2.5 text-sm font-bold text-[#075985] transition-all duration-200 hover:bg-[#019ed5] hover:text-white hover:shadow focus:outline-none focus:ring-4 focus:ring-sky-100">
                                <span>Give Feedback</span>
                                <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>

                        </div>
                    </article>

                    <!-- TRACK COMPLAINT CARD -->
                    <article
                        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:border-amber-300/70 hover:shadow-xl hover:shadow-amber-500/10">

                        <!-- Subtle Decorative Corner Glow -->
                        <div
                            class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-amber-400/[0.06] transition-transform duration-500 group-hover:scale-150">
                        </div>

                        <!-- Top Accent Bar -->
                        <div class="h-1.5 w-full bg-gradient-to-r from-[#F4C542] to-amber-500"></div>

                        <div class="relative flex flex-1 flex-col p-6 sm:p-7">

                            <!-- Icon & Eyebrow Pill -->
                            <div class="flex items-center justify-between gap-2">
                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600 shadow-sm ring-1 ring-amber-200/70 transition-all duration-300 group-hover:scale-105 group-hover:bg-amber-500 group-hover:text-white group-hover:ring-amber-500">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>

                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-amber-200/70 bg-amber-50/80 px-3 py-1 text-[11px] font-semibold text-amber-800">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Check progress
                                </span>
                            </div>

                            <!-- Title & Description -->
                            <h3 class="mt-5 text-lg font-extrabold tracking-tight text-[#073B65] sm:text-xl">
                                Track Your Complaint
                            </h3>

                            <p class="mt-2.5 flex-grow text-sm leading-relaxed text-slate-600">
                                View the live status of your submitted complaint and review official responses using
                                your unique reference code.
                            </p>

                            <!-- Feature Checklist -->
                            <ul
                                class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-xs font-medium text-slate-500">
                                <li class="flex items-center gap-2">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-amber-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Real-time resolution status updates</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-amber-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Requires your reference number</span>
                                </li>
                            </ul>

                            <!-- CTA Button -->
                            <a href="/complaints/track"
                                class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#F4C542] to-amber-400 px-5 py-3 text-sm font-bold text-[#073B65] shadow-sm transition-all duration-200 hover:from-amber-400 hover:to-amber-500 hover:shadow focus:outline-none focus:ring-4 focus:ring-amber-100">
                                <span>Track Complaint</span>
                                <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>

                        </div>
                    </article>

                </div>

            </section>

            <!-- PRIVACY & TRUST SECTION -->
            <!-- PRIVACY & TRUST SECTION -->
            <section class="mt-10">

                <div
                    class="relative overflow-hidden rounded-2xl border border-sky-100 bg-gradient-to-br from-white via-sky-50/60 to-slate-50 shadow-sm">

                    <!-- Left Brand Accent Bar (Desktop) & Top Bar (Mobile) -->
                    <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542] sm:hidden">
                    </div>
                    <div
                        class="hidden sm:block sm:absolute sm:inset-y-0 sm:left-0 sm:w-1.5 sm:bg-gradient-to-b sm:from-[#073B65] sm:via-[#019ed5] sm:to-[#F4C542]">
                    </div>

                    <!-- Subtle Decorative Corner Glow -->
                    <div
                        class="pointer-events-none absolute -bottom-16 -right-16 h-48 w-48 rounded-full bg-[#019ed5]/[0.06] blur-2xl">
                    </div>

                    <div
                        class="relative flex flex-col items-center gap-5 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8 sm:pl-9">

                        <!-- Left Content: Icon + Text -->
                        <div
                            class="flex flex-col items-center gap-4 text-center sm:flex-row sm:items-start sm:text-left">

                            <!-- Shield Icon Badge -->
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#075985] text-white shadow-md shadow-[#073B65]/15 ring-4 ring-sky-100/80 sm:h-14 sm:w-14">
                                <svg class="h-6 w-6 sm:h-7 sm:w-7" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>

                            <div>
                                <!-- Eyebrow Badge -->
                                <div
                                    class="inline-flex items-center gap-1.5 rounded-full bg-sky-100/70 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#075985]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                                    Confidentiality & Assurance
                                </div>

                                <h3 class="mt-1.5 text-lg font-extrabold tracking-tight text-[#073B65]">
                                    Your Privacy & Voice Matter
                                </h3>

                                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-600">
                                    You may submit a complaint or feedback anonymously. Every submission is treated with
                                    strict confidentiality and routed directly to the appropriate office for review.
                                </p>
                            </div>

                        </div>

                        <!-- Right Content: Structured Trust Pills -->
                        <div
                            class="flex shrink-0 flex-wrap items-center justify-center gap-2 sm:flex-col sm:items-end lg:flex-row">

                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#073B65] shadow-2xs">
                                <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Anonymous Option
                            </span>

                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#073B65] shadow-2xs">
                                <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Responsible Handling
                            </span>

                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#073B65] shadow-2xs">
                                <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Service Improvement
                            </span>

                        </div>

                    </div>

                </div>

            </section>

        </div>

    </main>

    <!-- Footer -->
    <footer class="relative overflow-hidden bg-gradient-to-b from-[#073B65] to-[#04233d] text-white">

        <!-- Top Tri-Color Brand Accent Bar -->
        <div class="h-1 w-full bg-gradient-to-r from-[#019ed5] via-[#38bdf8] to-[#F4C542]"></div>

        <!-- Subtle Decorative Background Glows -->
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-[#019ed5]/10 blur-3xl">
        </div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-64 w-64 rounded-full bg-white/[0.03] blur-3xl">
        </div>

        <!-- Aligned to max-w-6xl to match Header & Main Content -->
        <div class="relative mx-auto max-w-6xl px-4 py-8 sm:px-8 lg:px-10">

            <!-- Top Row: Branding & Quick Navigation -->
            <div class="flex flex-col items-center justify-between gap-6 sm:flex-row sm:items-center">

                <!-- Academy Branding -->
                <div class="flex flex-col items-center gap-3.5 text-center sm:flex-row sm:text-left">

                    <!-- Crisp White Logo Badge matching Header & Hero -->
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-md ring-2 ring-white/20">
                        <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                            class="h-full w-full object-contain" />
                    </div>

                    <div>
                        <p class="text-sm font-extrabold tracking-wide text-white uppercase sm:text-base">
                            Bandari Maritime Academy
                        </p>

                        <div class="mt-1 flex items-center justify-center gap-2 sm:justify-start">
                            <span class="h-[2px] w-5 rounded-full bg-[#F4C542]"></span>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.15em] text-sky-200">
                                Complaints and Feedback Management System
                            </p>
                        </div>
                    </div>

                </div>

                <!-- Quick Portal Links -->
                <nav aria-label="Footer Navigation"
                    class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs font-semibold text-sky-100 sm:text-sm">
                    <a href="/complaints/create" class="transition-colors hover:text-[#38bdf8]">
                        Submit Complaint
                    </a>
                    <a href="/feedback/create" class="transition-colors hover:text-[#38bdf8]">
                        Give Feedback
                    </a>
                    <a href="/complaints/track" class="transition-colors hover:text-[#F4C542]">
                        Track Status
                    </a>
                </nav>

            </div>

            <!-- Divider -->
            <div class="my-6 border-t border-white/10"></div>

            <!-- Bottom Row: Copyright & Tagline -->
            <div class="flex flex-col items-center justify-between gap-3 text-xs text-sky-200/80 sm:flex-row">
                <p class="text-center sm:text-left">
                    © {{ date('Y') }} Bandari Maritime Academy. All rights reserved.
                </p>

                <div class="flex items-center gap-2 text-center sm:text-right">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#F4C542]"></span>
                    <p>Your voice matters. We listen &amp; act.</p>
                </div>
            </div>

        </div>
    </footer>
</body>

</html>