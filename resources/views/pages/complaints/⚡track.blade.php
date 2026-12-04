<?php

use App\Models\Complaint;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Track Your Complaint — Bandari Maritime Academy')] class extends Component
{
    #[Url(as: 'ref')]
    public string $reference = '';

    public bool $searched = false;
    public ?Complaint $complaint = null;

    public function mount(): void
    {
        if (filled($this->reference)) {
            $this->search();
        }
    }

    public function updatedReference(): void
    {
        $this->reference = strtoupper(trim($this->reference));
    }

    public function search(): void
    {
        $this->reference = strtoupper(trim($this->reference));

        $this->validate([
            'reference' => ['required', 'string', 'min:4', 'max:40'],
        ], [
            'reference.required' => 'Please enter your complaint reference number (e.g. BMA-CMP-2026-0001).',
            'reference.min'      => 'Please enter a valid reference number.',
        ]);

        $this->searched = true;

        $this->complaint = Complaint::query()
            ->withCount('attachments')
            ->whereRaw('UPPER(reference_number) = ?', [$this->reference])
            ->first();
    }

    public function clearSearch(): void
    {
        $this->reset(['reference', 'searched', 'complaint']);
        $this->resetValidation();
    }

    public function getCategoryLabel(string $category): string
    {
        return match ($category) {
            'academics_exams'          => 'Academics, Training & Examinations',
            'facilities_accommodation' => 'Campus Facilities, Hostels & Catering',
            'finance_fees'             => 'Finance, Billing & Fee Statements',
            'customer_service_staff'   => 'Customer Service & Staff Conduct',
            'ict_portal'               => 'ICT Systems, Wi-Fi & Student Portal',
            'registry_admissions'      => 'Registry, Admissions & Certification',
            'safety_security'          => 'Health, Safety & Campus Security',
            'other'                    => 'Other General Concern',
            default                    => ucfirst(str_replace('_', ' ', $category)),
        };
    }

    public function getStatusMeta(string $status): array
    {
        return match ($status) {
            'submitted' => [
                'label'       => 'Submitted',
                'description' => 'Logged in the system and awaiting initial assignment.',
                'badge'       => 'bg-sky-50 text-[#075985] ring-sky-200',
                'dot'         => 'bg-[#019ed5]',
                'step'        => 1,
            ],
            'under_review' => [
                'label'       => 'Under Review',
                'description' => 'Assigned to the relevant office for assessment.',
                'badge'       => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
                'dot'         => 'bg-indigo-500',
                'step'        => 2,
            ],
            'in_progress' => [
                'label'       => 'In Progress',
                'description' => 'Active investigation or corrective action is underway.',
                'badge'       => 'bg-amber-50 text-amber-800 ring-amber-200',
                'dot'         => 'bg-amber-500',
                'step'        => 3,
            ],
            'resolved' => [
                'label'       => 'Resolved',
                'description' => 'Action has been completed and a resolution note recorded.',
                'badge'       => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                'dot'         => 'bg-emerald-500',
                'step'        => 4,
            ],
            'closed' => [
                'label'       => 'Closed',
                'description' => 'This complaint record is closed.',
                'badge'       => 'bg-slate-100 text-slate-700 ring-slate-300',
                'dot'         => 'bg-slate-500',
                'step'        => 5,
            ],
            default => [
                'label'       => ucfirst(str_replace('_', ' ', $status)),
                'description' => 'Status update recorded.',
                'badge'       => 'bg-slate-100 text-slate-700 ring-slate-200',
                'dot'         => 'bg-slate-400',
                'step'        => 1,
            ],
        };
    }
};
?>

