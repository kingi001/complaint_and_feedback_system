
<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

new class extends Component
{
    public string $name = '';

    public array $selectedPermissions = [];

    public ?int $editingRoleId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->authorize('roles.view');
    }

    #[Computed]
    public function roles()
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function permissionGroups()
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($permission) =>
                Str::before($permission->name, '.')
            );
    }

    public function createRole(): void
    {
        $this->authorize('roles.create');
        $this->authorize('permissions.assign');

        $this->resetForm();

        $this->showForm = true;
    }

    public function editRole(int $id): void
    {
        $this->authorize('roles.edit');
        $this->authorize('permissions.assign');

        $role = Role::with('permissions')->findOrFail($id);

        // Protect the primary system administrator role.
        abort_if($role->name === 'super-admin', 403);

        $this->editingRoleId = $role->id;
        $this->name = $role->name;

        $this->selectedPermissions = $role->permissions
            ->pluck('name')
            ->toArray();

        $this->showForm = true;

        unset($this->roles);
    }

    public function toggleGroup(string $group): void
    {
        $permissions = $this->permissionGroups
            ->get($group, collect())
            ->pluck('name')
            ->toArray();

        $allSelected = count(array_intersect(
            $permissions,
            $this->selectedPermissions
        )) === count($permissions);

        if ($allSelected) {
            $this->selectedPermissions = array_values(
                array_diff($this->selectedPermissions, $permissions)
            );
        } else {
            $this->selectedPermissions = array_values(
                array_unique(array_merge(
                    $this->selectedPermissions,
                    $permissions
                ))
            );
        }
    }

    public function saveRole(): void
    {
        $isEditing = $this->editingRoleId !== null;

        $this->authorize(
            $isEditing ? 'roles.edit' : 'roles.create'
        );

        $this->authorize('permissions.assign');

        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($this->editingRoleId),
            ],

            'selectedPermissions' => [
                'array',
            ],

            'selectedPermissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')
                    ->where('guard_name', 'web'),
            ],
        ]);

        DB::transaction(function () use ($validated, $isEditing) {

            if ($isEditing) {
                $role = Role::findOrFail($this->editingRoleId);

                abort_if($role->name === 'super-admin', 403);

                $role->update([
                    'name' => $validated['name'],
                ]);
            } else {
                $role = Role::create([
                    'name' => $validated['name'],
                    'guard_name' => 'web',
                ]);
            }

            $role->syncPermissions(
                $validated['selectedPermissions'] ?? []
            );
        });

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $this->resetForm();

        unset($this->roles);

        session()->flash(
            'success',
            $isEditing
                ? 'Role updated successfully.'
                : 'Role created successfully.'
        );
    }

    public function deleteRole(int $id): void
    {
        $this->authorize('roles.delete');

        $role = Role::findOrFail($id);

        // Protect the primary administrator role.
        abort_if($role->name === 'super-admin', 403);

        // Do not delete roles currently assigned to users.
        if ($role->users()->exists()) {
            session()->flash(
                'error',
                'This role is assigned to users and cannot be deleted.'
            );

            return;
        }

        $role->delete();

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        unset($this->roles);

        session()->flash('success', 'Role deleted successfully.');
    }

    public function cancelForm(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset([
            'name',
            'selectedPermissions',
            'editingRoleId',
            'showForm',
        ]);

        $this->resetValidation();
    }
};
