<?php

use App\Models\Department;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

new #[Title('User Account Management — Bandari Maritime Academy')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'all'; // all | active | inactive
    public string $roleFilter = 'all'; // all | <role name> | unassigned
    public string $departmentFilter = 'all'; // all | <department id> | unassigned

    public bool $showAccountModal = false;
    public ?int $editingUserId = null;

    public string $name = '';
    public string $email = '';
    public string $role = '';
    public ?int $department_id = null;
    public string $password = '';
    public string $password_confirmation = '';
    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('users.view');
        $this->role = $this->defaultRoleName();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->roleFilter = 'all';
        $this->departmentFilter = 'all';
        $this->resetPage();
    }

    #[Computed]
    public function canCreateUsers(): bool
    {
        return (bool) Auth::user()?->can('users.create');
    }

    #[Computed]
    public function canEditUsers(): bool
    {
        return (bool) Auth::user()?->can('users.edit');
    }

    #[Computed]
    public function canAssignRoles(): bool
    {
        return (bool) Auth::user()?->can('users.assign-roles');
    }

    #[Computed]
    public function canAssignDepartment(): bool
    {
        return (bool) Auth::user()?->can('users.assigndepartment');
    }

    #[Computed]
    public function canDeactivateUsers(): bool
    {
        return (bool) Auth::user()?->can('users.deactivate');
    }

    #[Computed]
    public function canManageRowActions(): bool
    {
        return $this->canEditUsers || $this->canDeactivateUsers;
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Department>
     */
    #[Computed]
    public function departments(): Collection
    {
        return Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return User::query()
            ->with(['roles', 'departmentRelation'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($this->roleFilter !== 'all', function ($query) {
                if ($this->roleFilter === 'unassigned') {
                    $query->doesntHave('roles');
                } else {
                    $query->role($this->roleFilter);
                }
            })
            ->when($this->departmentFilter !== 'all', function ($query) {
                if ($this->departmentFilter === 'unassigned') {
                    $query->whereNull('department_id');
                } else {
                    $query->where('department_id', (int) $this->departmentFilter);
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10);
    }

    #[Computed]
    public function totalCount(): int
    {
        return User::count();
    }

    #[Computed]
    public function activeCount(): int
    {
        return User::where('is_active', true)->count();
    }

    #[Computed]
    public function inactiveCount(): int
    {
        return User::where('is_active', false)->count();
    }

    public function openCreateModal(): void
    {
        $this->authorize('users.create');

        $this->resetValidation();
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->role = $this->canAssignRoles ? $this->defaultRoleName() : '';
        $this->department_id = null;
        $this->password = '';
        $this->password_confirmation = '';
        $this->is_active = true;
        $this->showAccountModal = true;
    }

    public function openEditModal(int $userId): void
    {
        $this->authorize('users.edit');

        $user = User::with('roles')->findOrFail($userId);

        $this->resetValidation();
        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->roles->first()?->name ?? '';
        $this->department_id = $user->department_id;
        $this->password = '';
        $this->password_confirmation = '';
        $this->is_active = (bool) $user->is_active;
        $this->showAccountModal = true;
    }

    public function generatePassword(): void
    {
        $generated = Str::password(14);
        $this->password = $generated;
        $this->password_confirmation = $generated;
    }

    public function saveAccount(): void
    {
        $isEditing = $this->editingUserId !== null;
        $this->authorize($isEditing ? 'users.edit' : 'users.create');

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower(trim($this->email));
        } else {
            $this->email = trim($this->email);
        }

        $user = $isEditing ? User::with('roles')->findOrFail($this->editingUserId) : new User();
        $currentRoleName = $user->roles->first()?->name;

        $wantsStatusChange = $isEditing ? ((bool) $user->is_active !== (bool) $this->is_active) : false;
        if ($wantsStatusChange) {
            $this->authorize('users.deactivate');
        }

        $effectiveRole = $this->canAssignRoles ? $this->role : (string) ($currentRoleName ?? '');
        $wantsRoleChange = $isEditing
            ? ($this->canAssignRoles && $effectiveRole !== (string) ($currentRoleName ?? ''))
            : ($this->canAssignRoles && $effectiveRole !== '');

        if ($wantsRoleChange) {
            $this->authorize('users.assign-roles');
        }

        $departmentId = $this->department_id !== null && $this->department_id !== '' ? (int) $this->department_id : null;
        $this->department_id = $departmentId;

        $effectiveDepartmentId = $this->canAssignDepartment ? $departmentId : $user->department_id;
        $wantsDepartmentChange = $isEditing
            ? ($this->canAssignDepartment && $effectiveDepartmentId !== $user->department_id)
            : ($this->canAssignDepartment && $effectiveDepartmentId !== null);

        if ($wantsDepartmentChange) {
            $this->authorize('users.assigndepartment');
        }

        // Prevent an admin from deactivating their own account while editing
        if ($isEditing && Auth::id() === $user->id && ! $this->is_active) {
            $this->addError('is_active', __('You cannot deactivate your own active session account.'));

            return;
        }

        // Prevent a Super Admin from removing their own Super Admin role
        if ($isEditing && Auth::id() === $user->id && $this->isSuperAdminRole($currentRoleName) && ! $this->isSuperAdminRole($effectiveRole)) {
            $this->addError('role', __('You cannot remove your own Super Admin role.'));

            return;
        }

        $roleRules = ['nullable', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')];
        if ($this->canAssignRoles && $this->roles->isNotEmpty()) {
            $roleRules = ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')];
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => $roleRules,
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'is_active' => ['boolean'],
            'password' => $isEditing
                ? ['nullable', 'string', 'confirmed', Password::defaults()]
                : ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $department = ! empty($effectiveDepartmentId)
            ? Department::find($effectiveDepartmentId)
            : null;

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($this->canAssignDepartment || ! $isEditing) {
            $user->department_id = $department?->id;
            $user->department = $department?->name;
        }

        if ($this->canDeactivateUsers || ! $isEditing) {
            $user->is_active = $isEditing ? (bool) $validated['is_active'] : true;
        }

        if ($user->exists && $user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($this->canAssignRoles) {
            if (! empty($validated['role'])) {
                $user->syncRoles([$validated['role']]);
            } else {
                $user->syncRoles([]);
            }
        }

        $this->showAccountModal = false;
        $this->reset(['editingUserId', 'name', 'email', 'department_id', 'password', 'password_confirmation', 'is_active']);
        $this->role = $this->defaultRoleName();

        Flux::toast(
            variant: 'success',
            text: $isEditing ? __('Staff account updated.') : __('Staff account created.')
        );
    }

    public function toggleActive(int $userId): void
    {
        $this->authorize('users.deactivate');

        $user = User::findOrFail($userId);

        if ($user->is_active && Auth::id() === $user->id) {
            Flux::toast(
                variant: 'danger',
                text: __('You cannot deactivate your own currently signed-in account.')
            );

            return;
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        Flux::toast(
            variant: 'success',
            text: $user->is_active
                ? __(':name account activated.', ['name' => $user->name])
                : __(':name account deactivated.', ['name' => $user->name])
        );
    }

    public function userTypeLabel(?string $roleName): string
    {
        if ($roleName === null || $roleName === '') {
            return 'Portal User';
        }

        if ($this->isSuperAdminRole($roleName)) {
            return 'System Administrator';
        }

        return 'Academy Staff';
    }

    public function roleBadgeClasses(?string $roleName): string
    {
        if ($roleName === null || $roleName === '') {
            return 'bg-slate-100 text-slate-600 ring-1 ring-slate-200';
        }

        if ($this->isSuperAdminRole($roleName)) {
            return 'bg-[#073B65] text-[#F4C542] ring-1 ring-[#F4C542]/40';
        }

        return match (Str::lower($roleName)) {
            'admin', 'administrator' => 'bg-sky-50 text-[#075985] ring-1 ring-sky-200/80',
            'officer', 'case-officer', 'case officer' => 'bg-indigo-50 text-indigo-800 ring-1 ring-indigo-200/70',
            default => 'bg-sky-50/70 text-[#073B65] ring-1 ring-sky-200/70',
        };
    }

    private function defaultRoleName(): string
    {
        $names = $this->roles->pluck('name');

        foreach (['Case Officer', 'Officer', 'case-officer', 'officer', 'department-officer'] as $preferred) {
            if ($names->contains($preferred)) {
                return $preferred;
            }
        }

        return (string) ($names->first() ?? '');
    }

    private function isSuperAdminRole(?string $roleName): bool
    {
        return in_array(Str::lower((string) $roleName), ['super-admin', 'super_admin', 'super admin'], true);
    }
}; ?>

<!-- Bandari Maritime Academy User Account Management -->
<div class="min-h-screen w-full bg-gradient-to-b from-slate-100/80 via-slate-50 to-slate-100/60">
    <!-- Sticky BMA Brand Header -->
    <header class="sticky top-0 z-50 w-full overflow-hidden border-b border-white/10 bg-gradient-to-r from-[#073B65] via-[#075985] to-[#019ed5] shadow-lg shadow-[#073B65]/15">
        <div class="pointer-events-none absolute inset-0 opacity-10">
            <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full border-[30px] border-white"></div>
            <div class="absolute -right-5 -bottom-32 h-72 w-72 rounded-full border-[20px] border-white"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2.5 sm:px-8 lg:px-10">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="group flex min-w-0 items-center gap-3.5 sm:gap-4">
                <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/40 bg-gradient-to-br from-white via-white to-sky-50 p-1.5 shadow-md shadow-[#04233d]/30 ring-2 ring-white/15 transition-all duration-300 group-hover:scale-105 group-hover:ring-white/30 sm:h-14 sm:w-14">
                    <img src="{{ asset('images/BMA_Logo.png') }}" alt="Bandari Maritime Academy Logo"
                        class="h-full w-full object-contain" />
                </div>

                <div class="min-w-0">
                    <h1 class="truncate text-sm font-extrabold leading-tight tracking-wide text-white sm:text-lg md:text-xl">
                        BANDARI MARITIME ACADEMY
                    </h1>

                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-[2px] w-7 shrink-0 rounded-full bg-[#F4C542]"></div>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-[0.16em] text-white/85 sm:text-xs">
                            Complaint &amp; Feedback Management Portal
                        </p>
                    </div>

                    <p class="mt-0.5 hidden text-[11px] text-sky-100/90 sm:block">
                        Administration Console &bull; User Account Management
                    </p>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-2.5">
                @can('department.view')
                <a href="{{ route('admin.departments') }}" wire:navigate
                    class="hidden items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold text-white backdrop-blur-sm transition-all duration-150 hover:bg-white/20 sm:inline-flex">
                    <span>Departments</span>
                </a>
                @endcan

                @can('dashboard.view')
                <a href="{{ route('admin.dashboard') }}" wire:navigate
                    class="hidden items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold text-white backdrop-blur-sm transition-all duration-150 hover:bg-white/20 sm:inline-flex">
                    <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Console</span>
                </a>
                @endcan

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

        <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>
    </header>

    <!-- Main Container -->
    <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">

        <!-- Page Title & Primary Action Bar -->
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-6">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-sky-200/80 bg-sky-50/90 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#075985]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                        Administration Console &bull; Staff Directory
                    </div>
                    <h2 class="mt-2 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                        User Account Management
                    </h2>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                        Create staff accounts, assign RBAC roles and departments, and control active portal access.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @can('department.view')
                    <a href="{{ route('admin.departments') }}" wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-[#019ed5] hover:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                        <span>Departments</span>
                    </a>
                    @endcan

                    @can('dashboard.view')
                    <a href="{{ route('admin.dashboard') }}" wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-[#019ed5] hover:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                        <span>Overview</span>
                    </a>
                    @endcan

                    @can('users.create')
                    <button type="button" wire:click="openCreateModal"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20">
                        <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>New Staff Account</span>
                    </button>
                    @endcan
                </div>
            </div>
        </div>

        <!-- Summary Metrics Row -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-200/40">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Accounts</p>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#073B65] sm:text-3xl">{{ $this->totalCount }}</p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-200/40">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Active Accounts</p>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-emerald-700 sm:text-3xl">{{ $this->activeCount }}</p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-lg shadow-slate-200/40">
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Inactive Accounts</p>
                <p class="mt-1.5 text-2xl font-extrabold tracking-tight text-amber-700 sm:text-3xl">{{ $this->inactiveCount }}</p>
            </div>
        </div>

        <!-- Filter & Accounts Table Card -->
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50">
            <!-- Toolbar -->
            <div class="flex flex-col gap-3.5 border-b border-slate-100 bg-slate-50/70 p-4 lg:flex-row lg:items-center lg:justify-between lg:px-6">
                <div class="relative w-full lg:max-w-xs">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Search name or email..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3.5 text-xs font-medium text-slate-800 placeholder-slate-400 shadow-2xs transition-all duration-150 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15" />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="roleFilter" aria-label="Filter by role"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-[#073B65] shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                        <option value="all">All Roles</option>
                        @foreach ($this->roles as $roleItem)
                            <option value="{{ $roleItem->name }}">{{ Str::headline($roleItem->name) }}</option>
                        @endforeach
                        <option value="unassigned">Unassigned</option>
                    </select>

                    <select wire:model.live="departmentFilter" aria-label="Filter by department"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-[#073B65] shadow-2xs transition focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                        <option value="all">All Departments</option>
                        @foreach ($this->departments as $deptItem)
                            <option value="{{ $deptItem->id }}">{{ $deptItem->name }}</option>
                        @endforeach
                        <option value="unassigned">No Department</option>
                    </select>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach (['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                            <button type="button" wire:click="$set('statusFilter', '{{ $key }}')"
                                class="cursor-pointer rounded-xl px-3.5 py-2 text-xs font-bold transition-all duration-150 {{ $statusFilter === $key ? 'bg-[#073B65] text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-[#019ed5] hover:text-[#073B65]' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    @if ($search !== '' || $statusFilter !== 'all' || $roleFilter !== 'all' || $departmentFilter !== 'all')
                        <button type="button" wire:click="resetFilters"
                            class="ml-0.5 inline-flex cursor-pointer items-center gap-1 rounded-xl px-2.5 py-2 text-xs font-bold text-[#019ed5] transition hover:bg-sky-50 hover:text-[#073B65]">
                            <span>Reset</span>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50/60 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5 sm:px-6">User &amp; Type</th>
                            <th class="px-4 py-3.5">Role</th>
                            <th class="px-4 py-3.5">Department</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">2FA</th>
                            @if ($this->canManageRowActions)
                            <th class="px-5 py-3.5 text-right sm:px-6">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($this->users as $account)
                            @php
                                $primaryRole = $account->roles->first()?->name;
                                $userType = $this->userTypeLabel($primaryRole);
                                $deptName = $account->departmentRelation?->name ?? $account->department;
                                $hasTwoFactor = method_exists($account, 'hasEnabledTwoFactorAuthentication')
                                    ? $account->hasEnabledTwoFactorAuthentication()
                                    : ! empty($account->two_factor_secret);
                            @endphp
                            <tr wire:key="user-row-{{ $account->id }}" class="transition-colors duration-150 hover:bg-sky-50/50">
                                <td class="px-5 py-3.5 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#073B65] to-[#0a4d82] text-xs font-extrabold text-[#F4C542] shadow-2xs">
                                            {{ $account->initials() }}
                                        </span>
                                        <div>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="font-bold text-[#073B65]">{{ $account->name }}</p>
                                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">
                                                    {{ $userType }}
                                                </span>
                                                @if (auth()->id() === $account->id)
                                                    <span class="rounded-full border border-sky-200/80 bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-[#075985]">
                                                        You
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 text-[11px] font-medium text-slate-500">
                                                {{ $account->email }} &bull; Added {{ $account->created_at?->format('d M Y') }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold {{ $this->roleBadgeClasses($primaryRole) }}">
                                        {{ $primaryRole ? Str::headline($primaryRole) : 'Unassigned' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($deptName)
                                        <span class="inline-flex items-center rounded-lg border border-sky-200/70 bg-sky-50/60 px-2.5 py-1 text-[11px] font-bold text-[#073B65]">
                                            {{ $deptName }}
                                        </span>
                                    @else
                                        <span class="text-[11px] font-medium text-slate-400">
                                            {{ $this->isSuperAdminRole($primaryRole) ? 'All Departments' : 'Unassigned' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($account->is_active)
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
                                <td class="px-4 py-3.5">
                                    @if ($hasTwoFactor)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50/80 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200/70">
                                            Enabled
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-500">
                                            Off
                                        </span>
                                    @endif
                                </td>
                                @if ($this->canManageRowActions)
                                <td class="px-5 py-3.5 text-right sm:px-6">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @can('users.edit')
                                        <button type="button" wire:click="openEditModal({{ $account->id }})"
                                            class="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-[#073B65] transition hover:border-[#019ed5] hover:bg-sky-50">
                                            Edit
                                        </button>
                                        @endcan

                                        @can('users.deactivate')
                                        <button type="button" wire:click="toggleActive({{ $account->id }})"
                                            @if (auth()->id() === $account->id && $account->is_active) disabled @endif
                                            class="cursor-pointer rounded-xl border px-3 py-1.5 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-40 {{ $account->is_active ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                            {{ $account->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $this->canManageRowActions ? 6 : 5 }}" class="px-6 py-10 text-center text-xs text-slate-500">
                                    No staff accounts found matching your filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->users->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-3 sm:px-6">
                    {{ $this->users->links() }}
                </div>
            @endif
        </div>
    </main>

    <!-- Create / Edit Account Modal -->
    @canany(['users.create', 'users.edit'])
    <flux:modal wire:model="showAccountModal" class="max-w-lg">
        <form wire:submit="saveAccount" class="space-y-4">
            <div>
                <flux:heading size="lg" class="font-extrabold text-[#073B65]">
                    {{ $editingUserId ? __('Edit Staff Account') : __('New Staff Account') }}
                </flux:heading>
                <flux:subheading class="text-xs text-slate-500">
                    {{ __('Configure staff credentials, role assignment, and department access.') }}
                </flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Full Name')" type="text" required placeholder="e.g. Jane Mwangi" />
            <flux:input wire:model="email" :label="__('Email Address')" type="email" required placeholder="e.g. j.mwangi@bma.ac.ke" />

            @can('users.assign-roles')
            <div>
                <label class="block text-xs font-bold text-[#073B65]">{{ __('Assigned Role') }}</label>
                <select wire:model="role"
                    class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                    @if ($this->roles->isEmpty())
                        <option value="">{{ __('No roles available') }}</option>
                    @else
                        @foreach ($this->roles as $roleOption)
                            <option value="{{ $roleOption->name }}">{{ Str::headline($roleOption->name) }}</option>
                        @endforeach
                    @endif
                </select>
                @error('role')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            @endcan

            @can('users.assigndepartment')
            <div>
                <label class="block text-xs font-bold text-[#073B65]">{{ __('Department') }}</label>
                <select wire:model="department_id"
                    class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:border-[#019ed5] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                    <option value="">{{ __('Unassigned / Academy-wide') }}</option>
                    @foreach ($this->departments as $deptOption)
                        <option value="{{ $deptOption->id }}">{{ $deptOption->name }}</option>
                    @endforeach
                </select>
                @error('department_id')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            @endcan

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <flux:input wire:model="password" :label="$editingUserId ? __('New Password (optional)') : __('Password')" type="password" :required="! $editingUserId" />
                <flux:input wire:model="password_confirmation" :label="__('Confirm Password')" type="password" :required="! $editingUserId" />
            </div>

            <div class="flex justify-end">
                <button type="button" wire:click="generatePassword"
                    class="cursor-pointer text-xs font-bold text-[#019ed5] hover:underline">
                    {{ __('Generate Strong Password') }}
                </button>
            </div>

            @can('users.deactivate')
            <div class="flex items-center justify-between rounded-xl border border-slate-200/80 px-4 py-3">
                <div>
                    <p class="text-xs font-bold text-[#073B65]">{{ __('Active Account') }}</p>
                    <p class="text-[11px] text-slate-500">{{ __('Inactive accounts cannot sign in to the portal.') }}</p>
                </div>
                <flux:switch wire:model="is_active" />
            </div>
            @error('is_active')
                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
            @endcan

            <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                <flux:button type="button" variant="ghost" wire:click="$set('showAccountModal', false)">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" class="!rounded-xl !bg-[#073B65] hover:!bg-[#052e50]">
                    {{ $editingUserId ? __('Save Changes') : __('Create Account') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
    @endcanany
</div>