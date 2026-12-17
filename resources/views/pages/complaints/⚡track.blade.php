<?php

use App\Mail\ComplaintStatusMail;
use App\Models\Complaint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Track Your Complaint — Bandari Maritime Academy')] class extends Component
{
    #[Url(as: 'ref')]
    public string $reference = '';

    public bool $searched = false;
    public ?Complaint $complaint = null;

    // Re-open complaint state
    public bool $showReopenForm = false;
    public string $reopenReason = '';
    public bool $reopenedSuccess = false;
    
    // 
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
            'reference.required' => 'Please enter your complaint reference number (e.g. BMA-CMP-2026-AB12).',
            'reference.min'      => 'Please enter a valid reference number.',
        ]);
        $this->searched = true;
        $this->showReopenForm = false;
        $this->reopenedSuccess = false;
        $this->reopenReason = '';
        $this->loadComplaint();
    }
    public function clearSearch(): void
    {
        $this->reset([
            'reference',
            'searched',
            'complaint',
            'showReopenForm',
            'reopenReason',
            'reopenedSuccess',
        ]);
        $this->resetValidation();
    }
    public function canReopen(?Complaint $complaint): bool
    {
        if (! $complaint) {
            return false;
        }
        return in_array($complaint->status, ['resolved'], true);
    }
    public function toggleReopenForm(): void
    {
        if (! $this->canReopen($this->complaint)) {
            return;
        }
        $this->showReopenForm = ! $this->showReopenForm;
        $this->resetErrorBag('reopenReason');
    }
    public function reopenComplaint(): void
    {
        $this->loadComplaint();
        if (! $this->complaint || ! $this->canReopen($this->complaint)) {
            $this->addError('reopenReason', 'Only resolved complaints can be re-opened.');
            return;
        }
        $rateLimitKey = 'complaint-reopen:' . $this->complaint->id . ':' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->addError('reopenReason', "Too many re-open attempts. Please try again in {$seconds} seconds.");
            return;
        }
        $this->validate([
            'reopenReason' => ['required', 'string', 'min:15', 'max:2000'],
        ], [
            'reopenReason.required' => 'Please explain why you are not satisfied with the resolution.',
            'reopenReason.min'      => 'Please provide at least 15 characters explaining what still needs attention.',
            'reopenReason.max'      => 'Your reason cannot exceed 2,000 characters.',
        ]);
        RateLimiter::hit($rateLimitKey, 300);
        $reason = trim($this->reopenReason);
        $timestamp = now()->format('M d, Y \a\t h:i A');
        $reopenEntry = "[Re-opened on {$timestamp}]\n{$reason}";
        $updatedDescription = filled($this->complaint->description)
            ? rtrim($this->complaint->description) . "\n\n---\n{$reopenEntry}"
            : $reopenEntry;
        DB::transaction(function () use ($reason, $updatedDescription) {
            $updates = [
                'status'      => 'in_progress',
                'description' => $updatedDescription,
            ];
            if ($this->complaint->isFillable('reopened_at') || array_key_exists('reopened_at', $this->complaint->getAttributes())) {
                $updates['reopened_at'] = now();
            }
            if ($this->complaint->isFillable('reopen_reason') || array_key_exists('reopen_reason', $this->complaint->getAttributes())) {
                $updates['reopen_reason'] = $reason;
            }
            $this->complaint->update($updates);
        });
        if (! $this->complaint->is_anonymous && filled($this->complaint->submitter_email)) {
            try {
                Mail::to($this->complaint->submitter_email)->send(
                    new ComplaintStatusMail($this->complaint->fresh(), 'reopened')
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to send complaint re-opened notification email.', [
                    'reference_number' => $this->complaint->reference_number,
                    'error'            => $e->getMessage(),
                ]);
            }
        }
        $this->loadComplaint();
        $this->showReopenForm = false;
        $this->reopenReason = '';
        $this->reopenedSuccess = true;
        $this->resetErrorBag('reopenReason');
    }
    protected function loadComplaint(): void
    {
        if (blank($this->reference)) {
            $this->complaint = null;
            return;
        }
        $this->complaint = Complaint::query()
            ->withCount('attachments')
            ->whereRaw('UPPER(reference_number) = ?', [strtoupper(trim($this->reference))])
            ->first();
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
<div class="min-h-screen bg-gradient-to-b from-slate-100/90 via-slate-50/80 to-white pb-10" x-data="{
        hideBanner: @js($searched || filled($reference)),
        syncBanner() {
            const refVal = ($wire.reference ?? '').trim();
            this.hideBanner = Boolean($wire.searched) || refVal.length > 0;
        }
    }" x-init="$watch('$wire.reference', () => syncBanner()); $watch('$wire.searched', () => syncBanner())">
    <!-- Compact Sticky BMA Brand Header -->
    <header class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/15 bg-[#009ED8] shadow-sm">
        <div class="relative mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-1.5 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-white/40 bg-white p-1 shadow-xs sm:h-11 sm:w-11">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>
                <div class="min-w-0">
                    <h1 class="truncate text-xs font-extrabold tracking-wide text-white sm:text-base md:text-lg">
                        BANDARI MARITIME ACADEMY
                    </h1>
                    <div class="mt-0.5 flex items-center gap-1.5">
                        <div class="h-[2px] w-5 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-[0.14em] text-white/90">
                            Complaint &amp; Feedback Portal
                        </p>
                    </div>
                </div>
            </div>
            <a href="/admin"
                class="group inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-[#F4C542] bg-[#005f82] px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#F4C542] hover:text-[#004b66]">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="h-3.5 w-3.5 text-[#F4C542] transition-colors group-hover:text-[#004b66]" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
                <span>Admin Login</span>
            </a>
        </div>
        <div class="h-0.5 w-full bg-gradient-to-r from-[#0077a3] via-white/70 to-[#F4C542]"></div>
    </header>
    <!-- Top Banner (Auto-hides while searching / viewing a reference) -->
    <section x-show="!hideBanner" x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="w-full border-b border-slate-200/80 bg-white/95 px-4 py-2.5 sm:px-6">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <a href="/"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold text-[#005f82] transition hover:border-[#009ED8] hover:bg-white hover:text-[#009ED8]">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Back</span>
                </a>
                <div>
                    <h2 class="text-sm font-extrabold text-[#005f82] sm:text-base">
                        Track Your Complaint
                    </h2>
                    <p class="text-[11px] text-slate-500">
                        Reference format: <span class="font-mono font-bold text-[#005f82]">BMA-CMP-2026-AB12</span>
                    </p>
                </div>
            </div>
            <a href="/complaints/create"
                class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50/80 px-3 py-1.5 text-xs font-bold text-[#005f82] transition hover:border-[#009ED8] hover:bg-sky-100/70 hover:text-[#004b66]">
                <span>+ New Complaint</span>
            </a>
        </div>
    </section>
    <!-- Main Container -->
    <div class="mx-auto max-w-5xl space-y-4 px-4 pt-4 sm:px-6">
        <!-- Compact Quick Navigation Bar when Banner is Hidden -->
        <div x-show="hideBanner" x-cloak
            class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white/90 px-3.5 py-1.5 text-xs shadow-2xs">
            <div class="flex items-center gap-1.5">
                <a href="/" class="inline-flex items-center gap-1 font-bold text-[#073B65] hover:text-[#019ed5]">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Home</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="font-bold text-slate-600">Tracker</span>
            </div>

            <a href="/complaints/create" class="font-bold text-[#075985] hover:text-[#073B65]">
                + Submit Complaint
            </a>
        </div>
        <!-- COMPACT SEARCH CARD -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>
            <form wire:submit="search" class="p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#073B65] text-[#F4C542]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <div>
                            <label for="reference"
                                class="block text-xs font-extrabold uppercase tracking-wider text-[#073B65]">
                                Complaint Reference Number <span class="text-rose-500">*</span>
                            </label>
                            <p class="text-[11px] text-slate-500">
                                Enter your reference code to check status, resolution notes, or re-open.
                            </p>
                        </div>
                    </div>
                    <span class="hidden font-mono text-[11px] font-semibold text-slate-400 sm:inline">
                        BMA-CMP-YYYY-LLNN
                    </span>
                </div>

                <div x-data="{
                pasteNotice: '',
                async pasteFromClipboard() {
                    this.pasteNotice = '';
                    const input = this.$refs.refInput;
                    if (!input) return;

                    if (navigator.clipboard && typeof navigator.clipboard.readText === 'function') {
                        try {
                            const text = (await navigator.clipboard.readText() || '').trim().toUpperCase();
                            if (text) {
                                input.value = text;
                                input.dispatchEvent(new Event('input', { bubbles: true }));
                                input.focus();
                                return;
                            }
                            this.pasteNotice = 'Clipboard is empty.';
                            setTimeout(() => this.pasteNotice = '', 2000);
                            return;
                        } catch (e) {
                            // Fall back to focusing input so user can paste manually
                        }
                    }

                    input.focus();
                    this.pasteNotice = 'Press Ctrl+V (or Cmd+V) to paste.';
                    setTimeout(() => this.pasteNotice = '', 2500);
                }
            }" class="mt-3">
                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <div
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                </svg>
                            </div>

                            <input id="reference" x-ref="refInput" type="text"
                                wire:model.live.debounce.250ms="reference" placeholder="e.g. BMA-CMP-2026-AB12"
                                autocomplete="off"
                                class="block w-full rounded-xl border @error('reference') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/50 hover:border-slate-300 @enderror py-2.5 pl-9 pr-20 font-mono text-sm font-extrabold uppercase tracking-wider text-[#073B65] placeholder:font-sans placeholder:font-normal placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-400 focus:border-[#019ed5] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15" />

                            <button type="button" @click="pasteFromClipboard()" title="Paste from clipboard"
                                class="absolute inset-y-1.5 right-1.5 inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50 hover:text-[#019ed5]">
                                <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>Paste</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="submit" wire:loading.attr="disabled" wire:target="search"
                                class="inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:from-[#052e50] hover:to-[#073B65] disabled:opacity-60 sm:flex-initial">
                                <svg wire:loading wire:target="search" class="h-3.5 w-3.5 animate-spin text-[#F4C542]"
                                    fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span wire:loading.remove wire:target="search">Track</span>
                                <span wire:loading wire:target="search">Searching...</span>
                            </button>

                            @if ($searched || filled($reference))
                            <button type="button" wire:click="clearSearch"
                                class="inline-flex cursor-pointer items-center justify-center gap-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-100 hover:text-[#073B65]">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Clear</span>
                            </button>
                            @endif
                        </div>
                    </div>

                    <p x-show="pasteNotice" x-cloak x-text="pasteNotice"
                        class="mt-1.5 text-xs font-medium text-[#075985]"></p>
                </div>

                @error('reference')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </form>
        </div>

        <!-- SEARCH RESULT / NOT FOUND -->
        @if ($searched)
        @if (! $complaint)
        <div class="overflow-hidden rounded-2xl border border-amber-200/90 bg-white p-5 text-center shadow-sm sm:p-6">
            <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 4h.01" />
                </svg>
            </div>
            <h3 class="mt-2.5 text-base font-extrabold text-[#073B65]">No Complaint Found</h3>
            <p class="mt-1 text-xs text-slate-500">
                No match for <span class="rounded bg-amber-50 px-1.5 py-0.5 font-mono font-bold text-amber-900">{{
                    $reference }}</span>.
                Check your submission receipt and try again.
            </p>
            <div class="mt-4 flex justify-center gap-2">
                <button type="button" wire:click="clearSearch"
                    class="cursor-pointer rounded-xl bg-[#073B65] px-4 py-2 text-xs font-bold text-white hover:bg-[#052e50]">
                    Try Again
                </button>
                <a href="/complaints/create"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold text-[#073B65] hover:bg-slate-100">
                    New Complaint
                </a>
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
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>

            <div class="space-y-4 p-4 sm:p-6">
                <!-- Compact Header Row: Ref + Date + Status Badge -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                    <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-2.5">
                        <span
                            class="select-all rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-1 font-mono text-base font-extrabold tracking-wider text-[#073B65] sm:text-lg">
                            {{ $complaint->reference_number }}
                        </span>
                        <button type="button"
                            @click="navigator.clipboard.writeText('{{ $complaint->reference_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-600 transition hover:border-[#073B65] hover:text-[#073B65]">
                            <span x-text="copied ? 'Copied' : 'Copy'"></span>
                        </button>
                        <span class="text-[11px] text-slate-400">
                            • {{ $complaint->created_at->format('M d, Y, h:i A') }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $meta['badge'] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $meta['dot'] }}"></span>
                            {{ $meta['label'] }}
                        </span>
                    </div>
                </div>
                <p class="text-xs text-slate-500">{{ $meta['description'] }}</p>

                <!-- Slim 4-Stage Progress Strip -->

                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($stages as $stepNumber => $stepLabel)
                    @php
                    $isCompleted = $meta['step'] > $stepNumber;
                    $isCurrent = $meta['step'] === $stepNumber;
                    @endphp
                    <div class="flex items-center gap-2 rounded-xl border px-2.5 py-2 text-xs {{ $isCurrent
                            ? 'border-[#019ed5] bg-sky-50/80 font-bold text-[#073B65]'
                            : ($isCompleted
                                ? 'border-sky-200/70 bg-sky-50/40 font-semibold text-[#073B65]'
                                : 'border-slate-200/70 bg-slate-50/50 text-slate-400') }}">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-extrabold {{ $isCompleted
                                ? 'bg-[#073B65] text-white'
                                : ($isCurrent
                                    ? 'bg-[#019ed5] text-white'
                                    : 'bg-slate-200 text-slate-500') }}">
                            {{ $isCompleted ? '✓' : $stepNumber }}
                        </span>
                        <span class="truncate">{{ $stepLabel }}</span>
                    </div>
                    @endforeach
                </div>

                <!-- Re-open Confirmation Banner -->
                @if ($reopenedSuccess)
                <div
                    class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                    <span>
                        <strong class="font-extrabold">Re-opened:</strong> Status moved back to <strong>In
                            Progress</strong> and your follow-up note was added to the description.
                    </span>
                </div>
                @endif

                <!-- Re-open Action Card (Visible when Resolved) -->
                @if ($this->canReopen($complaint))
                <div class="rounded-xl border border-amber-200/90 bg-amber-50/50 p-3.5">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-extrabold text-[#073B65]">Not satisfied with this resolution?</p>
                            <p class="text-[11px] text-slate-500">Re-open to add your follow-up details for
                                re-inspection.</p>
                        </div>

                        <button type="button" wire:click="toggleReopenForm"
                            class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg border border-amber-300 bg-amber-100 px-3 py-1.5 text-xs font-bold text-amber-950 transition hover:bg-amber-200/80">
                            <span>{{ $showReopenForm ? 'Cancel' : 'Re-open Complaint' }}</span>
                        </button>
                    </div>
                    @if ($showReopenForm)
                    <form wire:submit="reopenComplaint" class="mt-3 space-y-2.5 border-t border-amber-200/70 pt-3">
                        <div>
                            <label for="reopenReason" class="block text-[11px] font-bold text-[#073B65]">
                                Reason for Re-opening <span class="text-rose-600">*</span>
                            </label>
                            <textarea id="reopenReason" rows="2" wire:model="reopenReason"
                                placeholder="Explain why the resolution did not address your concern..."
                                class="mt-1 block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-3 focus:ring-[#019ed5]/15"></textarea>
                            @error('reopenReason')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="toggleReopenForm"
                                class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                                Cancel
                            </button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="reopenComplaint"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-[#073B65] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#052e50] disabled:opacity-60">
                                <svg wire:loading wire:target="reopenComplaint"
                                    class="h-3.5 w-3.5 animate-spin text-[#F4C542]" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span wire:loading.remove wire:target="reopenComplaint">Confirm Re-open</span>
                                <span wire:loading wire:target="reopenComplaint">Saving...</span>
                            </button>
                        </div>
                    </form>
                    @endif
                </div>
                @endif
                <!-- Compact 3-Column Metadata Strip -->
                <div
                    class="grid grid-cols-1 gap-2.5 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 text-xs sm:grid-cols-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Category</span>
                        <p class="font-extrabold text-[#073B65]">{{ $this->getCategoryLabel($complaint->category) }}</p>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Department</span>
                        <p class="font-extrabold text-[#073B65]">{{ $complaint->department ?? 'Assigned Office' }}</p>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Attachments</span>
                        <p class="font-extrabold text-[#073B65]">
                            {{ $complaint->attachments_count ?? 0 }} {{ ($complaint->attachments_count ?? 0) === 1 ?
                            'file' : 'files' }}
                        </p>
                    </div>
                </div>

                <!-- Subject, Description & Resolution Note -->
                <div class="space-y-3">
                    <div class="rounded-xl border border-slate-200/80 bg-white p-3.5 sm:p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Subject</p>
                        <h4 class="mt-0.5 text-sm font-extrabold text-[#073B65]">{{ $complaint->subject }}</h4>

                        <p class="mt-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Description</p>
                        <div class="mt-1 max-h-52 overflow-y-auto pr-1">
                            <p class="whitespace-pre-line text-xs leading-relaxed text-slate-600">
                                {{ $complaint->description }}
                            </p>
                        </div>
                    </div>

                    @if (filled($complaint->resolution_notes ?? $complaint->resolution_note ?? null))
                    <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/50 p-3.5 sm:p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Official Resolution
                            Note</p>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-slate-700">
                            {{ $complaint->resolution_notes ?? $complaint->resolution_note }}
                        </p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
        @endif
    </div>
</div>