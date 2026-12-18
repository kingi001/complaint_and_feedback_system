<?php

use App\Models\Complaint;
use App\Models\Feedback;
use Illuminate\Support\Facades\Auth;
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
        $this->authorize('reports.view');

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

    #[Computed]
    public function canGenerateReports(): bool
    {
        return (bool) Auth::user()?->can('reports.generate');
    }

    #[Computed]
    public function canExportReports(): bool
    {
        return (bool) Auth::user()?->can('reports.export');
    }

    public function applyPreset(string $preset): void
    {
        $this->authorize('reports.generate');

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
        $this->authorize('reports.generate');

        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
        $this->reset(['status', 'category', 'rating']);
        $this->resetPage();
    }

    protected function filteredComplaintQuery()
    {
        $user = Auth::user();

        return Complaint::query()
            ->when($user, fn ($q) => $q->visibleTo($user))
            ->when(filled($this->dateFrom), fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when(filled($this->dateTo), fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when(filled($this->status), fn ($q) => $q->where('status', $this->status))
            ->when(filled($this->category), fn ($q) => $q->where('category', $this->category));
    }

    protected function filteredFeedbackQuery()
    {
        $user = Auth::user();
        $query = Feedback::query();

        if ($user && ! $user->can('feedback.view-all')) {
            if (method_exists(Feedback::class, 'scopeVisibleTo')) {
                $query->visibleTo($user);
            } else {
                $query->where('department_id', $user->department_id);
            }
        }

        return $query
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
            $counts = $this->filteredFeedbackQuery()
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
                    SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed_count,
                    AVG(rating) as avg_rating
                ")
                ->first();

            $total = (int) ($counts?->total ?? 0);
            $newCount = (int) ($counts?->new_count ?? 0);
            $reviewedCount = (int) ($counts?->reviewed_count ?? 0);
            $avgRating = $counts?->avg_rating;

            return [
                'primary_label'    => 'Matching Feedback',
                'primary_value'    => $total,
                'secondary_label'  => 'New / Unread',
                'secondary_value'  => $newCount,
                'tertiary_label'   => 'Reviewed',
                'tertiary_value'   => $reviewedCount,
                'quaternary_label' => 'Average Rating',
                'quaternary_value' => $avgRating !== null ? number_format((float) $avgRating, 1) . ' / 5' : 'N/A',
            ];
        }

        $counts = $this->filteredComplaintQuery()
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status IN ('submitted', 'under_review', 'in_progress') THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved_count
            ")
            ->first();

        $total = (int) ($counts?->total ?? 0);
        $openCount = (int) ($counts?->open_count ?? 0);
        $resolvedCount = (int) ($counts?->resolved_count ?? 0);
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
                ->with('departmentRelation')
                ->latest()
                ->paginate(15);
        }

        return $this->filteredComplaintQuery()
            ->with('departmentRelation')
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

<div class="min-h-screen w-full bg-gradient-to-b from-slate-100/80 via-slate-50 to-slate-100/60">
    <!-- Sticky BMA Brand Header -->
    <header
        class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-lg shadow-[#073B65]/15 print:static print:shadow-none">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10 print:hidden">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2 sm:px-8 lg:px-10">
            <!-- Logo and branding -->
            <a href="{{ route('admin.dashboard') }}" wire:navigate
                class="group flex min-w-0 items-center gap-3.5 sm:gap-4">
                <div
                    class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15 transition-all duration-300 group-hover:scale-105 group-hover:ring-white/30 sm:h-14 sm:w-14">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105" />
                </div>

                <div class="min-w-0">
                    <h1
                        class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-lg md:text-xl">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-7 shrink-0 rounded-full bg-[#F4C542]"></div>

                        <p
                            class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/85 sm:text-xs">
                            Complaints &amp; Feedback Management Portal
                        </p>
                    </div>

                    <p class="mt-0.5 hidden text-[11px] text-sky-100/90 sm:block">
                        Administration Console &bull; Listening to you. Improving our services.
                    </p>
                </div>
            </a>

            <!-- Right side: Promise & Logout -->
            <div class="flex shrink-0 items-center gap-2.5 print:hidden">
                <div
                    class="hidden items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 backdrop-blur-sm transition hover:bg-white/15 lg:flex">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#019ed5]/25 ring-1 ring-white/20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-[#F4C542]" fill="none"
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

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="group inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-3.5 py-2 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-200 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60 sm:px-4">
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

        <!-- Subtle Accent Line -->
        <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>
    </header>

    <!-- Main Report Container -->
    <main
        class="mx-auto max-w-7xl space-y-3.5 px-4 py-4 sm:px-6 lg:px-8 print:max-w-none print:space-y-3 print:px-0 print:py-2">

        <!-- Header & Export Actions Card -->
        <div
            class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-2xs print:rounded-none print:border-slate-300 print:shadow-none">
            <div class="flex flex-col gap-2.5 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5 print:hidden">
                        @can('dashboard.view')
                        <a href="/admin" wire:navigate
                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-white hover:text-[#019ed5]">
                            <svg class="h-3 w-3 text-[#019ed5]" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Overview</span>
                        </a>
                        @endcan

                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-sky-50/90 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider leading-none text-[#075985]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                            Analytics &amp; Exports
                        </span>
                    </div>

                    <h2 class="mt-1 text-lg font-extrabold leading-tight tracking-tight text-[#073B65] sm:text-xl">
                        Bandari Maritime Academy &mdash; {{ $reportType === 'feedback' ? 'Feedback' : 'Complaints' }}
                        Report
                    </h2>

                    <p class="mt-0.5 text-[11px] leading-snug text-slate-500">
                        Generated {{ now()->format('M d, Y \a\t H:i') }}
                        @if ($dateFrom || $dateTo)
                        &bull; Period: <strong class="font-bold text-slate-700">{{ $dateFrom ?: 'Beginning' }}</strong>
                        to <strong class="font-bold text-slate-700">{{ $dateTo ?: 'Present' }}</strong>
                        @endif
                    </p>
                </div>

                @can('reports.export')
                <div class="flex shrink-0 flex-wrap items-center gap-2 print:hidden">
                    <button type="button" onclick="window.print()"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-1.5 text-xs font-bold text-[#073B65] shadow-2xs transition-colors hover:border-[#019ed5] hover:bg-white focus:outline-none focus:ring-2 focus:ring-[#019ed5]/15">
                        <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Print / PDF</span>
                    </button>

                    <a href="{{ $this->exportUrl }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-3 py-1.5 text-xs font-bold text-white shadow-xs transition-colors hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#019ed5]/20">
                        <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Export CSV</span>
                    </a>
                </div>
                @endcan
            </div>
        </div>

        <!-- Report Parameters & Quick Presets -->
        @can('reports.generate')
        <div
            class="space-y-2.5 overflow-hidden rounded-xl border border-slate-200/80 bg-white px-4 py-3 shadow-2xs sm:px-5 print:hidden">
            <!-- Module Switcher + Date Presets -->
            <div
                class="flex flex-col gap-2 border-b border-slate-100 pb-2.5 lg:flex-row lg:items-center lg:justify-between">
                <div class="inline-flex w-fit rounded-lg border border-slate-200/90 bg-slate-100/80 p-0.5">
                    @can('complaints.view')
                    <button type="button" wire:click="$set('reportType', 'complaints')"
                        class="cursor-pointer rounded-md px-3 py-1 text-xs font-bold transition-all duration-150 {{ $reportType === 'complaints' ? 'bg-[#073B65] text-white shadow-xs' : 'text-slate-600 hover:text-[#073B65]' }}">
                        Complaints Report
                    </button>
                    @endcan
                    @can('feedback.view')
                    <button type="button" wire:click="$set('reportType', 'feedback')"
                        class="cursor-pointer rounded-md px-3 py-1 text-xs font-bold transition-all duration-150 {{ $reportType === 'feedback' ? 'bg-[#073B65] text-white shadow-xs' : 'text-slate-600 hover:text-[#073B65]' }}">
                        Feedback Report
                    </button>
                    @endcan
                </div>

                <div class="flex flex-wrap items-center gap-1 text-[11px]">
                    <span class="mr-0.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Range:</span>
                    @foreach ([
                    'today' => 'Today',
                    '7days' => '7 Days',
                    '30days' => '30 Days',
                    'month' => 'This Month',
                    'year' => 'This Year',
                    'all' => 'All Time',
                    ] as $presetKey => $presetLabel)
                    <button type="button" wire:click="applyPreset('{{ $presetKey }}')"
                        class="cursor-pointer rounded-md border border-slate-200 bg-slate-50/80 px-2 py-1 font-semibold text-slate-600 transition hover:border-[#019ed5] hover:bg-sky-50/60 hover:text-[#073B65]">
                        {{ $presetLabel }}
                    </button>
                    @endforeach
                </div>
            </div>

            <!-- Custom Dates & Dimension Filters -->
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-6">
                <div>
                    <label for="dateFrom"
                        class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">From Date</label>
                    <input id="dateFrom" type="date" wire:model.live="dateFrom"
                        class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800 shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-[#019ed5]/15" />
                </div>

                <div>
                    <label for="dateTo" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">To
                        Date</label>
                    <input id="dateTo" type="date" wire:model.live="dateTo"
                        class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800 shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-[#019ed5]/15" />
                </div>

                <div>
                    <label for="repStatus"
                        class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Status</label>
                    <select id="repStatus" wire:model.live="status"
                        class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-[#019ed5]/15">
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
                    <label for="repCategory"
                        class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        {{ $reportType === 'feedback' ? 'Feedback Type' : 'Category' }}
                    </label>
                    <select id="repCategory" wire:model.live="category"
                        class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-[#019ed5]/15">
                        <option value="">All</option>
                        @foreach ($reportType === 'feedback' ? $this->feedbackTypes : $this->complaintCategories as $key
                        => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($reportType === 'feedback')
                <div>
                    <label for="repRating"
                        class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Star Rating</label>
                    <select id="repRating" wire:model.live="rating"
                        class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-[#019ed5]/15">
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
                        class="w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                        Reset Filters
                    </button>
                </div>
            </div>
        </div>
        @endcan

        <!-- Filtered Summary Strip -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div
                class="rounded-xl border border-slate-200/80 bg-white px-4 py-2.5 shadow-2xs print:rounded-lg print:p-2.5 print:shadow-none">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{
                    $this->summary['primary_label'] }}</p>
                <p class="mt-0.5 text-xl font-extrabold leading-tight tracking-tight text-[#073B65] sm:text-2xl">{{
                    number_format($this->summary['primary_value']) }}</p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white px-4 py-2.5 shadow-2xs print:rounded-lg print:p-2.5 print:shadow-none">
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">{{
                    $this->summary['secondary_label'] }}</p>
                <p class="mt-0.5 text-xl font-extrabold leading-tight tracking-tight text-amber-600 sm:text-2xl">{{
                    number_format($this->summary['secondary_value']) }}</p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white px-4 py-2.5 shadow-2xs print:rounded-lg print:p-2.5 print:shadow-none">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">{{
                    $this->summary['tertiary_label'] }}</p>
                <p class="mt-0.5 text-xl font-extrabold leading-tight tracking-tight text-emerald-600 sm:text-2xl">{{
                    number_format($this->summary['tertiary_value']) }}</p>
            </div>

            <div
                class="rounded-xl border border-slate-200/80 bg-white px-4 py-2.5 shadow-2xs print:rounded-lg print:p-2.5 print:shadow-none">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#019ed5]">{{
                    $this->summary['quaternary_label'] }}</p>
                <p class="mt-0.5 text-xl font-extrabold leading-tight tracking-tight text-[#019ed5] sm:text-2xl">{{
                    $this->summary['quaternary_value'] }}</p>
            </div>
        </div>

        <!-- Report Preview Table Card -->
        <div
            class="relative overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-2xs print:rounded-none print:border-slate-300 print:shadow-none">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-2 sm:px-5">
                <div class="flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#073B65]"></span>
                    <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-[#073B65]">
                        {{ $reportType === 'feedback' ? 'Feedback Records Preview' : 'Complaints Records Preview' }}
                    </h3>
                </div>

                <div wire:loading.flex
                    class="items-center gap-1.5 text-[11px] font-semibold text-[#019ed5] print:hidden">
                    <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span>Updating results...</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                @if ($reportType === 'feedback')
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/60 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3.5 py-2 sm:px-4">Reference</th>
                            <th class="px-3 py-2">Date</th>
                            <th class="px-3 py-2">Type</th>
                            <th class="px-3 py-2">Rating</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3.5 py-2 sm:px-4">Message</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($this->rows as $item)
                        <tr class="transition-colors duration-150 hover:bg-sky-50/50">
                            <td
                                class="whitespace-nowrap px-3.5 py-2 font-mono text-[11px] font-extrabold text-[#073B65] sm:px-4">
                                {{ $item->reference_number }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-[11px] font-medium text-slate-500">{{
                                $item->created_at->format('Y-m-d') }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-[11px] font-semibold text-slate-700">{{
                                $this->feedbackTypes[$item->feedback_type] ?? $item->feedback_type }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-[11px] font-bold text-amber-500">{{
                                $item->rating ? $item->rating . '/5 ★' : '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-2">
                                <span
                                    class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide leading-none text-slate-700">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="max-w-md px-3.5 py-2 text-[11px] leading-snug text-slate-700 sm:px-4">{{
                                \Illuminate\Support\Str::limit($item->message, 120) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-xs font-medium text-slate-500">
                                No feedback records match the selected report criteria.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                @else
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/60 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3.5 py-2 sm:px-4">Reference</th>
                            <th class="px-3 py-2">Date</th>
                            <th class="px-3 py-2">Category</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Subject</th>
                            <th class="px-3.5 py-2 sm:px-4">Resolution Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($this->rows as $complaint)
                        <tr class="transition-colors duration-150 hover:bg-sky-50/50">
                            <td
                                class="whitespace-nowrap px-3.5 py-2 font-mono text-[11px] font-extrabold text-[#073B65] sm:px-4">
                                {{ $complaint->reference_number }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-[11px] font-medium text-slate-500">{{
                                $complaint->created_at->format('Y-m-d') }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-[11px] font-semibold text-slate-700">{{
                                $this->complaintCategories[$complaint->category] ?? $complaint->category }}</td>
                            <td class="whitespace-nowrap px-3 py-2">
                                <span
                                    class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide leading-none text-slate-700">
                                    {{ str_replace('_', ' ', $complaint->status) }}
                                </span>
                            </td>
                            <td class="max-w-xs px-3 py-2 text-[11px] font-bold leading-snug text-slate-800">{{
                                \Illuminate\Support\Str::limit($complaint->subject, 80) }}</td>
                            <td class="max-w-xs px-3.5 py-2 text-[11px] leading-snug text-slate-600 sm:px-4">{{
                                $complaint->resolution_notes ?
                                \Illuminate\Support\Str::limit($complaint->resolution_notes, 90) : '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-xs font-medium text-slate-500">
                                No complaint records match the selected report criteria.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                @endif
            </div>

            @if ($this->rows->hasPages())
            <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 sm:px-5 print:hidden">
                {{ $this->rows->links() }}
            </div>
            @endif
        </div>
    </main>
</div>