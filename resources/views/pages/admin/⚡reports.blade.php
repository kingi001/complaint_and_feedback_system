<?php

use App\Models\Complaint;
use App\Models\Feedback;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Reports & Exports — Bandari Maritime Academy')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $reportType = 'complaints'; // complaints | feedback

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $rating = '';

    public function mount(): void
    {
        if (blank($this->dateFrom)) {
            $this->dateFrom = now()->startOfMonth()->toDateString();
        }
        if (blank($this->dateTo)) {
            $this->dateTo = now()->toDateString();
        }
    }

    public function updatedReportType(): void
    {
        $this->reset(['status', 'category', 'rating']);
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedRating(): void
    {
        $this->resetPage();
    }

    public function applyPreset(string $preset): void
    {
        $this->dateTo = now()->toDateString();

        $this->dateFrom = match ($preset) {
            'today'   => now()->toDateString(),
            '7days'   => now()->subDays(6)->toDateString(),
            '30days'  => now()->subDays(29)->toDateString(),
            'month'   => now()->startOfMonth()->toDateString(),
            'year'    => now()->startOfYear()->toDateString(),
            'all'     => '',
            default   => now()->startOfMonth()->toDateString(),
        };

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
        $this->reset(['status', 'category', 'rating']);
        $this->resetPage();
    }

    protected function filteredComplaintQuery()
    {
        return Complaint::query()
            ->when(filled($this->dateFrom), fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when(filled($this->dateTo), fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when(filled($this->status), fn ($q) => $q->where('status', $this->status))
            ->when(filled($this->category), fn ($q) => $q->where('category', $this->category));
    }

    protected function filteredFeedbackQuery()
    {
        return Feedback::query()
            ->when(filled($this->dateFrom), fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when(filled($this->dateTo), fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when(filled($this->status), fn ($q) => $q->where('status', $this->status))
            ->when(filled($this->category), fn ($q) => $q->where('feedback_type', $this->category))
            ->when(filled($this->rating), fn ($q) => $q->where('rating', (int) $this->rating));
    }

    #[Computed]
    public function summary(): array
    {
        if ($this->reportType === 'feedback') {
            $base = $this->filteredFeedbackQuery();
            $total = (clone $base)->count();
            $newCount = (clone $base)->where('status', 'new')->count();
            $reviewedCount = (clone $base)->where('status', 'reviewed')->count();
            $avgRating = (clone $base)->whereNotNull('rating')->avg('rating');

            return [
                'primary_label'   => 'Matching Feedback',
                'primary_value'   => $total,
                'secondary_label' => 'New / Unread',
                'secondary_value' => $newCount,
                'tertiary_label'  => 'Reviewed',
                'tertiary_value'  => $reviewedCount,
                'quaternary_label'=> 'Average Rating',
                'quaternary_value'=> $avgRating ? number_format((float) $avgRating, 1) . ' / 5' : 'N/A',
            ];
        }

        $base = $this->filteredComplaintQuery();
        $total = (clone $base)->count();
        $openCount = (clone $base)->whereIn('status', ['submitted', 'under_review', 'in_progress'])->count();
        $resolvedCount = (clone $base)->whereIn('status', ['resolved', 'closed'])->count();
        $rate = $total > 0 ? round(($resolvedCount / $total) * 100) . '%' : '0%';

        return [
            'primary_label'    => 'Matching Complaints',
            'primary_value'    => $total,
            'secondary_label'  => 'Open / Active',
            'secondary_value'  => $openCount,
            'tertiary_label'   => 'Resolved & Closed',
            'tertiary_value'   => $resolvedCount,
            'quaternary_label' => 'Resolution Rate',
            'quaternary_value' => $rate,
        ];
    }

    #[Computed]
    public function rows()
    {
        if ($this->reportType === 'feedback') {
            return $this->filteredFeedbackQuery()
                ->latest()
                ->paginate(15);
        }

        return $this->filteredComplaintQuery()
            ->latest()
            ->paginate(15);
    }

    #[Computed]
    public function exportUrl(): string
    {
        return route('admin.reports.export', array_filter([
            'type'     => $this->reportType,
            'from'     => $this->dateFrom ?: null,
            'to'       => $this->dateTo ?: null,
            'status'   => $this->status ?: null,
            'category' => $this->category ?: null,
            'rating'   => $this->reportType === 'feedback' ? ($this->rating ?: null) : null,
        ]));
    }

    public function getComplaintCategoriesProperty(): array
    {
        return [
            'academics_exams'          => 'Academics, Training & Examinations',
            'facilities_accommodation' => 'Campus Facilities, Hostels & Catering',
            'finance_fees'             => 'Finance, Billing & Fee Statements',
            'customer_service_staff'   => 'Customer Service & Staff Conduct',
            'ict_portal'               => 'ICT Systems, Wi-Fi & Student Portal',
            'registry_admissions'      => 'Registry, Admissions & Certification',
            'safety_security'          => 'Health, Safety & Campus Security',
            'other'                    => 'Other General Concern',
        ];
    }

    public function getFeedbackTypesProperty(): array
    {
        return [
            'suggestion'         => 'Suggestion / Improvement',
            'compliment'         => 'Compliment / Recognition',
            'service_experience' => 'Service & Experience Rating',
            'general_comment'    => 'General Comment',
        ];
    }
};
?>

<div class="mx-auto w-full">
    <header
        class="sticky top-0 z-50 relative w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex w-full items-center justify-between px-4 py-1 sm:px-8 lg:px-10">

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
                           Complaints & Feedback Management Portal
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
                <!-- Admin Logout CTA -->
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="group inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-4 py-2.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Log Out</span>
                    </button>
                </form>

               

            </div>
        </div>
    </header>

    <!-- Header & Export Actions -->
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs sm:flex-row sm:items-center sm:justify-between sm:px-7">
        <div>
            <div class="flex items-center gap-2 print:hidden">
                <a href="/admin"
                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:text-[#019ed5]">
                    &larr; Overview
                </a>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Analytics &amp; Exports</span>
            </div>

            <h1 class="mt-2 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                Bandari Maritime Academy — {{ $reportType === 'feedback' ? 'Feedback' : 'Complaints' }} Report
            </h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Generated {{ now()->format('M d, Y \a\t H:i') }}
                @if ($dateFrom || $dateTo)
                    • Period: <strong class="text-slate-700">{{ $dateFrom ?: 'Beginning' }}</strong> to <strong class="text-slate-700">{{ $dateTo ?: 'Present' }}</strong>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 print:hidden">
            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-white">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Print / PDF</span>
            </button>

            <a href="{{ $this->exportUrl }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-[#073B65] px-4 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-[#052e50]">
                <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    <!-- Report Parameters & Quick Presets (Hidden when printing) -->
    <div class="space-y-4 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs print:hidden">
        <!-- Module Switcher + Date Presets -->
        <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                <button type="button" wire:click="$set('reportType', 'complaints')"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-bold transition {{ $reportType === 'complaints' ? 'bg-[#073B65] text-white shadow-2xs' : 'text-slate-600 hover:text-[#073B65]' }}">
                    Complaints Report
                </button>
                <button type="button" wire:click="$set('reportType', 'feedback')"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-bold transition {{ $reportType === 'feedback' ? 'bg-[#073B65] text-white shadow-2xs' : 'text-slate-600 hover:text-[#073B65]' }}">
                    Feedback Report
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="mr-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Range:</span>
                <button type="button" wire:click="applyPreset('today')"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600 hover:border-[#019ed5] hover:text-[#073B65]">Today</button>
                <button type="button" wire:click="applyPreset('7days')"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600 hover:border-[#019ed5] hover:text-[#073B65]">7 Days</button>
                <button type="button" wire:click="applyPreset('30days')"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600 hover:border-[#019ed5] hover:text-[#073B65]">30 Days</button>
                <button type="button" wire:click="applyPreset('month')"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600 hover:border-[#019ed5] hover:text-[#073B65]">This Month</button>
                <button type="button" wire:click="applyPreset('year')"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600 hover:border-[#019ed5] hover:text-[#073B65]">This Year</button>
                <button type="button" wire:click="applyPreset('all')"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600 hover:border-[#019ed5] hover:text-[#073B65]">All Time</button>
            </div>
        </div>

        <!-- Custom Dates & Dimension Filters -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div>
                <label for="dateFrom" class="block text-[11px] font-bold text-slate-500">From Date</label>
                <input id="dateFrom" type="date" wire:model.live="dateFrom"
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-sky-100" />
            </div>

            <div>
                <label for="dateTo" class="block text-[11px] font-bold text-slate-500">To Date</label>
                <input id="dateTo" type="date" wire:model.live="dateTo"
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-sky-100" />
            </div>

            <div>
                <label for="repStatus" class="block text-[11px] font-bold text-slate-500">Status</label>
                <select id="repStatus" wire:model.live="status"
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-sky-100">
                    <option value="">All Statuses</option>
                    @if ($reportType === 'feedback')
                        <option value="new">New</option>
                        <option value="reviewed">Reviewed</option>
                        <option value="archived">Archived</option>
                    @else
                        <option value="submitted">Submitted</option>
                        <option value="under_review">Under Review</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    @endif
                </select>
            </div>

            <div>
                <label for="repCategory" class="block text-[11px] font-bold text-slate-500">
                    {{ $reportType === 'feedback' ? 'Feedback Type' : 'Category' }}
                </label>
                <select id="repCategory" wire:model.live="category"
                    class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-sky-100">
                    <option value="">All</option>
                    @foreach ($reportType === 'feedback' ? $this->feedbackTypes : $this->complaintCategories as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if ($reportType === 'feedback')
                <div>
                    <label for="repRating" class="block text-[11px] font-bold text-slate-500">Star Rating</label>
                    <select id="repRating" wire:model.live="rating"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-sky-100">
                        <option value="">All Ratings</option>
                        <option value="5">5 Stars</option>
                        <option value="4">4 Stars</option>
                        <option value="3">3 Stars</option>
                        <option value="2">2 Stars</option>
                        <option value="1">1 Star</option>
                    </select>
                </div>
            @else
                <div class="hidden lg:block"></div>
            @endif

            <div class="flex items-end">
                <button type="button" wire:click="resetFilters"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-100">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Filtered Summary Strip -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $this->summary['primary_label'] }}</p>
            <p class="mt-1 text-2xl font-extrabold text-[#073B65]">{{ number_format($this->summary['primary_value']) }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $this->summary['secondary_label'] }}</p>
            <p class="mt-1 text-2xl font-extrabold text-amber-600">{{ number_format($this->summary['secondary_value']) }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $this->summary['tertiary_label'] }}</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-600">{{ number_format($this->summary['tertiary_value']) }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $this->summary['quaternary_label'] }}</p>
            <p class="mt-1 text-2xl font-extrabold text-[#019ed5]">{{ $this->summary['quaternary_value'] }}</p>
        </div>
    </div>

    <!-- Report Preview Table -->
    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
        <div class="overflow-x-auto">
            @if ($reportType === 'feedback')
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Reference</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Rating</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Message</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($this->rows as $item)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-mono font-extrabold text-[#073B65]">{{ $item->reference_number }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $item->created_at->format('Y-m-d') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">{{ $this->feedbackTypes[$item->feedback_type] ?? $item->feedback_type }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-bold text-amber-500">{{ $item->rating ? $item->rating . '/5 ★' : '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold uppercase text-slate-600">{{ $item->status }}</td>
                                <td class="max-w-md px-4 py-3 text-slate-700">{{ \Illuminate\Support\Str::limit($item->message, 120) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">No feedback records match the selected report criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Reference</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Subject</th>
                            <th class="px-4 py-3">Resolution Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($this->rows as $complaint)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-mono font-extrabold text-[#073B65]">{{ $complaint->reference_number }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $complaint->created_at->format('Y-m-d') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">{{ $this->complaintCategories[$complaint->category] ?? $complaint->category }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold uppercase text-slate-600">{{ str_replace('_', ' ', $complaint->status) }}</td>
                                <td class="max-w-xs px-4 py-3 font-bold text-slate-800">{{ \Illuminate\Support\Str::limit($complaint->subject, 80) }}</td>
                                <td class="max-w-xs px-4 py-3 text-slate-600">{{ $complaint->resolution_notes ? \Illuminate\Support\Str::limit($complaint->resolution_notes, 90) : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">No complaint records match the selected report criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if ($this->rows->hasPages())
            <div class="border-t border-slate-100 px-5 py-3 print:hidden">
                {{ $this->rows->links() }}
            </div>
        @endif
    </div>

</div>