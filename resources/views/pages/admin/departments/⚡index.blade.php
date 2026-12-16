<?php

use App\Models\Department;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Departments Management — Bandari Maritime Academy')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'all'; // all | active | inactive

    public bool $showDepartmentModal = false;
    public ?int $editingDepartmentId = null;

    public string $name = '';
    public string $code = '';
    public string $description = '';
    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('department.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function departments(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Department::query()
            ->withCount(['users', 'complaints'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10);
    }

    #[Computed]
    public function totalDepartmentsCount(): int
    {
        return Department::count();
    }

    #[Computed]
    public function activeDepartmentsCount(): int
    {
        return Department::where('is_active', true)->count();
    }

    public function openCreateModal(): void
    {
        $this->authorize('department.create');
        $this->resetValidation();
        $this->editingDepartmentId = null;
        $this->name = '';
        $this->code = '';
        $this->description = '';
        $this->is_active = true;
        $this->showDepartmentModal = true;
    }

    public function openEditModal(int $departmentId): void
    {
        $this->authorize('department.edit');
        $department = Department::findOrFail($departmentId);

        $this->resetValidation();
        $this->editingDepartmentId = $department->id;
        $this->name = $department->name;
        $this->code = (string) ($department->code ?? '');
        $this->description = (string) ($department->description ?? '');
        $this->is_active = (bool) $department->is_active;
        $this->showDepartmentModal = true;
    }

    public function saveDepartment(): void
    {
        $this->authorize($this->editingDepartmentId ? 'department.edit' : 'department.create');

        $name = trim($this->name);
        $code = strtoupper(trim($this->code));
        $slug = Str::slug($name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($this->editingDepartmentId)],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('departments', 'code')->ignore($this->editingDepartmentId)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        $department = $this->editingDepartmentId
            ? Department::findOrFail($this->editingDepartmentId)
            : new Department();

        $department->name = $name;
        $department->slug = $slug ?: Str::slug($name.'-'.Str::random(4));
        $department->code = $code !== '' ? $code : null;
        $department->description = filled($validated['description']) ? trim((string) $validated['description']) : null;
        $department->is_active = (bool) $validated['is_active'];
        $department->save();

        $this->showDepartmentModal = false;
        $this->reset(['editingDepartmentId', 'name', 'code', 'description', 'is_active']);

        Flux::toast(
            variant: 'success',
            text: $department->wasRecentlyCreated ? __('Department added.') : __('Department updated.')
        );
    }

    public function toggleActive(int $departmentId): void
    {
        $this->authorize('department.deactivate');
        $department = Department::findOrFail($departmentId);
        $department->is_active = ! $department->is_active;
        $department->save();

        Flux::toast(
            variant: 'success',
            text: $department->is_active
                ? __(':name activated.', ['name' => $department->name])
                : __(':name deactivated.', ['name' => $department->name])
        );
    }

    public function deleteDepartment(int $departmentId): void
    {
        $this->authorize('department.delete');
        $department = Department::withCount(['users', 'complaints'])->findOrFail($departmentId);

        if ($department->complaints_count > 0 || $department->users_count > 0) {
            Flux::toast(
                variant: 'danger',
                text: __('Cannot delete a department assigned to staff or complaints. Deactivate it instead.')
            );

            return;
        }

        $department->delete();

        Flux::toast(
            variant: 'success',
            text: __('Department deleted.')
        );
    }
}; 
?>

