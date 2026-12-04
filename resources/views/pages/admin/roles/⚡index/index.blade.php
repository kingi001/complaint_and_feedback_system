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
                        Administration Console &bull; Roles &amp; Access Control
                    </p>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-2.5">
                <a href="{{ route('admin.dashboard') }}" wire:navigate
                    class="hidden items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-bold text-white backdrop-blur-sm transition-all duration-150 hover:bg-white/20 sm:inline-flex">
                    <svg class="h-3.5 w-3.5 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Console</span>
                </a>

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

        <!-- Subtle Tricolor Accent Line -->
        <div class="h-1 w-full bg-gradient-to-r from-[#073B65] via-[#019ed5] to-[#F4C542]"></div>
    </header>

    <!-- Main Container -->
    <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">

        {{-- Page Header Card --}}
        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-6">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-sky-200/80 bg-sky-50/90 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#075985]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                        Governance &amp; Security &bull; RBAC Matrix
                    </div>

                    <h2 class="mt-2 text-xl font-extrabold tracking-tight text-[#073B65] sm:text-2xl">
                        Roles &amp; Permissions
                    </h2>

                    <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                        Manage institutional roles and control staff access to Bandari Maritime Academy modules.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if (Route::has('admin.users'))
                        <a href="{{ route('admin.users') }}" wire:navigate
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs font-bold text-[#073B65] transition-all duration-150 hover:border-[#019ed5] hover:bg-white focus:outline-none focus:ring-4 focus:ring-[#019ed5]/15">
                            <svg class="h-3.5 w-3.5 text-[#019ed5]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Staff Accounts</span>
                        </a>
                    @endif

                    @can('roles.create')
                        <button
                            type="button"
                            wire:click="createRole"
                            class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] focus:outline-none focus:ring-4 focus:ring-[#019ed5]/20"
                        >
                            <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Create New Role</span>
                        </button>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Notifications --}}
        @if (session()->has('success'))
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-200/90 bg-emerald-50/90 px-4 py-3.5 text-xs font-semibold text-emerald-800 shadow-2xs sm:text-sm">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session()->has('error'))
            <div class="flex items-center gap-3 rounded-2xl border border-rose-200/90 bg-rose-50/90 px-4 py-3.5 text-xs font-semibold text-rose-800 shadow-2xs sm:text-sm">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

            {{-- Existing Roles Column --}}
            <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300 hover:border-slate-300/80">
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="text-sm font-extrabold tracking-tight text-[#073B65]">
                            System Roles
                        </h3>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            Configured access profiles in the portal
                        </p>
                    </div>

                    <span class="rounded-full border border-sky-200/80 bg-sky-50 px-2.5 py-0.5 text-[11px] font-extrabold text-[#075985]">
                        {{ $this->roles->count() }}
                    </span>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($this->roles as $role)
                        @php
                            $isSystemSuperAdmin = in_array($role->name, ['super-admin', 'Super Admin'], true);
                            $isActiveRole = $editingRoleId === $role->id;
                        @endphp

                        <div
                            wire:key="role-{{ $role->id }}"
                            class="flex items-center justify-between gap-3 px-5 py-4 transition-colors duration-150 sm:px-6 {{ $isActiveRole ? 'bg-sky-50/80 ring-1 ring-inset ring-[#019ed5]/30' : 'hover:bg-sky-50/40' }}"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $isSystemSuperAdmin ? 'bg-[#073B65] text-[#F4C542]' : 'bg-sky-50 text-[#019ed5] ring-1 ring-sky-200/70' }}">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                    </span>

                                    <h4 class="truncate text-sm font-bold text-[#073B65]">
                                        {{ \Illuminate\Support\Str::headline($role->name) }}
                                    </h4>

                                    @if ($isSystemSuperAdmin)
                                        <span class="rounded-full bg-[#073B65] px-2 py-0.5 text-[10px] font-bold tracking-wide text-[#F4C542]">
                                            System Role
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-2 pl-9 text-[11px] font-semibold text-slate-500">
                                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-slate-600">
                                        {{ $role->permissions_count }} {{ \Illuminate\Support\Str::plural('permission', $role->permissions_count) }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-sky-50 px-2 py-0.5 text-[#075985]">
                                        {{ $role->users_count }} {{ \Illuminate\Support\Str::plural('user', $role->users_count) }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5">
                                @if (! $isSystemSuperAdmin)
                                    @can('roles.edit')
                                        <button
                                            type="button"
                                            wire:click="editRole({{ $role->id }})"
                                            class="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-[#073B65] shadow-2xs transition-all duration-150 hover:border-[#019ed5] hover:bg-sky-50"
                                        >
                                            Edit
                                        </button>
                                    @endcan

                                    @can('roles.delete')
                                        <button
                                            type="button"
                                            wire:click="deleteRole({{ $role->id }})"
                                            wire:confirm="Are you sure you want to delete this role?"
                                            class="cursor-pointer rounded-xl border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-bold text-rose-700 shadow-2xs transition-all duration-150 hover:bg-rose-100"
                                        >
                                            Delete
                                        </button>
                                    @endcan
                                @else
                                    <span class="rounded-lg border border-slate-200/80 bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                        Locked
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-12 text-center">
                            <p class="text-xs font-bold text-[#073B65]">No roles found</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                Create a role to begin assigning module permissions.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Role Creation / Editing Column --}}
            <div class="xl:col-span-2">
                @if ($showForm)
                    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-lg shadow-slate-200/50 transition-all duration-300">
                        <div class="flex items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-7">
                            <div>
                                <div class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-sky-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#075985]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                                    {{ $editingRoleId ? 'Modify Access Profile' : 'New Access Profile' }}
                                </div>
                                <h3 class="mt-1.5 text-base font-extrabold text-[#073B65] sm:text-lg">
                                    {{ $editingRoleId ? 'Edit Role' : 'Create New Role' }}
                                </h3>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    Define a role identifier and choose the module permissions it grants.
                                </p>
                            </div>

                            <button
                                type="button"
                                wire:click="cancelForm"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 hover:text-[#073B65]"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Close</span>
                            </button>
                        </div>

                        <form wire:submit="saveRole" class="space-y-6 p-5 sm:p-7">

                            {{-- Role Name --}}
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#073B65]">
                                    Role Name
                                </label>

                                <input
                                    type="text"
                                    wire:model="name"
                                    placeholder="e.g. senior-complaints-officer"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-800 placeholder-slate-400 shadow-2xs outline-none transition focus:border-[#019ed5] focus:ring-4 focus:ring-[#019ed5]/15"
                                >

                                @error('name')
                                    <p class="mt-1.5 text-xs font-semibold text-rose-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                                <p class="mt-1.5 text-[11px] text-slate-400">
                                    Use a unique role slug, for example: <span class="font-semibold text-slate-500">complaints-supervisor</span>.
                                </p>
                            </div>

                            {{-- Permissions --}}
                            <div>
                                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-[#073B65]">
                                            Assign Permissions
                                        </h4>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            Select the system functions this role can access.
                                        </p>
                                    </div>

                                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-sky-200/80 bg-sky-50 px-3 py-1 text-xs font-extrabold text-[#075985]">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#019ed5]"></span>
                                        {{ count($selectedPermissions) }} selected
                                    </span>
                                </div>

                                <div class="space-y-4">
                                    @foreach ($this->permissionGroups as $group => $permissions)
                                        @php
                                            $groupSelected = $permissions
                                                ->pluck('name')
                                                ->intersect($selectedPermissions)
                                                ->count();
                                            $allGroupSelected = $groupSelected === $permissions->count();
                                        @endphp

                                        <div
                                            wire:key="permission-group-{{ $group }}"
                                            class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs"
                                        >
                                            {{-- Module Header --}}
                                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-4 py-3">
                                                <div class="flex items-center gap-2.5">
                                                    <span class="h-2 w-2 rounded-full {{ $groupSelected > 0 ? 'bg-[#019ed5]' : 'bg-slate-300' }}"></span>
                                                    <div>
                                                        <h5 class="text-xs font-extrabold uppercase tracking-wide text-[#073B65]">
                                                            {{ \Illuminate\Support\Str::headline($group) }}
                                                        </h5>
                                                        <p class="mt-0.5 text-[11px] font-medium text-slate-500">
                                                            {{ $groupSelected }} of {{ $permissions->count() }} permissions enabled
                                                        </p>
                                                    </div>
                                                </div>

                                                <button
                                                    type="button"
                                                    wire:click="toggleGroup('{{ $group }}')"
                                                    class="cursor-pointer rounded-lg border px-2.5 py-1 text-[11px] font-bold transition {{ $allGroupSelected ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-sky-200/80 bg-sky-50 text-[#075985] hover:bg-[#073B65] hover:text-white' }}"
                                                >
                                                    {{ $allGroupSelected ? 'Deselect All' : 'Select All' }}
                                                </button>
                                            </div>

                                            {{-- Permission Checkboxes --}}
                                            <div class="grid grid-cols-1 gap-2.5 p-4 sm:grid-cols-2">
                                                @foreach ($permissions as $permission)
                                                    @php
                                                        $isChecked = in_array($permission->name, $selectedPermissions, true);
                                                    @endphp

                                                    <label
                                                        wire:key="permission-{{ $permission->id }}"
                                                        class="flex cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-2.5 transition-all duration-150 {{ $isChecked ? 'border-[#019ed5]/50 bg-sky-50/60 text-[#073B65] shadow-2xs' : 'border-slate-200/70 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50/70' }}"
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            wire:model.live="selectedPermissions"
                                                            value="{{ $permission->name }}"
                                                            class="h-4 w-4 rounded border-slate-300 text-[#073B65] focus:ring-[#019ed5]"
                                                        >

                                                        <span class="text-xs font-bold">
                                                            {{ \Illuminate\Support\Str::headline(
                                                                \Illuminate\Support\Str::after($permission->name, '.')
                                                            ) }}
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @error('selectedPermissions')
                                    <p class="mt-2 text-xs font-semibold text-rose-600">
                                        {{ $message }}
                                    </p>
                                @enderror

                                @error('selectedPermissions.*')
                                    <p class="mt-2 text-xs font-semibold text-rose-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Actions --}}
                            <div class="flex flex-col-reverse gap-2.5 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    wire:click="cancelForm"
                                    class="cursor-pointer rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50"
                                >
                                    Cancel
                                </button>

                                <button
                                    type="submit"
                                    wire:loading.attr="disabled"
                                    class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-6 py-2.5 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65] disabled:opacity-50"
                                >
                                    <span wire:loading.remove wire:target="saveRole">
                                        {{ $editingRoleId ? 'Update Role' : 'Save Role' }}
                                    </span>

                                    <span wire:loading wire:target="saveRole">
                                        Saving...
                                    </span>
                                </button>
                            </div>

                        </form>
                    </div>
                @else
                    {{-- Empty State --}}
                    <div class="flex min-h-[380px] flex-col items-center justify-center rounded-3xl border border-dashed border-slate-300/90 bg-white px-6 py-12 text-center shadow-lg shadow-slate-200/40">
                        <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-[#073B65] to-[#0a4d82] text-[#F4C542] shadow-md shadow-[#073B65]/20">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                class="h-8 w-8"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                />
                            </svg>
                        </div>

                        <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200/80 bg-sky-50 px-3 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#075985]">
                            Access Control Workspace
                        </span>

                        <h3 class="mt-2.5 text-lg font-extrabold text-[#073B65]">
                            Manage Role Permissions
                        </h3>

                        <p class="mt-2 max-w-md text-xs leading-relaxed text-slate-500 sm:text-sm">
                            Select an existing role from the left directory to adjust its permissions, or create a new role to govern access across system modules.
                        </p>

                        @can('roles.create')
                            <button
                                type="button"
                                wire:click="createRole"
                                class="mt-6 inline-flex cursor-pointer items-center gap-2 rounded-xl bg-gradient-to-r from-[#073B65] to-[#0a4d82] px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-[#073B65]/20 transition-all duration-150 hover:from-[#052e50] hover:to-[#073B65]"
                            >
                                <svg class="h-4 w-4 text-[#F4C542]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Create New Role</span>
                            </button>
                        @endcan
                    </div>
                @endif
            </div>

        </div>

    </main>
</div>