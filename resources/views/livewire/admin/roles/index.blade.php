<div>
    <x-ui.page-header :title="__('Roles & permissions')" :description="__('Open a role to see what it may do. Built-in roles can be changed for this college and reset to default.')">
        <x-slot:actions>
            @canapi('identity.roles.manage')
                <x-ui.button icon="plus" :href="route('roles.create')" wire:navigate>{{ __('New role') }}</x-ui.button>
            @endcanapi
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.table :empty="$roles === []">
        <x-slot:head>
            <x-ui.th>{{ __('Role') }}</x-ui.th>
            <x-ui.th>{{ __('Type') }}</x-ui.th>
            <x-ui.th>{{ __('Permissions') }}</x-ui.th>
            <x-ui.th>{{ __('Holders') }}</x-ui.th>
            <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
        </x-slot:head>
        @foreach ($roles as $role)
            <x-ui.tr wire:key="role-{{ $role['id'] }}">
                <x-ui.td primary>
                    <a href="{{ route('roles.edit', $role['id']) }}" wire:navigate class="text-left font-medium text-ink hover:underline">{{ $role['display_name'] }}</a>
                    @if ($role['description'])<p class="text-xs text-ink-muted">{{ $role['description'] }}</p>@endif
                </x-ui.td>
                <x-ui.td :label="__('Type')">
                    <div class="flex flex-wrap gap-1">
                        <x-ui.badge size="sm" :tone="$role['is_system'] ? 'neutral' : 'primary'">{{ $role['is_system'] ? __('Built-in') : __('Custom') }}</x-ui.badge>
                        @if ($role['is_customised'] ?? false)<x-ui.badge size="sm" tone="warning">{{ __('Changed') }}</x-ui.badge>@endif
                        @if ($role['is_department_scoped'])<x-ui.badge size="sm" tone="info">{{ __('Department') }}</x-ui.badge>@endif
                        @unless ($role['is_active'])<x-ui.status-badge status="inactive" size="sm" />@endunless
                    </div>
                </x-ui.td>
                <x-ui.td :label="__('Permissions')">{{ count($role['permissions'] ?? []) }}</x-ui.td>
                <x-ui.td :label="__('Holders')">{{ $role['active_assignments_count'] ?? 0 }}</x-ui.td>
                <x-ui.td class="text-right">
                    @if (! $role['is_system'] && ($role['active_assignments_count'] ?? 0) === 0)
                        @canapi('identity.roles.manage')
                            <x-ui.button size="sm" variant="ghost" icon="trash-2" wire:click="askDelete('{{ $role['id'] }}')" :aria-label="__('Delete')" />
                        @endcanapi
                    @endif
                </x-ui.td>
            </x-ui.tr>
        @endforeach
        <x-slot:emptyState><x-ui.empty-state compact icon="shield" :title="__('No roles')" /></x-slot:emptyState>
    </x-ui.table>


    <x-ui.confirm-dialog name="delete-role" :title="__('Delete this role?')" :confirm-label="__('Delete')" action="delete">
        {{ __('Only roles that nobody holds can be deleted.') }}
    </x-ui.confirm-dialog>
</div>
