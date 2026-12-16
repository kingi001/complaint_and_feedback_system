<?php

use App\Mail\ComplaintStatusMail;
use App\Models\Complaint;
use App\Models\Department;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Manage Complaints — Bandari Maritime Academy')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $categoryFilter = '';

    #[Url]
    public string $departmentFilter = '';

    // Slide-Over Case Inspector State
    public ?int $selectedComplaintId = null;
    public string $editStatus = 'submitted';
    public string $resolutionNotes = '';
    public ?string $savedNotice = null;

    public function mount(): void
    {
        $this->authorize('complaints.view');

        $user = Auth::user();

        if (! $user) {
            return;
        }

        // Auto-open inspector if ?search= matches an exact reference number visible to the user
        if (filled($this->search) && $user->can('complaints.inspect')) {
            $exact = Complaint::query()
                ->visibleTo($user)
                ->whereRaw('UPPER(reference_number) = ?', [strtoupper(trim($this->search))])
                ->first();

            if ($exact) {
                $this->openComplaint($exact->id);
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'categoryFilter', 'departmentFilter']);
        $this->resetPage();
    }

    #[Computed]
    public function canViewAllDepartments(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return $user->can('complaints.view-all')
            || (method_exists($user, 'canViewAllComplaints') && $user->canViewAllComplaints());
    }

    #[Computed]
    public function canInspectComplaints(): bool
    {
        return (bool) Auth::user()?->can('complaints.inspect');
    }

    #[Computed]
    public function canUpdateStatus(): bool
    {
        return (bool) Auth::user()?->can('complaints.update-status');
    }

    #[Computed]
    public function departments()
    {
        return Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function complaints()
    {
        $user = Auth::user();

        return Complaint::query()
            ->visibleTo($user)
            ->with(['attachments', 'departmentRelation'])
            ->withCount('attachments')
            ->when(filled($this->search), function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('reference_number', 'like', $term)
                        ->orWhere('subject', 'like', $term)
                        ->orWhere('submitter_name', 'like', $term)
                        ->orWhere('submitter_email', 'like', $term)
                        ->orWhere('student_or_staff_id', 'like', $term)
                        ->orWhere('department', 'like', $term)
                        ->orWhereHas('departmentRelation', fn ($dq) => $dq->where('name', 'like', $term));
                });
            })
            ->when(filled($this->statusFilter), fn ($q) => $q->where('status', $this->statusFilter))
            ->when(filled($this->categoryFilter), fn ($q) => $q->where('category', $this->categoryFilter))
            ->when(
                $this->canViewAllDepartments && filled($this->departmentFilter),
                function ($q) {
                    if ($this->departmentFilter === 'unassigned') {
                        $q->whereNull('department_id')->where(function ($sub) {
                            $sub->whereNull('department')->orWhere('department', '');
                        });
                    } else {
                        $deptId = (int) $this->departmentFilter;
                        $q->where(function ($sub) use ($deptId) {
                            $sub->where('department_id', $deptId);
                            $deptName = Department::find($deptId)?->name;
                            if ($deptName) {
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
    public function selectedComplaint(): ?Complaint
    {
        if (! $this->selectedComplaintId || ! Auth::user()) {
            return null;
        }

        return Complaint::query()
            ->visibleTo(Auth::user())
            ->with(['attachments', 'departmentRelation'])
            ->find($this->selectedComplaintId);
    }
    public function openComplaint(int $id): void
    {
        $this->authorize('complaints.inspect');

        $complaint = Complaint::query()
            ->visibleTo(Auth::user())
            ->findOrFail($id);

        $this->selectedComplaintId = $complaint->id;
        $this->editStatus = $complaint->status;
        $this->resolutionNotes = $complaint->resolution_notes ?? '';
        $this->savedNotice = null;
        $this->resetValidation();
    }
    public function closeInspector(): void
    {
        $this->reset(['selectedComplaintId', 'editStatus', 'resolutionNotes', 'savedNotice']);
        $this->resetValidation();
    }

    public function saveResolution(): void
    {
        $this->authorize('complaints.update-status');

        if (! $this->selectedComplaintId) {
            return;
        }

        $validated = $this->validate([
            'editStatus'      => ['required', 'string', 'in:submitted,under_review,in_progress,resolved,closed'],
            'resolutionNotes' => ['nullable', 'string', 'max:5000'],
        ]);

        $complaint = Complaint::query()
            ->visibleTo(Auth::user())
            ->findOrFail($this->selectedComplaintId);

        $isClosingOrResolving = in_array($validated['editStatus'], ['resolved', 'closed'], true);
        $resolvedAt = $isClosingOrResolving
            ? ($complaint->resolved_at ?? now())
            : null;

        $complaint->update([
            'status'           => $validated['editStatus'],
            'resolution_notes' => filled(trim($validated['resolutionNotes'] ?? ''))
                ? trim($validated['resolutionNotes'])
                : null,
            'resolved_at'      => $resolvedAt,
        ]);

        $complaint->refresh();

        if (! $complaint->is_anonymous && filled($complaint->submitter_email)) {
            try {
                Mail::to($complaint->submitter_email)->send(
                    new ComplaintStatusMail($complaint, 'updated')
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to send complaint status update email.', [
                    'reference_number' => $complaint->reference_number,
                    'error'            => $e->getMessage(),
                ]);
            }

            session()->flash('status', "Complaint {$complaint->reference_number} updated successfully.");
            $this->selectedComplaintId = null;
        }

        unset($this->complaints, $this->selectedComplaint);
        $this->savedNotice = 'Status and official response saved. Updates are now visible on the public tracking page.';
    }
    public function getCategoriesProperty(): array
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
    public function getStatusesProperty(): array
    {
        return [
            'submitted'    => 'Submitted',
            'under_review' => 'Under Review',
            'in_progress'  => 'In Progress',
            'resolved'     => 'Resolved',
            'closed'       => 'Closed',
        ];
    }
    public function getStatusBadge(string $status): array
    {
        return match ($status) {
            'submitted'    => ['label' => 'Submitted',    'classes' => 'bg-sky-50 text-[#075985] ring-sky-200'],
            'under_review' => ['label' => 'Under Review', 'classes' => 'bg-indigo-50 text-indigo-700 ring-indigo-200'],
            'in_progress'  => ['label' => 'In Progress',  'classes' => 'bg-amber-50 text-amber-800 ring-amber-200'],
            'resolved'     => ['label' => 'Resolved',     'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
            'closed'       => ['label' => 'Closed',       'classes' => 'bg-slate-100 text-slate-700 ring-slate-300'],
            default        => ['label' => ucfirst($status), 'classes' => 'bg-slate-100 text-slate-700 ring-slate-200'],
        };
    }
};
?>
<div class="mx-auto w-full">
    <header
        class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <!-- Decorative background -->
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-48 w-48 rounded-full border-[24px] border-white"></div>
            <div class="absolute -right-5 -bottom-24 h-56 w-56 rounded-full border-[16px] border-white"></div>
        </div>

        <div class="relative mx-auto flex w-full items-center justify-between px-4 py-1.5 sm:px-6 lg:px-8">
            <!-- Logo and branding -->
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="group relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1 shadow-sm shadow-[#04233d]/30 ring-1 ring-white/15 transition-transform duration-200 hover:scale-105 sm:h-11 sm:w-11">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>

                <div class="min-w-0">
                    <h1
                        class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-base md:text-lg">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-0.5 flex items-center gap-1.5">
                        <div class="h-[2px] w-6 rounded-full bg-[#F4C542]"></div>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/85">
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right side: Promise & Logout -->
            <div class="hidden items-center gap-2.5 md:flex">
                <div
                    class="flex items-center gap-2 rounded-lg border border-white/15 bg-white/10 px-2.5 py-1.5 backdrop-blur-sm">
                    <div
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#019ed5]/25 ring-1 ring-white/20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-white" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 10h8M8 14h5m-9 5l3.5-3H17a3 3 0 003-3V6a3 3 0 00-3-3H7a3 3 0 00-3 3v10a3 3 0 001 3z" />
                        </svg>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold leading-tight text-white">Your voice matters</p>
                        <p class="text-[10px] leading-tight text-sky-100">We listen. We act.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="group inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#F4C542]/40 bg-[#04233d]/60 px-3 py-1.5 text-xs font-bold text-white shadow-sm backdrop-blur-sm transition-all duration-150 hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#F4C542]/60">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-3.5 w-3.5 text-[#F4C542] transition-colors group-hover:text-[#073B65]" fill="none"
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
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Case Management</span>
                @if ($this->canViewAllDepartments)
                <span class="rounded-full bg-[#073B65] px-2 py-0.5 text-[10px] font-bold leading-none text-[#F4C542]">
                    All Departments Access
                </span>
                @else
                @php
                $officerDept = auth()->user()?->departmentRelation?->name ?? auth()->user()?->department;
                @endphp
                <span
                    class="rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-bold leading-none text-[#075985]">
                    {{ $officerDept ? 'Department: '.$officerDept : 'No Department Assigned' }}
                </span>
                @endif
            </div>
            <h2 class="mt-1 text-lg font-extrabold leading-tight tracking-tight text-[#073B65] sm:text-xl">
                Complaints Register &amp; Resolution
            </h2>
            <p class="mt-0.5 text-xs leading-snug text-slate-500">
                @if ($this->canViewAllDepartments)
                Filter submitted grievances across all departments, inspect evidence attachments, update progress
                stages, and publish resolution notes.
                @else
                Review and resolve complaints assigned to your department, inspect evidence attachments, and publish
                resolution notes.
                @endif
            </p>
        </div>

        @can('feedback.view')
        <a href="/admin/feedback"
            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-white">
            <span>Feedback Inbox</span>
            <span>&rarr;</span>
        </a>
        @endcan
    </div>

    {{-- Search & Filter Bar --}}
    <div class="rounded-xl border border-slate-200/90 bg-white px-3.5 py-2.5 shadow-2xs sm:px-4">
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
            <!-- Search Input -->
            <div class="{{ $this->canViewAllDepartments ? 'sm:col-span-4' : 'sm:col-span-5' }}">
                <label for="search" class="sr-only">Search complaints</label>
                <div class="relative">
                    <input id="search" type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Search reference (BMA-CMP-...), subject, name, ID..."
                        class="block w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100" />
                    <svg class="pointer-events-none absolute left-2.5 top-2 h-3.5 w-3.5 text-slate-400" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <!-- Status Filter -->
            <div class="{{ $this->canViewAllDepartments ? 'sm:col-span-2' : 'sm:col-span-3' }}">
                <label for="statusFilter" class="sr-only">Filter by status</label>
                <select id="statusFilter" wire:model.live="statusFilter"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">All Statuses</option>
                    @foreach ($this->statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Category Filter -->
            <div class="sm:col-span-3">
                <label for="categoryFilter" class="sr-only">Filter by category</label>
                <select id="categoryFilter" wire:model.live="categoryFilter"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">All Categories</option>
                    @foreach ($this->categories as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Department Filter (complaints.view-all only) -->
            @if ($this->canViewAllDepartments)
            <div class="sm:col-span-2">
                <label for="departmentFilter" class="sr-only">Filter by department</label>
                <select id="departmentFilter" wire:model.live="departmentFilter"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">All Departments</option>
                    @foreach ($this->departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                    <option value="unassigned">Unassigned</option>
                </select>
            </div>
            @endif

            <!-- Reset Button -->
            <div class="sm:col-span-1">
                <button type="button" wire:click="resetFilters"
                    class="inline-flex h-full w-full cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:border-[#019ed5] hover:bg-slate-100 hover:text-[#073B65]">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Complaints Table -->
    <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
        @if (session('status'))
        <div
            class="m-3 mb-0 flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 shadow-2xs">
            <div class="flex items-center gap-1.5">
                <svg class="h-3.5 w-3.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        </div>
        @endif

        <!-- Complaints Table Card -->
        <div class="rounded-xl border border-slate-200/90 bg-white p-3 shadow-2xs sm:p-4">
            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white">
                @if (session('status'))
                <div
                    class="m-2.5 flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 shadow-2xs">
                    <div class="flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead
                            class="bg-slate-50/90 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="w-10 py-2 pl-3.5 pr-2 text-right">#</th>
                                <th class="px-3.5 py-2">Reference &amp; Date</th>
                                <th class="px-3.5 py-2">Subject &amp; Category</th>
                                <th class="px-3.5 py-2">Submitter</th>
                                <th class="px-3.5 py-2">Status</th>
                                @can('complaints.inspect')
                                <th class="px-3.5 py-2 text-right">Action</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($this->complaints as $complaint)
                            @php
                            $badge = $this->getStatusBadge($complaint->status);
                            $deptLabel = $complaint->departmentRelation?->name ?? $complaint->department;
                            $rowNumber = method_exists($this->complaints, 'firstItem')
                            ? ($this->complaints->firstItem() ?? 1) + $loop->index
                            : $loop->iteration;
                            @endphp
                            <tr wire:key="complaint-row-{{ $complaint->id }}"
                                class="transition hover:bg-sky-50/40 {{ $selectedComplaintId === $complaint->id ? 'bg-sky-50/70' : '' }}">
                                <td
                                    class="whitespace-nowrap py-2 pl-3.5 pr-2 text-right align-top font-mono text-[11px] font-semibold text-slate-400">
                                    {{ $rowNumber }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-2 align-top">
                                    <p class="font-mono text-[11px] font-extrabold leading-tight text-[#073B65]">
                                        {{ $complaint->reference_number }}
                                    </p>
                                    <p class="mt-0.5 text-[10px] leading-tight text-slate-400">
                                        {{ $complaint->created_at->format('M d, Y • H:i') }}
                                    </p>
                                </td>

                                <td class="max-w-md px-3.5 py-2 align-top">
                                    <p class="truncate font-bold leading-tight text-slate-800">
                                        {{ $complaint->subject }}
                                    </p>
                                    <div
                                        class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px] leading-none text-slate-500">
                                        <span>{{ $this->categories[$complaint->category] ?? $complaint->category
                                            }}</span>
                                        @if ($deptLabel)
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-[#073B65]">
                                            {{ $deptLabel }}
                                        </span>
                                        @endif
                                        @if ($complaint->attachments_count > 0)
                                        <span class="rounded bg-sky-50 px-1.5 py-0.5 font-bold text-[#075985]">
                                            {{ $complaint->attachments_count }} attachment(s)
                                        </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-2 align-top text-[11px]">
                                    @if ($complaint->is_anonymous)
                                    <span
                                        class="inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                        Anonymous
                                    </span>
                                    @else
                                    <p class="font-bold leading-tight text-slate-700">{{ $complaint->submitter_name }}
                                    </p>
                                    <p class="text-[10px] leading-tight text-slate-400">{{ $complaint->submitter_email
                                        }}</p>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-2 align-top">
                                    <span
                                        class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold leading-none ring-1 {{ $badge['classes'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>

                                @can('complaints.inspect')
                                <td class="whitespace-nowrap px-3.5 py-2 text-right align-top">
                                    <button type="button" wire:click="openComplaint({{ $complaint->id }})"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-[#073B65] px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-[#052e50]">
                                        <span>Inspect &amp; Resolve</span>
                                    </button>
                                </td>
                                @endcan
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ $this->canInspectComplaints ? 6 : 5 }}" class="px-4 py-8 text-center">
                                    @if (! $this->canViewAllDepartments && blank(auth()->user()?->department_id) &&
                                    blank(auth()->user()?->department))
                                    <p class="text-xs font-bold text-[#073B65]">No department assigned to your account
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">Ask an Administrator to assign your
                                        department
                                        in
                                        User Account Management to view department complaints.</p>
                                    @else
                                    <p class="text-xs font-bold text-[#073B65]">No complaints match your current filters
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">Try clearing the search box or
                                        resetting
                                        status,
                                        category, or department filters.</p>
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($this->complaints->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/40 px-3.5 py-2.5">
                    {{ $this->complaints->links() }}
                </div>
                @endif
            </div>
        </div>

        {{-- @if ($this->complaints->hasPages())
        <div class="border-t border-slate-100 px-3.5 py-2.5">
            {{ $this->complaints->links() }}
        </div>
        @endif --}}
    </div>

    <!-- ========================================================= -->
    <!-- SLIDE-OVER CASE INSPECTOR & RESOLUTION PANEL              -->
    <!-- ========================================================= -->
    @if ($this->selectedComplaint && $this->canInspectComplaints)
    @php
    $case = $this->selectedComplaint;
    $caseDept = $case->departmentRelation?->name ?? $case->department;
    $caseBadge = $this->getStatusBadge($case->status);
    @endphp

    <div class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="inspector-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div wire:click="closeInspector" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity">
        </div>

        <div class="fixed inset-y-0 right-0 flex max-w-full pl-6 sm:pl-10">
            <div class="w-screen max-w-2xl overflow-y-auto bg-white shadow-2xl">
                <!-- Top Sticky Inspector Header -->
                <div
                    class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white/95 px-4 py-2.5 backdrop-blur-md sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-widest text-[#019ed5]">
                                Case Dossier
                            </p>
                            <h3 id="inspector-title"
                                class="font-mono text-base font-extrabold leading-tight text-[#073B65]">
                                {{ $case->reference_number }}
                            </h3>
                        </div>
                        <span
                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold leading-none ring-1 {{ $caseBadge['classes'] }}">
                            {{ $caseBadge['label'] }}
                        </span>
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

                    <!-- Submitter Details Box -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                            Submitter Information
                        </p>

                        @if ($case->is_anonymous)
                        <p class="mt-1 text-xs font-bold text-slate-700">
                            Submitted Anonymously
                            @if ($case->role_type)
                            <span class="font-normal text-slate-500">({{ ucfirst(str_replace('_', ' ',
                                $case->role_type)) }})</span>
                            @endif
                        </p>
                        @else
                        <div class="mt-1.5 grid grid-cols-1 gap-x-4 gap-y-1 text-xs sm:grid-cols-2">
                            <div class="truncate">
                                <span class="text-slate-400">Name:</span>
                                <span class="font-bold text-slate-800">{{ $case->submitter_name }}</span>
                            </div>
                            <div class="truncate">
                                <span class="text-slate-400">Email:</span>
                                <span class="font-bold text-slate-800">{{ $case->submitter_email }}</span>
                            </div>
                            <div class="truncate">
                                <span class="text-slate-400">Phone:</span>
                                <span class="font-semibold text-slate-700">{{ $case->submitter_phone ?: 'N/A' }}</span>
                            </div>
                            <div class="truncate">
                                <span class="text-slate-400">Admission / Staff ID:</span>
                                <span class="font-semibold text-slate-700">{{ $case->student_or_staff_id ?: 'N/A'
                                    }}</span>
                            </div>
                        </div>
                        @endif
                    </div>

                    <!-- Complaint Details -->
                    <div class="space-y-2 rounded-xl border border-slate-200/80 bg-white px-3.5 py-3">
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="rounded-md bg-sky-50 px-2 py-0.5 font-bold text-[#075985]">
                                {{ $this->categories[$case->category] ?? $case->category }}
                            </span>
                            @if ($caseDept)
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-[#073B65]">
                                {{ $caseDept }}
                            </span>
                            @endif
                        </div>

                        <h4 class="text-sm font-extrabold leading-snug text-[#073B65] sm:text-base">
                            {{ $case->subject }}
                        </h4>
                        <p class="whitespace-pre-line text-xs leading-relaxed text-slate-600">
                            {{ $case->description }}
                        </p>

                        @if ($case->attachments->isNotEmpty())
                        <div class="border-t border-slate-100 pt-2">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                Attachments ({{ $case->attachments->count() }})
                            </p>
                            <ul class="mt-1.5 space-y-1">
                                @foreach ($case->attachments as $attachment)
                                <li
                                    class="flex items-center justify-between rounded-lg border border-slate-200/80 bg-slate-50/70 px-2.5 py-1.5 text-xs">
                                    <span class="truncate font-semibold text-slate-700">
                                        {{ $attachment->original_name ?? basename($attachment->file_path) }}
                                    </span>
                                    <a href="{{ route('admin.attachments.download', $attachment) }}"
                                        class="ml-3 shrink-0 text-[11px] font-bold text-[#019ed5] hover:underline">
                                        Download
                                    </a>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>

                    <!-- Status & Resolution Form (complaints.update-status only) -->
                    @can('complaints.update-status')
                    <form wire:submit="saveResolution"
                        class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-3">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#073B65]">
                            Update Status &amp; Official Resolution
                        </p>

                        <div>
                            <label for="editStatus" class="block text-xs font-bold text-[#073B65]">
                                Case Status <span class="text-rose-600">*</span>
                            </label>
                            <select id="editStatus" wire:model="editStatus"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100">
                                @foreach ($this->statuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('editStatus')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="resolutionNotes" class="block text-xs font-bold text-[#073B65]">
                                Resolution / Update Notes
                            </label>
                            <textarea id="resolutionNotes" rows="3" wire:model="resolutionNotes"
                                placeholder="Enter official update or resolution details visible to the submitter..."
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
                            @error('resolutionNotes')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-0.5">
                            <button type="button" wire:click="closeInspector"
                                class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-100">
                                Cancel
                            </button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveResolution"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-4 py-1.5 text-xs font-bold text-white shadow-xs transition hover:from-[#052e50] hover:to-[#073B65] disabled:opacity-60">
                                <span wire:loading.remove wire:target="saveResolution">Save Resolution</span>
                                <span wire:loading wire:target="saveResolution">Saving...</span>
                            </button>
                        </div>
                    </form>
                    @else
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">
                        You have read-only inspection access to this case. Status and resolution updates require the
                        <code class="font-mono font-semibold text-slate-700">complaints.update-status</code> permission.
                    </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
    @endif
</div>