<div class="min-h-screen bg-slate-50/80 pb-16">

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
                <a href="/admin"
                    class="group inline-flex items-center gap-2 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-4 py-2.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="h-4 w-4 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span></span>
                </a>

            </div>
        </div>
    </header>

    <!-- Top Banner -->
    <!-- Top Banner -->
    <section class="w-full border-b border-slate-200/80 bg-white/95 px-4 py-4 shadow-2xs backdrop-blur-xs sm:px-8">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <a href="/"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-[#019ed5] hover:bg-white hover:text-[#019ed5] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Back</span>
                </a>

                <div>
                    <h1 class="text-lg font-extrabold tracking-tight text-[#073B65] sm:text-xl">
                        Track Your Complaint
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Look up status using your reference code (e.g.
                        <span
                            class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-[#073B65]">BMA-CMP-2026-0001</span>).
                    </p>
                </div>
            </div>

            <a href="/complaints/create"
                class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200/80 bg-sky-50/70 px-3.5 py-2 text-xs font-bold text-[#075985] transition-all duration-150 hover:border-[#019ed5] hover:bg-sky-50 hover:text-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                <span>Submit Complaint</span>
                <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </section>

    <!-- Main Container -->
    <div class="mx-auto max-w-4xl space-y-6 px-4 pt-6 sm:px-8 sm:pt-8">

        <!-- SEARCH CARD -->
        <div
            class="group overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
            <!-- Tricolor / Gold-Accented Top Bar -->
            <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <form wire:submit="search" class="p-5 sm:p-8">
                <!-- Header Row -->
                <div class="flex items-start gap-3.5 border-b border-slate-100 pb-5">
                    <div
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#073B65] to-[#0a4d82] text-[#F4C542] shadow-md shadow-[#073B65]/20">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold tracking-tight text-[#073B65] sm:text-lg">
                            Track Your Complaint Status
                        </h2>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-500 sm:text-sm">
                            Enter your unique reference code below to view real-time review progress and official
                            responses.
                        </p>
                    </div>
                </div>

                <!-- Search Input & Action Row -->
                <div class="mt-6">
                    <div class="flex items-center justify-between">
                        <label for="reference" class="block text-xs font-bold uppercase tracking-wider text-[#073B65]">
                            Complaint Reference Number <span class="text-rose-500">*</span>
                        </label>
                        <span class="hidden text-[11px] font-medium text-slate-400 sm:inline">
                            Format: <span class="font-mono font-semibold text-slate-500">BMA-CMP-YYYY-XXXX</span>
                        </span>
                    </div>

                    <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <!-- Ticket / Hash Icon -->
                            <div
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                </svg>
                            </div>

                            <input id="reference" type="text" wire:model.live.debounce.250ms="reference"
                                placeholder="e.g. BMA-CMP-2026-0001" autocomplete="off"
                                class="block w-full rounded-xl border @error('reference') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror py-3 pl-10 pr-4 font-mono text-sm font-extrabold uppercase tracking-wider text-[#073B65] placeholder:font-sans placeholder:font-normal placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-400 shadow-2xs transition-all duration-150 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                        </div>

                        <div class="flex items-center gap-2.5">
                            <button type="submit" wire:loading.attr="disabled" wire:target="search"
                                class="inline-flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-6 py-3 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20 disabled:cursor-not-allowed disabled:opacity-60 sm:flex-initial sm:text-sm">
                                <svg wire:loading wire:target="search" class="h-4 w-4 animate-spin text-white"
                                    fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>

                                <span wire:loading.remove wire:target="search">Track Complaint</span>
                                <span wire:loading wire:target="search">Searching...</span>

                                <svg wire:loading.remove wire:target="search" class="h-4 w-4 text-[#F4C542]" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>

                            @if ($searched || filled($reference))
                            <button type="button" wire:click="clearSearch"
                                class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-xs font-bold text-slate-600 transition-all duration-150 hover:border-slate-300 hover:bg-slate-100 hover:text-[#073B65] focus:outline-none focus:ring-4 focus:ring-slate-100 sm:text-sm">
                                <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Clear</span>
                            </button>
                            @endif
                        </div>
                    </div>

                    @error('reference')
                    <p class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-rose-600">
                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                        {{ $message }}
                    </p>
                    @enderror
                </div>
            </form>
        </div>
        <!-- SEARCH RESULT / NOT FOUND -->
        @if ($searched)
        @if (! $complaint)
        <div
            class="overflow-hidden rounded-3xl border border-amber-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300">
            <!-- Warm Amber Accent Top Bar -->
            <div class="h-1.5 w-full bg-gradient-to-r from-[#F4C542] via-amber-400 to-amber-500"></div>
            <div class="p-6 text-center sm:p-10">
                <!-- Elevated Warning / Search-Miss Badge -->
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-50 to-amber-100/80 text-amber-600 shadow-sm ring-4 ring-amber-50">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 4h.01" />
                    </svg>
                </div>
                <!-- Status Pill -->
                <div class="mt-4">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-amber-200/80 bg-amber-50/90 px-3 py-1 text-xs font-bold text-amber-800">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Reference Not Matched
                    </span>
                </div>

                <h2 class="mt-3 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                    No Complaint Found
                </h2>

                <!-- Searched Query Pill -->
                <div class="mt-2.5 flex justify-center">
                    <span
                        class="inline-block max-w-full truncate rounded-xl border border-amber-200/80 bg-amber-50/60 px-3.5 py-1.5 font-mono text-xs font-extrabold uppercase tracking-wider text-amber-900 sm:text-sm">
                        {{ $reference }}
                    </span>
                </div>

                <p class="mx-auto mt-3 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                    Please double-check that you entered the exact reference number from your submission receipt (for
                    example,
                    <span
                        class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-[#073B65]">BMA-CMP-2026-0001</span>).
                </p>

                <!-- Helpful Next Steps -->
                <div class="mt-6 flex flex-col items-center justify-center gap-2.5 sm:flex-row">
                    <button type="button" wire:click="clearSearch"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20 sm:w-auto sm:text-sm">
                        <svg class="h-4 w-4 text-[#F4C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Try Another Reference</span>
                    </button>

                    <a href="/complaints/create"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 px-5 py-2.5 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-[#019ed5] hover:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15 sm:w-auto sm:text-sm">
                        <span>Submit a New Complaint</span>
                    </a>
                </div>
            </div>
        </div>
        @else
        @php
        $meta = $this->getStatusMeta($complaint->status);
        $stages = [
        1 => 'Submitted',
        2 => 'Under Review',
        3 => 'In Progress',
        4 => 'Resolved',
        ];
        @endphp
        <div
            class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300">
            <!-- Brand Tricolor Top Accent Bar -->
            <div class="h-1.5 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <div class="p-5 sm:p-8">
                <!-- Top Status Header -->
                <div
                    class="flex flex-col gap-5 border-b border-slate-100 pb-6 sm:flex-row sm:items-start sm:justify-between">
                    <div x-data="{ copied: false }">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-slate-400">
                            Reference Number
                        </p>

                        <div class="mt-2 flex flex-wrap items-center gap-2.5">
                            <span
                                class="select-all rounded-xl border border-sky-200/80 bg-sky-50/60 px-3.5 py-1.5 font-mono text-lg font-extrabold tracking-wider text-[#073B65] sm:text-2xl">
                                {{ $complaint->reference_number }}
                            </span>

                            <button type="button"
                                @click="navigator.clipboard.writeText('{{ $complaint->reference_number }}'); copied = true; setTimeout(() => copied = false, 2500)"
                                :class="copied
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-[#073B65] hover:bg-[#073B65] hover:text-white'"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold shadow-2xs transition-all duration-150 focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                                <svg x-show="!copied" class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <svg x-show="copied" x-cloak class="h-3.5 w-3.5 text-emerald-600" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                            </button>
                        </div>

                        <p class="mt-2.5 flex items-center gap-1.5 text-xs font-medium text-slate-500">
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Submitted on {{ $complaint->created_at->format('M d, Y \a\t h:i A') }}</span>
                        </p>
                    </div>

                    <div class="sm:max-w-xs sm:text-right">
                        <span
                            class="inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-xs font-bold shadow-2xs ring-1 {{ $meta['badge'] }}">
                            <span class="h-2 w-2 rounded-full {{ $meta['dot'] }}"></span>
                            {{ $meta['label'] }}
                        </span>
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">
                            {{ $meta['description'] }}
                        </p>
                    </div>
                </div>

                <!-- Progress Stepper -->
                <div class="mt-6">
                    <div class="mb-2.5 flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Review Progress
                        </span>
                        <span class="text-[11px] font-bold text-[#075985]">
                            Stage {{ min($meta['step'], count($stages)) }} of {{ count($stages) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($stages as $stepNumber => $stepLabel)
                        @php
                        $isCompleted = $meta['step'] > $stepNumber;
                        $isCurrent = $meta['step'] === $stepNumber;
                        @endphp
                        <div class="relative rounded-2xl border px-3.5 py-3 transition-all {{ $isCurrent
                            ? 'border-[#019ed5] bg-gradient-to-br from-sky-50/90 to-white shadow-2xs ring-4 ring-[#019ed5]/15'
                            : ($isCompleted
                                ? 'border-sky-200/80 bg-sky-50/50'
                                : 'border-slate-200/70 bg-slate-50/50') }}">
                            <div class="flex items-center gap-2.5">
                                @if ($isCompleted)
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#073B65] text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                @elseif ($isCurrent)
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#019ed5] text-[11px] font-extrabold text-white shadow-2xs">
                                    {{ $stepNumber }}
                                </span>
                                @else
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-200/80 text-[11px] font-extrabold text-slate-500">
                                    {{ $stepNumber }}
                                </span>
                                @endif

                                <span
                                    class="text-xs font-bold leading-tight {{ ($isCompleted || $isCurrent) ? 'text-[#073B65]' : 'text-slate-400' }}">
                                    {{ $stepLabel }}
                                </span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Complaint Summary Metadata -->
                <div
                    class="mt-6 grid grid-cols-1 gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 text-xs sm:grid-cols-3 sm:p-5 sm:text-sm">
                    <div class="flex items-start gap-3">
                        <div
                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[#019ed5] shadow-2xs ring-1 ring-slate-200/70">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Category</p>
                            <p class="mt-0.5 font-extrabold text-[#073B65]">{{
                                $this->getCategoryLabel($complaint->category) }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div
                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[#019ed5] shadow-2xs ring-1 ring-slate-200/70">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Department / Office
                            </p>
                            <p class="mt-0.5 font-bold text-slate-700">{{ $complaint->department ?: 'General /
                                Unassigned' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div
                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[#019ed5] shadow-2xs ring-1 ring-slate-200/70">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Incident Date &amp;
                                Files</p>
                            <p class="mt-0.5 font-bold text-slate-700">
                                {{ $complaint->incident_date ? $complaint->incident_date->format('M d, Y') : 'Not
                                specified' }}
                                <span class="mx-1 text-slate-300">&bull;</span>
                                <span class="text-[#075985]">
                                    {{ $complaint->attachments_count }} {{ \Illuminate\Support\Str::plural('file',
                                    $complaint->attachments_count) }}
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Subject & Description -->
                <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-4 sm:p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Subject &amp; Description
                    </p>
                    <h2 class="mt-1 text-base font-extrabold tracking-tight text-[#073B65] sm:text-lg">
                        {{ $complaint->subject }}
                    </h2>
                    <p class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-slate-600">
                        {{ $complaint->description }}
                    </p>
                </div>

                <!-- Official Resolution / Update Notes -->
                @if (filled($complaint->resolution_notes) || $complaint->resolved_at)
                <div
                    class="mt-6 overflow-hidden rounded-2xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/80 via-white to-teal-50/40 p-5 shadow-2xs sm:p-6">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-200/60 pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-2xs">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-900">
                                Official Response / Resolution Notes
                            </p>
                        </div>

                        @if ($complaint->resolved_at)
                        <span
                            class="rounded-full border border-emerald-200 bg-white px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                            Updated {{ $complaint->resolved_at->format('M d, Y') }}
                        </span>
                        @endif
                    </div>

                    @if (filled($complaint->resolution_notes))
                    <p class="mt-3.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                        {{ $complaint->resolution_notes }}
                    </p>
                    @endif
                </div>
                @endif
            </div>
        </div>
        @endif
        @endif
    </div>
</div>