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
}; ?>

<div class="min-h-screen w-full bg-gradient-to-b from-slate-100/80 via-slate-50 to-slate-100/60">
    <!-- Sticky BMA Brand Header -->
    <header class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-lg shadow-[#073B65]/15">
        <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2.5 sm:px-8 lg:px-10">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="group flex min-w-0 items-center gap-3.5 sm:gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-white p-1.5 shadow-md sm:h-14 sm:w-14">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo" class="h-full w-full object-contain" />
                </div>
                <div class="min-w-0">
                    <h1 class="truncate text-sm font-extrabold tracking-wide text-white sm:text-lg md:text-xl">
                        BANDARI MARITIME ACADEMY
                    </h1>
                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-7 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/85 sm:text-xs">
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-2.5">
                @can('users.view')
                    <a href="{{ route('admin.users') }}" wire:navigate
                        class="hidden items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-white/20 sm:inline-flex">
                        <span>Staff Accounts</span>
                    </a>
                @endcan
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[#F4C542]/40 bg-[#04233d]/60 px-3.5 py-2 text-xs font-bold text-white transition hover:border-[#F4C542] hover:bg-[#F4C542] hover:text-[#073B65]">
                        <span>Log Out</span>
                    </button>
                </form>
            </div>
        </div>
        <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>
    </header>

    <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <!-- Title & Action Bar -->
        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-200/50 sm:flex sm:items-center sm:justify-between sm:px-8 sm:py-6">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-sky-50 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#075985]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                    Institutional Routing &bull; Departments
                </span>
                <h2 class="mt-2 text-xl font-extrabold text-[#073B65] sm:text-2xl">
                    Departments Management
                </h2>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                    Add, edit, or toggle BMA departments used for complaint routing and officer scoping.
                </p>
            </div>

            @can('department.create')
                <button type="button" wire:click="openCreateModal"
                    class="mt-4 inline-flex cursor-pointer items-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-4 py-2.5 text-xs font-bold text-white shadow-md transition hover:from-[#052e50] hover:to-[#073B65] sm:mt-0">
                    <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add Department</span>
                </button>
            @endcan
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-200/40">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Departments</p>
                <p class="mt-1.5 text-2xl font-extrabold text-[#073B65] sm:text-3xl">{{ $this->totalDepartmentsCount }}</p>
            </div>
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-200/40">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Active Departments</p>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-700 sm:text-3xl">{{ $this->activeDepartmentsCount }}</p>
            </div>
        </div>

        <!-- Table Card -->
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50">
            <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Search department name or code..."
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-800 placeholder-slate-400 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15 sm:max-w-xs" />

                <div class="flex items-center gap-1.5">
                    @foreach (['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                        <button type="button" wire:click="$set('statusFilter', '{{ $key }}')"
                            class="cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition {{ $statusFilter === $key ? 'bg-[#073B65] text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-[#019ed5]' }}">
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

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/60 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 sm:px-6">Department</th>
                            <th class="px-4 py-3.5">Code</th>
                            <th class="px-4 py-3.5">Assigned Staff</th>
                            <th class="px-4 py-3.5">Complaints</th>
                            <th class="px-4 py-3.5">Status</th>
                            @if ($canManageDepartments)
                                <th class="px-5 py-3.5 text-right sm:px-6">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($this->departments as $dept)
                            <tr wire:key="dept-{{ $dept->id }}" class="transition hover:bg-sky-50/40">
                                <td class="px-5 py-3.5 sm:px-6">
                                    <p class="font-bold text-[#073B65]">{{ $dept->name }}</p>
                                    @if ($dept->description)
                                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $dept->description }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-mono text-[11px] font-bold text-slate-600">
                                    {{ $dept->code ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5 font-bold text-slate-700">{{ $dept->users_count }}</td>
                                <td class="px-4 py-3.5 font-bold text-slate-700">{{ $dept->complaints_count }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($dept->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200/80">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700 ring-1 ring-amber-200/80">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                                @if ($canManageDepartments)
                                    <td class="px-5 py-3.5 text-right sm:px-6">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            @can('department.edit')
                                                <button type="button" wire:click="openEditModal({{ $dept->id }})"
                                                    class="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                                                    Edit
                                                </button>
                                            @endcan

                                            @can('department.deactivate')
                                                <button type="button" wire:click="toggleActive({{ $dept->id }})"
                                                    class="cursor-pointer rounded-xl border px-3 py-1.5 text-xs font-bold transition {{ $dept->is_active ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                                    {{ $dept->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            @endcan

                                            @can('department.delete')
                                                @if ($dept->users_count === 0 && $dept->complaints_count === 0)
                                                    <button type="button" wire:click="deleteDepartment({{ $dept->id }})"
                                                        wire:confirm="Delete this department?"
                                                        class="cursor-pointer rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100">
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
                                <td colspan="{{ $canManageDepartments ? 6 : 5 }}" class="px-6 py-10 text-center text-xs text-slate-500">
                                    No departments found.
                                    @can('department.create')
                                        Click <strong>Add Department</strong> to create one.
                                    @endcan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->departments->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-3 sm:px-6">
                    {{ $this->departments->links() }}
                </div>
            @endif
        </div>
    </main>

    <!-- Create / Edit Department Modal -->
    @canany(['department.create', 'department.edit'])
        <flux:modal wire:model="showDepartmentModal" class="max-w-lg">
            <form wire:submit="saveDepartment" class="space-y-4">
                <div>
                    <flux:heading size="lg" class="font-extrabold text-[#073B65]">
                        {{ $editingDepartmentId ? __('Edit Department') : __('Add Department') }}
                    </flux:heading>
                    <flux:subheading class="text-xs text-slate-500">
                        {{ __('Departments appear in complaint routing and staff assignment.') }}
                    </flux:subheading>
                </div>

                <flux:input wire:model="name" :label="__('Department Name')" type="text" required placeholder="e.g. ICT & Digital Services" />
                <flux:input wire:model="code" :label="__('Department Code (optional)')" type="text" placeholder="e.g. ICT" />
                <flux:textarea wire:model="description" :label="__('Description (optional)')" rows="2" placeholder="Short summary of department responsibilities" />

                <div class="flex items-center justify-between rounded-xl border border-slate-200/80 px-4 py-3">
                    <div>
                        <p class="text-xs font-bold text-[#073B65]">{{ __('Active Status') }}</p>
                        <p class="text-[11px] text-slate-500">{{ __('Only active departments are offered on new submissions.') }}</p>
                    </div>
                    <flux:switch wire:model="is_active" />
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <flux:button type="button" variant="ghost" wire:click="$set('showDepartmentModal', false)">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary" class="!rounded-xl !bg-[#073B65] hover:!bg-[#052e50]">
                        {{ $editingDepartmentId ? __('Save Changes') : __('Save Department') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endcanany
</div>