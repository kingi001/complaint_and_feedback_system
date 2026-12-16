<?php

use App\Models\Department;
use App\Models\Feedback;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Feedback Inbox — Bandari Maritime Academy')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $typeFilter = '';

    #[Url]
    public string $ratingFilter = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $departmentFilter = '';

    // Slide-Over Feedback Inspector State
    public ?int $selectedFeedbackId = null;
    public string $editStatus = 'new';
    public string $adminNotes = '';
    public ?string $savedNotice = null;

    public function mount(): void
    {
        $this->authorize('feedback.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRatingFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'typeFilter', 'ratingFilter', 'statusFilter', 'departmentFilter']);
        $this->resetPage();
    }

    #[Computed]
    public function canViewAllFeedback(): bool
    {
        return Auth::user()?->can('feedback.view-all')??false;
    }

    #[Computed]
    public function canInspectFeedback(): bool
    {
        return Auth::user()?->can('feedback.inspect')??false;
    }

    #[Computed]
    public function canUpdateStatus(): bool
    {
        return Auth::user()->can('feedback.update-status') ?? false;
    }

    #[Computed]
    public function departments()
    {
        return Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

   protected function scopedFeedbackQuery()
    {
        return Feedback::query()->visibleTo(Auth::user());
    }

    #[Computed]
    public function feedbackItems()
    {
        return $this->scopedFeedbackQuery()
            ->with('departmentRelation')
            ->when(filled($this->search), function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('reference_number', 'like', $term)
                        ->orWhere('subject', 'like', $term)
                        ->orWhere('message', 'like', $term)
                        ->orWhere('department', 'like', $term)
                        ->orWhere('submitter_name', 'like', $term)
                        ->orWhere('submitter_email', 'like', $term);
                });
            })
            ->when(filled($this->typeFilter), fn ($q) => $q->where('feedback_type', $this->typeFilter))
            ->when(filled($this->ratingFilter), fn ($q) => $q->where('rating', (int) $this->ratingFilter))
            ->when(filled($this->statusFilter), fn ($q) => $q->where('status', $this->statusFilter))
            ->when(
                $this->canViewAllFeedback && filled($this->departmentFilter),
                function ($q) {
                    if ($this->departmentFilter === 'unassigned') {
                        $q->whereNull('department_id')
                            ->where(function ($sub) {
                                $sub->whereNull('department')->orWhere('department', '');
                            });
                    } else {
                        $deptId = (int) $this->departmentFilter;
                        $deptName = Department::find($deptId)?->name;

                        $q->where(function ($sub) use ($deptId, $deptName) {
                            $sub->where('department_id', $deptId);
                            if (filled($deptName)) {
                                $sub->orWhere('department', $deptName);
                            }
                        });
                    }
                }
            )
            ->latest()
            ->paginate(12);
    }

    #[Computed]
    public function selectedFeedback(): ?Feedback
    {
        if (! $this->selectedFeedbackId || ! Auth::user()) {
            return null;
        }

        return $this->scopedFeedbackQuery()->find($this->selectedFeedbackId);
    }

    public function openFeedback(int $id): void
    {
        $this->authorize('feedback.inspect');

        $feedback = $this->scopedFeedbackQuery()->findOrFail($id);

        $this->selectedFeedbackId = $feedback->id;
        $this->editStatus = $feedback->status;
        $this->adminNotes = $feedback->admin_notes ?? '';
        $this->savedNotice = null;
        $this->resetValidation();
    }

    public function closeInspector(): void
    {
        $this->reset(['selectedFeedbackId', 'editStatus', 'adminNotes', 'savedNotice']);
        $this->resetValidation();
    }

    public function quickMarkReviewed(int $id): void
    {
        $this->authorize('feedback.update-status');

        $feedback = $this->scopedFeedbackQuery()->findOrFail($id);
        $feedback->update(['status' => 'reviewed']);

        unset($this->feedbackItems, $this->selectedFeedback);
    }

    public function saveReview(): void
    {
        $this->authorize('feedback.update-status');

        if (! $this->selectedFeedbackId) {
            return;
        }

        $validated = $this->validate([
            'editStatus' => ['required', 'string', 'in:new,reviewed,archived'],
            'adminNotes' => ['nullable', 'string', 'max:4000'],
        ]);

        $feedback = $this->scopedFeedbackQuery()->findOrFail($this->selectedFeedbackId);
        $feedback->update([
            'status'      => $validated['editStatus'],
            'admin_notes' => filled(trim($validated['adminNotes'] ?? ''))
                ? trim($validated['adminNotes'])
                : null,
        ]);

        unset($this->feedbackItems, $this->selectedFeedback);
        $this->savedNotice = 'Feedback review status and internal notes saved.';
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

    public function getTypeBadge(string $type): array
    {
        return match ($type) {
            'suggestion'         => ['label' => 'Suggestion',  'classes' => 'bg-sky-50 text-[#075985] ring-sky-200'],
            'compliment'         => ['label' => 'Compliment',  'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
            'service_experience' => ['label' => 'Rating',      'classes' => 'bg-amber-50 text-amber-800 ring-amber-200'],
            default              => ['label' => 'Comment',     'classes' => 'bg-slate-100 text-slate-700 ring-slate-200'],
        };
    }

    public function getStatusBadge(string $status): array
    {
        return match ($status) {
            'new'      => ['label' => 'New',      'classes' => 'bg-sky-100 text-[#075985] ring-sky-200'],
            'reviewed' => ['label' => 'Reviewed', 'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
            'archived' => ['label' => 'Archived', 'classes' => 'bg-slate-100 text-slate-600 ring-slate-300'],
            default    => ['label' => ucfirst($status), 'classes' => 'bg-slate-100 text-slate-700 ring-slate-200'],
        };
    }
};
?>

<div class="mx-auto w-full">
    <header
        class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex w-full items-center justify-between px-4 py-1 sm:px-8 lg:px-10">

            <!-- Logo and branding -->
            <div class="flex min-w-0 items-center gap-4">
                <div
                    class="group relative flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15 transition-all duration-300 hover:scale-105 hover:ring-white/25 sm:h-16 sm:w-16">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105" />
                </div>

                <div class="min-w-0">
                    <h1 class="text-sm font-extrabold leading-tight tracking-wide text-white sm:text-xl md:text-2xl">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-8 rounded-full bg-[#F4C542]"></div>

                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/80 sm:text-xs">
                            Feedback Management Portal
                        </p>
                    </div>

                    <p class="mt-1 hidden text-xs text-sky-100 sm:block">
                        Listening to you. Improving our services.
                    </p>
                </div>
            </div>

            <!-- Right side: Promise & Logout -->
            <div class="hidden items-center gap-3 md:flex">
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

    <!-- Header Bar -->
    <!-- Compact Header Bar -->
    <div
        class="flex flex-col gap-2.5 rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
                @can('dashboard.view')
                <a href="/admin"
                    class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-bold text-[#073B65] transition hover:border-[#019ed5] hover:text-[#019ed5]">
                    &larr; Overview
                </a>
                @endcan
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Community Insights</span>
                @if ($this->canViewAllFeedback)
                <span class="rounded-full bg-[#073B65] px-2 py-0.5 text-[10px] font-bold leading-none text-[#F4C542]">
                    All Departments Access
                </span>
                @else
                @php
                $officerDept = auth()->user()?->departmentRelation?->name ?? auth()->user()?->department;
                @endphp
                <span
                    class="rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-bold leading-none text-[#075985]">
                    {{ $officerDept ? 'Department: '.$officerDept : 'Department Scoped' }}
                </span>
                @endif
            </div>
            <h2 class="mt-1 text-lg font-extrabold leading-tight tracking-tight text-[#073B65] sm:text-xl">
                Feedback &amp; Suggestions Inbox
            </h2>
            <p class="mt-0.5 text-xs leading-snug text-slate-500">
                Review service ratings, compliments, and improvement ideas submitted by cadets, staff, and visitors.
            </p>
        </div>

        @can('complaints.view')
        <a href="/admin/complaints"
            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#073B65] px-3 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-[#052e50]">
            <span>Complaints Register</span>
            <span>&rarr;</span>
        </a>
        @endcan
    </div>

    <!-- Compact Search & Filter Bar -->
    <div class="rounded-xl border border-slate-200/90 bg-white px-3.5 py-2.5 shadow-2xs sm:px-4">
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
            <!-- Search -->
            <div class="{{ $this->canViewAllFeedback ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                <label for="fbSearch" class="sr-only">Search feedback</label>
                <div class="relative">
                    <input id="fbSearch" type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Search reference, message, department..."
                        class="block w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100" />
                    <svg class="pointer-events-none absolute left-2.5 top-2 h-3.5 w-3.5 text-slate-400" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <!-- Type Filter -->
            <div class="{{ $this->canViewAllFeedback ? 'sm:col-span-2' : 'sm:col-span-3' }}">
                <label for="typeFilter" class="sr-only">Filter by type</label>
                <select id="typeFilter" wire:model.live="typeFilter"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">All Feedback Types</option>
                    @foreach ($this->feedbackTypes as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Rating Filter -->
            <div class="sm:col-span-2">
                <label for="ratingFilter" class="sr-only">Filter by rating</label>
                <select id="ratingFilter" wire:model.live="ratingFilter"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">All Ratings</option>
                    <option value="5">5 Stars ★★★★★</option>
                    <option value="4">4 Stars ★★★★</option>
                    <option value="3">3 Stars ★★★</option>
                    <option value="2">2 Stars ★★</option>
                    <option value="1">1 Star ★</option>
                </select>
            </div>

            <!-- Status Filter -->
            <div class="sm:col-span-2">
                <label for="fbStatusFilter" class="sr-only">Filter by status</label>
                <select id="fbStatusFilter" wire:model.live="statusFilter"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">All Statuses</option>
                    <option value="new">New</option>
                    <option value="reviewed">Reviewed</option>
                    <option value="archived">Archived</option>
                </select>
            </div>

            <!-- Department Filter (feedback.view-all only) -->
            @if ($this->canViewAllFeedback)
            <div class="sm:col-span-2">
                <label for="fbDepartmentFilter" class="sr-only">Filter by department</label>
                <select id="fbDepartmentFilter" wire:model.live="departmentFilter"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">All Departments</option>
                    @foreach ($this->departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                    <option value="unassigned">Unassigned</option>
                </select>
            </div>
            @endif

            <!-- Reset -->
            <div class="sm:col-span-1">
                <button type="button" wire:click="resetFilters"
                    class="inline-flex h-full w-full cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:border-[#019ed5] hover:bg-slate-100 hover:text-[#073B65]">
                    Reset
                </button>
            </div>
        </div>
    </div>

    @php
    $canShowActionColumn = $this->canInspectFeedback || $this->canUpdateStatus;
    @endphp

    <!-- Feedback Table -->
    <!-- Feedback Table Card -->
    <div class="rounded-xl border border-slate-200/90 bg-white p-3 shadow-2xs sm:p-4">
        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/90 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="w-10 py-2 pl-3.5 pr-2 text-right">#</th>
                            <th class="px-3.5 py-2">Reference &amp; Type</th>
                            <th class="px-3.5 py-2">Feedback Message</th>
                            <th class="px-3.5 py-2">Rating</th>
                            <th class="px-3.5 py-2">Submitter</th>
                            <th class="px-3.5 py-2">Status</th>
                            @if ($canShowActionColumn)
                            <th class="px-3.5 py-2 text-right">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($this->feedbackItems as $item)
                        @php
                        $typeBadge = $this->getTypeBadge($item->feedback_type);
                        $statusBadge = $this->getStatusBadge($item->status);
                        $rowNumber = method_exists($this->feedbackItems, 'firstItem')
                        ? ($this->feedbackItems->firstItem() ?? 1) + $loop->index
                        : $loop->iteration;
                        @endphp
                        <tr wire:key="feedback-row-{{ $item->id }}"
                            class="transition hover:bg-sky-50/40 {{ $selectedFeedbackId === $item->id ? 'bg-sky-50/70' : '' }}">
                            <td
                                class="whitespace-nowrap py-2 pl-3.5 pr-2 text-right align-top font-mono text-[11px] font-semibold text-slate-400">
                                {{ $rowNumber }}
                            </td>

                            <td class="whitespace-nowrap px-3.5 py-2 align-top">
                                <p class="font-mono text-[11px] font-extrabold leading-tight text-[#073B65]">
                                    {{ $item->reference_number }}
                                </p>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none ring-1 {{ $typeBadge['classes'] }}">
                                        {{ $typeBadge['label'] }}
                                    </span>
                                    <span class="text-[10px] leading-tight text-slate-400">
                                        {{ $item->created_at->format('M d, Y') }}
                                    </span>
                                </div>
                            </td>

                            <td class="max-w-md px-3.5 py-2 align-top">
                                @if ($item->subject)
                                <p class="truncate font-bold leading-tight text-slate-800">{{ $item->subject }}</p>
                                @endif
                                <p class="mt-0.5 line-clamp-2 text-[11px] leading-snug text-slate-600">
                                    {{ $item->message }}
                                </p>
                                @if ($item->department)
                                <p class="mt-0.5 text-[10px] font-semibold leading-tight text-slate-400">
                                    Area: {{ $item->department }}
                                </p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3.5 py-2 align-top">
                                @if ($item->rating)
                                <span class="text-[11px] font-extrabold leading-tight text-amber-500">
                                    {{ str_repeat('★', $item->rating) }}<span class="text-slate-200">{{ str_repeat('★',
                                        5 -
                                        $item->rating) }}</span>
                                </span>
                                <p class="text-[10px] leading-tight text-slate-400">{{ $item->rating }} / 5</p>
                                @else
                                <span class="text-[11px] text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3.5 py-2 align-top text-[11px]">
                                @if ($item->is_anonymous)
                                <span
                                    class="inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                    Anonymous
                                </span>
                                @else
                                <p class="font-bold leading-tight text-slate-700">{{ $item->submitter_name }}</p>
                                <p class="text-[10px] leading-tight text-slate-400">{{ $item->submitter_email }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3.5 py-2 align-top">
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold leading-none ring-1 {{ $statusBadge['classes'] }}">
                                    {{ $statusBadge['label'] }}
                                </span>
                            </td>

                            @if ($canShowActionColumn)
                            <td class="whitespace-nowrap px-3.5 py-2 text-right align-top">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($item->status === 'new')
                                    @can('feedback.update-status')
                                    <button type="button" wire:click="quickMarkReviewed({{ $item->id }})"
                                        class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-bold text-[#019ed5] transition hover:border-[#019ed5]">
                                        Mark Reviewed
                                    </button>
                                    @endcan
                                    @endif

                                    @can('feedback.inspect')
                                    <button type="button" wire:click="openFeedback({{ $item->id }})"
                                        class="cursor-pointer rounded-lg bg-[#073B65] px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-[#052e50]">
                                        Inspect
                                    </button>
                                    @endcan
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $canShowActionColumn ? 7 : 6 }}" class="px-4 py-8 text-center">
                                <p class="text-xs font-bold text-[#073B65]">No feedback entries match your filters</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Try clearing your search or resetting the
                                    filters above.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->feedbackItems->hasPages())
            <div class="border-t border-slate-100 bg-slate-50/40 px-3.5 py-2.5">
                {{ $this->feedbackItems->links() }}
            </div>
            @endif
        </div>
    </div>
    <!-- ========================================================= -->
    <!-- SLIDE-OVER FEEDBACK INSPECTOR                             -->
    <!-- ========================================================= -->
    @if ($this->selectedFeedback && $this->canInspectFeedback)
    @php
    $fb = $this->selectedFeedback;
    @endphp

    <div class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="fb-inspector-title" role="dialog"
        aria-modal="true">
        <div wire:click="closeInspector" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity">
        </div>

        <div class="fixed inset-y-0 right-0 flex max-w-full pl-6 sm:pl-10">
            <div class="w-screen max-w-xl overflow-y-auto bg-white shadow-2xl">
                <!-- Sticky Inspector Header -->
                <div
                    class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white/95 px-4 py-2.5 backdrop-blur-md sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-widest text-[#019ed5]">
                                Feedback Entry
                            </p>
                            <h3 id="fb-inspector-title"
                                class="font-mono text-base font-extrabold leading-tight text-[#073B65]">
                                {{ $fb->reference_number }}
                            </h3>
                        </div>

                        @if ($fb->rating)
                        <span
                            class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-extrabold leading-none text-amber-600 ring-1 ring-amber-200/80">
                            {{ str_repeat('★', $fb->rating) }} {{ $fb->rating }}/5
                        </span>
                        @endif
                    </div>

                    <button type="button" wire:click="closeInspector"
                        class="cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-bold text-slate-600 transition hover:border-[#019ed5] hover:bg-slate-100 hover:text-[#073B65]">
                        Close &times;
                    </button>
                </div>

                <div class="space-y-3.5 p-4 sm:p-5">
                    @if ($savedNotice)
                    <div
                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800">
                        {{ $savedNotice }}
                    </div>
                    @endif

                    <!-- Submitter Summary -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0 truncate">
                                <span class="text-slate-400">From:</span>
                                <span class="font-bold text-slate-800">
                                    {{ $fb->is_anonymous ? 'Anonymous Submitter' : $fb->submitter_name }}
                                </span>
                                @if (! $fb->is_anonymous && $fb->submitter_email)
                                <span class="text-slate-500">({{ $fb->submitter_email }})</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500">
                            <span>Type: <strong class="text-slate-700">{{ $this->feedbackTypes[$fb->feedback_type] ??
                                    $fb->feedback_type }}</strong></span>
                            @if ($fb->department)
                            <span>&bull; Area: <strong class="text-slate-700">{{ $fb->department }}</strong></span>
                            @endif
                            @if ($fb->role_type)
                            <span>&bull; Role: <strong class="text-slate-700">{{ ucfirst(str_replace('_', ' ',
                                    $fb->role_type)) }}</strong></span>
                            @endif
                        </div>
                    </div>

                    <!-- Full Feedback Message -->
                    <div class="rounded-xl border border-slate-200/80 bg-white px-3.5 py-3">
                        @if ($fb->subject)
                        <h4 class="text-sm font-extrabold leading-snug text-[#073B65]">
                            {{ $fb->subject }}
                        </h4>
                        @endif

                        <p
                            class="{{ $fb->subject ? 'mt-1.5' : '' }} whitespace-pre-line text-xs leading-relaxed text-slate-700">
                            {{ $fb->message }}
                        </p>
                    </div>

                    <!-- Internal Review & Notes Form (feedback.update-status only) -->
                    @can('feedback.update-status')
                    <form wire:submit="saveReview"
                        class="space-y-2.5 rounded-xl border border-sky-200 bg-sky-50/40 px-3.5 py-3">
                        <h4 class="text-[10px] font-extrabold uppercase tracking-wider text-[#073B65]">
                            Review Status &amp; Internal Notes
                        </h4>

                        <div>
                            <label for="fbEditStatus" class="block text-xs font-bold text-[#073B65]">
                                Inbox Status
                            </label>
                            <select id="fbEditStatus" wire:model="editStatus"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                                <option value="new">New (Unread)</option>
                                <option value="reviewed">Reviewed</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>

                        <div>
                            <label for="adminNotes" class="block text-xs font-bold text-[#073B65]">
                                Internal Administrative Notes
                                <span class="font-normal text-slate-500">(Staff-only record)</span>
                            </label>
                            <textarea id="adminNotes" rows="3" wire:model="adminNotes"
                                placeholder="Record actions taken, department forwarded to, or follow-up notes..."
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-0.5">
                            <button type="button" wire:click="closeInspector"
                                class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                Cancel
                            </button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveReview"
                                class="cursor-pointer rounded-lg bg-[#073B65] px-4 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-[#052e50] disabled:opacity-60">
                                <span wire:loading.remove wire:target="saveReview">Save Review</span>
                                <span wire:loading wire:target="saveReview">Saving...</span>
                            </button>
                        </div>
                    </form>
                    @else
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">
                        You have read-only inspection access to this entry. Updating review status or notes requires the
                        <code class="font-mono font-semibold text-slate-700">feedback.update-status</code> permission.
                    </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
    @endif

</div>