<div class="min-h-screen w-full bg-gradient-to-b from-slate-100/80 via-slate-50 to-slate-100/60">
    <!-- Sticky BMA Brand Header -->
    <header
        class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-md">
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-48 w-48 rounded-full border-[24px] border-white"></div>
            <div class="absolute -right-5 -bottom-24 h-56 w-56 rounded-full border-[16px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-1.5 sm:px-6 lg:px-8">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="group flex min-w-0 items-center gap-3">
                <div
                    class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1 shadow-sm shadow-[#04233d]/30 ring-1 ring-white/15 transition-transform duration-200 group-hover:scale-105 sm:h-11 sm:w-11">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>
                <div class="min-w-0">
                    <h1
                        class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-base md:text-lg">
                        BANDARI MARITIME ACADEMY
                    </h1>
                    <div class="mt-0.5 flex items-center gap-1.5">
                        <div class="h-[2px] w-6 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/85">
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-2">
                @can('users.view')
                <a href="{{ route('admin.users') }}" wire:navigate
                    class="hidden items-center gap-1 rounded-lg border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold text-white backdrop-blur-sm transition hover:bg-white/20 sm:inline-flex">
                    <span>Staff Accounts</span>
                </a>
                @endcan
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

    <main class="mx-auto max-w-6xl space-y-3.5 px-4 py-4 sm:px-6 lg:px-8">
        <!-- Title & Action Bar -->
        <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="flex flex-col gap-2.5 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @can('dashboard.view')
                        <a href="{{ route('admin.dashboard') }}" wire:navigate
                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-bold text-[#073B65] transition hover:border-[#019ed5] hover:text-[#019ed5]">
                            &larr; Overview
                        </a>
                        @endcan
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-sky-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider leading-none text-[#075985]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                            Institutional Routing &bull; Departments
                        </span>
                    </div>
                    <h2 class="mt-1 text-lg font-extrabold leading-tight tracking-tight text-[#073B65] sm:text-xl">
                        Departments Management
                    </h2>
                    <p class="mt-0.5 text-xs leading-snug text-slate-500">
                        Add, edit, or toggle BMA departments used for complaint routing and officer scoping.
                    </p>
                </div>

                @can('department.create')
                <button type="button" wire:click="openCreateModal"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-lg bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-3 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-2 focus:ring-[#019ed5]/20">
                    <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add Department</span>
                </button>
                @endcan
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-2.5 shadow-2xs">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Departments</p>
                <p class="mt-0.5 text-xl font-extrabold leading-tight tracking-tight text-[#073B65] sm:text-2xl">{{
                    number_format($this->totalDepartmentsCount) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200/90 bg-white px-4 py-2.5 shadow-2xs">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Active Departments</p>
                <p class="mt-0.5 text-xl font-extrabold leading-tight tracking-tight text-emerald-700 sm:text-2xl">{{
                    number_format($this->activeDepartmentsCount) }}</p>
            </div>
        </div>

        <!-- Filter & Table Card -->
        <div class="rounded-xl border border-slate-200/90 bg-white p-3 shadow-2xs sm:p-4">
            <!-- Toolbar -->
            <div
                class="mb-3 flex flex-col gap-2 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                <div class="relative w-full sm:max-w-xs">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Search department name or code..."
                        class="w-full rounded-lg border border-slate-200 bg-white py-1.5 pl-8 pr-3 text-xs font-medium text-slate-800 placeholder-slate-400 shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-2 focus:ring-sky-100" />
                </div>

                <div class="flex flex-wrap items-center gap-1 rounded-lg bg-slate-200/60 p-0.5">
                    @foreach (['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                    <button type="button" wire:click="$set('statusFilter', '{{ $key }}')"
                        class="cursor-pointer rounded-md px-2.5 py-1 text-xs font-bold transition {{ $statusFilter === $key ? 'bg-[#073B65] text-white shadow-2xs' : 'text-slate-600 hover:bg-white hover:text-[#073B65]' }}">
                        {{ $label }}
                    </button>
                    @endforeach
                </div>
            </div>

            @php
            $canManageDepartments = auth()->user()?->canAny([
            'department.edit',
            'department.deactivate',
            'department.delete',
            ]);
            @endphp

            <!-- Table Frame -->
            <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead
                            class="bg-slate-50/90 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="w-10 py-2 pl-3.5 pr-2 text-right">#</th>
                                <th class="px-3.5 py-2">Department</th>
                                <th class="px-3.5 py-2">Code</th>
                                <th class="px-3.5 py-2">Assigned Staff</th>
                                <th class="px-3.5 py-2">Complaints</th>
                                <th class="px-3.5 py-2">Status</th>
                                @if ($canManageDepartments)
                                <th class="px-3.5 py-2 text-right">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($this->departments as $dept)
                            @php
                            $rowNumber = method_exists($this->departments, 'firstItem')
                            ? ($this->departments->firstItem() ?? 1) + $loop->index
                            : $loop->iteration;
                            @endphp
                            <tr wire:key="dept-{{ $dept->id }}" class="transition hover:bg-sky-50/40">
                                <td
                                    class="whitespace-nowrap py-2 pl-3.5 pr-2 text-right align-top font-mono text-[11px] font-semibold text-slate-400">
                                    {{ $rowNumber }}
                                </td>
                                <td class="px-3.5 py-2 align-top">
                                    <p class="font-bold leading-tight text-[#073B65]">{{ $dept->name }}</p>
                                    @if ($dept->description)
                                    <p class="mt-0.5 text-[11px] leading-snug text-slate-500">{{ $dept->description }}
                                    </p>
                                    @endif
                                </td>
                                <td
                                    class="whitespace-nowrap px-3.5 py-2 align-top font-mono text-[11px] font-bold text-slate-600">
                                    @if ($dept->code)
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700">{{ $dept->code
                                        }}</span>
                                    @else
                                    <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3.5 py-2 align-top font-bold text-slate-700">{{
                                    $dept->users_count }}</td>
                                <td class="whitespace-nowrap px-3.5 py-2 align-top font-bold text-slate-700">{{
                                    $dept->complaints_count }}</td>
                                <td class="whitespace-nowrap px-3.5 py-2 align-top">
                                    @if ($dept->is_active)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold leading-none text-emerald-700 ring-1 ring-emerald-200/80">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Active
                                    </span>
                                    @else
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold leading-none text-amber-700 ring-1 ring-amber-200/80">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Inactive
                                    </span>
                                    @endif
                                </td>
                                @if ($canManageDepartments)
                                <td class="whitespace-nowrap px-3.5 py-2 text-right align-top">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @can('department.edit')
                                        <button type="button" wire:click="openEditModal({{ $dept->id }})"
                                            class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                                            Edit
                                        </button>
                                        @endcan

                                        @can('department.deactivate')
                                        <button type="button" wire:click="toggleActive({{ $dept->id }})"
                                            class="cursor-pointer rounded-lg border px-2.5 py-1 text-[11px] font-bold transition {{ $dept->is_active ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                            {{ $dept->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                        @endcan

                                        @can('department.delete')
                                        @if ($dept->users_count === 0 && $dept->complaints_count === 0)
                                        <button type="button" wire:click="deleteDepartment({{ $dept->id }})"
                                            wire:confirm="Delete this department?"
                                            class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100">
                                            Delete
                                        </button>
                                        @endif
                                        @endcan
                                    </div>
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ $canManageDepartments ? 7 : 6 }}"
                                    class="px-4 py-8 text-center text-xs text-slate-500">
                                    No departments found.
                                    @can('department.create')
                                    Click <strong class="text-[#073B65]">Add Department</strong> to create one.
                                    @endcan
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($this->departments->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/40 px-3.5 py-2.5">
                    {{ $this->departments->links() }}
                </div>
                @endif
            </div>
        </div>
    </main>

    <!-- Create / Edit Department Modal -->
    @canany(['department.create', 'department.edit'])
    <flux:modal wire:model="showDepartmentModal" class="max-w-lg">
        <form wire:submit="saveDepartment" class="space-y-3">
            <div>
                <flux:heading size="base" class="font-extrabold text-[#073B65]">
                    {{ $editingDepartmentId ? __('Edit Department') : __('Add Department') }}
                </flux:heading>
                <flux:subheading class="text-[11px] text-slate-500">
                    {{ __('Departments appear in complaint routing and staff assignment.') }}
                </flux:subheading>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <flux:input wire:model="name" :label="__('Department Name')" type="text" required
                        placeholder="e.g. ICT & Digital Services" />
                </div>
                <div>
                    <flux:input wire:model="code" :label="__('Code (optional)')" type="text" placeholder="e.g. ICT" />
                </div>
            </div>

            <flux:textarea wire:model="description" :label="__('Description (optional)')" rows="2"
                placeholder="Short summary of department responsibilities" />

            <div class="flex items-center justify-between rounded-lg border border-slate-200/80 px-3.5 py-2">
                <div>
                    <p class="text-xs font-bold text-[#073B65]">{{ __('Active Status') }}</p>
                    <p class="text-[11px] text-slate-500">{{ __('Only active departments are offered on new
                        submissions.') }}</p>
                </div>
                <flux:switch wire:model="is_active" />
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <flux:button type="button" variant="ghost" wire:click="$set('showDepartmentModal', false)"
                    class="!rounded-lg !px-3 !py-1.5 !text-xs !font-bold">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary"
                    class="!rounded-lg !bg-[#073B65] !px-4 !py-1.5 !text-xs !font-bold !text-white hover:!bg-[#052e50]">
                    {{ $editingDepartmentId ? __('Save Changes') : __('Save Department') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
    @endcanany
</div>