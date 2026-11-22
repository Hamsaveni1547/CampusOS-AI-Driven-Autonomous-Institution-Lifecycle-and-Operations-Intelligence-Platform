<?php

namespace App\Livewire\Admin\Roles;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Create or edit a role on its own page. Built-in roles (HOD, Faculty…) can be changed for this college: only what
 * they may do, not their name or scope; changes from the default are marked and can be reset. A permission you do
 * not hold yourself cannot be granted or removed, and its box is locked with the reason.
 */
#[Layout('layouts::app')]
#[Title('Role')]
class Editor extends Component
{
    use InteractsWithApi;

    #[Locked]
    public ?string $roleId = null;

    /** @var array<string, mixed> */
    public array $form = ['display_name' => '', 'description' => '', 'is_department_scoped' => false, 'is_active' => true, 'permissions' => []];

    public string $search = '';

    public function mount(?string $role = null): void
    {
        $this->roleId = $role;

        if ($role !== null) {
            $data = $this->role();
            $this->form = [
                'display_name' => $data['display_name'], 'description' => (string) $data['description'],
                'is_department_scoped' => (bool) $data['is_department_scoped'], 'is_active' => (bool) $data['is_active'],
                'permissions' => array_values($data['permissions'] ?? []),
            ];
        }
    }

    /**
     * Tick or untick every permission of a module that you hold.
     *
     * @param  list<string>  $names
     */
    public function toggleModule(array $names, bool $on): void
    {
        $names = array_values(array_filter($names, fn (string $name) => $this->can($name)));
        $current = (array) $this->form['permissions'];
        $this->form['permissions'] = array_values($on ? array_unique([...$current, ...$names]) : array_diff($current, $names));
    }

    public function save(): void
    {
        if (! $this->can('identity.roles.manage')) {
            return;
        }

        $role = $this->roleId !== null ? $this->role() : null;
        $builtIn = (bool) ($role['is_system'] ?? false);
        $this->validate(['form.display_name' => 'required|string|max:120', 'form.description' => 'nullable|string|max:500']);
        $permissions = array_values((array) $this->form['permissions']);
        $roles = $this->api()->endpoint('roles');
        $data = $builtIn
            ? ['description' => $this->form['description'] ?: null, 'permissions' => $permissions]
            : ['display_name' => trim($this->form['display_name']), 'description' => $this->form['description'] ?: null, 'is_department_scoped' => (bool) $this->form['is_department_scoped'], 'permissions' => $permissions]
                + ($this->roleId !== null ? ['is_active' => (bool) $this->form['is_active']] : []);

        $this->callApi(
            fn () => $this->roleId !== null ? $roles->update($this->roleId, $data) : $roles->create($data),
            fieldMap: ['display_name' => 'form.display_name', 'permissions' => 'form.permissions'],
            onSuccess: function ($saved) use ($builtIn): void {
                $this->toast('success', $builtIn ? __('Role changed for this college') : ($this->roleId ? __('Role updated') : __('Role created')));
                // The first change to a built-in role makes this college's own version, with a new id.
                $this->redirectRoute('roles.edit', ['role' => $saved->data('id')], navigate: true);
            },
        );
    }

    public function resetToDefault(): void
    {
        $this->callApi(fn () => $this->api()->post('roles/'.$this->roleId.'/reset'), onSuccess: function ($response): void {
            $this->toast('success', __('Back to the built-in permissions'));
            $this->redirectRoute('roles.edit', ['role' => $response->data('id')], navigate: true);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function role(): array
    {
        return (array) $this->api()->withoutCache(fn () => $this->api()->endpoint('roles')->find((string) $this->roleId));
    }

    public function render(): View
    {
        $role = $this->roleId !== null ? $this->role() : null;
        $search = mb_strtolower(trim($this->search));
        $modules = collect((array) ($this->api()->get('permissions', memoize: true)->data() ?? []))
            ->map(fn (array $m) => [...$m, 'permissions' => array_values(array_filter($m['permissions'], fn (array $p) => $search === '' || str_contains(mb_strtolower($p['name'].' '.$p['description'].' '.$m['module']), $search)))])
            ->filter(fn (array $m) => $m['permissions'] !== [])->values()->all();
        $canManage = $this->can('identity.roles.manage');
        $locked = $canManage && ($role === null || ! in_array($role['name'], ['institution_admin', 'applicant'], true)) ? false : true;

        return view('livewire.admin.roles.editor', [
            'role' => $role, 'modules' => $modules, 'canManage' => $canManage, 'locked' => $locked,
            'builtIn' => (bool) ($role['is_system'] ?? false),
            'added' => $role['changes']['added'] ?? [], 'removed' => $role['changes']['removed'] ?? [],
            'held' => fn (string $name) => $this->can($name),
        ])->title($role['display_name'] ?? __('New role'));
    }
}
