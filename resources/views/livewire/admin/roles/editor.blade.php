<div>
    <x-ui.page-header :title="$role['display_name'] ?? __('New role')" :description="$builtIn ? __('Built-in role. You can change what it may do in this college; its name and scope stay the same.') : __('A role made for this college.')" :back="route('roles.index')" :back-label="__('Roles & permissions')">
        <x-slot:meta>
            @if ($role)
                <x-ui.badge :tone="$builtIn ? 'neutral' : 'primary'">{{ $builtIn ? __('Built-in') : __('Custom') }}</x-ui.badge>
                @if ($role['is_customised'] ?? false)<x-ui.badge tone="warning">{{ __('Changed for this college') }}</x-ui.badge>@endif
            @endif
        </x-slot:meta>
        @if ($canManage && ! $locked)
            <x-slot:actions>
                @if ($role['is_customised'] ?? false)
                    <x-ui.button variant="secondary" icon="rotate-ccw" wire:click="resetToDefault" wire:confirm="{{ __('Go back to the built-in permissions for this role? Changes made for this college are removed.') }}" loading="resetToDefault">{{ __('Reset to default') }}</x-ui.button>
                @endif
                <x-ui.button icon="check" wire:click="save" loading="save">{{ __('Save') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($locked && $role)
        <x-ui.alert class="mb-6" tone="info">{{ $canManage ? __('The administrator and applicant roles cannot be changed, so nobody is locked out.') : __('You can view this role. Ask an administrator to change it.') }}</x-ui.alert>
    @endif
    @if ($added !== [] || $removed !== [])
        <x-ui.alert class="mb-6" tone="warning">{{ __('Changed from the built-in role: :a added, :r removed.', ['a' => count($added), 'r' => count($removed)]) }}</x-ui.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('About this role')" class="h-fit">
            <form wire:submit="save" class="space-y-4">
                <x-ui.input :label="__('Name')" wire:model="form.display_name" :disabled="$builtIn || $locked" required />
                <x-ui.textarea :label="__('Description')" wire:model="form.description" rows="3" :disabled="$locked" optional />
                <x-ui.switch wire:model="form.is_department_scoped" :disabled="$builtIn || $locked" :label="__('Department role')" :description="__('Given per department, like Head of Department.')" />
                @if ($role && ! $builtIn)
                    <x-ui.switch wire:model="form.is_active" :disabled="$locked" :label="__('Active')" />
                @endif
            </form>
            <p class="mt-4 text-xs text-ink-muted">{{ __('A locked box is a permission you do not have yourself: you cannot give it to others or take it away.') }}</p>
        </x-ui.card>

        <div class="space-y-3 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-ink">{{ __('Permissions') }} <span class="font-normal text-ink-muted">({{ count($form['permissions']) }})</span></h2>
                <div class="w-64"><x-ui.input type="search" wire:model.live.debounce.300ms="search" :placeholder="__('Search permissions…')" :aria-label="__('Search permissions')" /></div>
            </div>
            <div class="divide-y divide-line rounded-lg border border-line bg-surface">
                @forelse ($modules as $module)
                    @php($names = collect($module['permissions'])->pluck('name')->all())
                    @php($ticked = count(array_intersect($names, $form['permissions'])))
                    @php($moduleChanged = array_intersect($names, [...$added, ...$removed]) !== [])
                    <details wire:key="mod-{{ $module['module'] }}" class="group" @if ($ticked > 0 || $search !== '' || $moduleChanged) open @endif>
                        <summary class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-ink">
                            <span>{{ \App\Support\Format::label($module['module']) }} <span class="text-ink-muted">{{ $ticked }}/{{ count($names) }}</span>@if ($moduleChanged) <x-ui.badge size="sm" tone="warning">{{ __('changed') }}</x-ui.badge>@endif</span>
                            @if ($canManage && ! $locked)
                                <span class="flex gap-2 text-xs">
                                    <button type="button" class="text-primary-ink hover:underline" wire:click.stop="toggleModule({{ \Illuminate\Support\Js::from($names) }}, true)">{{ __('All') }}</button>
                                    <button type="button" class="text-ink-muted hover:underline" wire:click.stop="toggleModule({{ \Illuminate\Support\Js::from($names) }}, false)">{{ __('None') }}</button>
                                </span>
                            @endif
                        </summary>
                        <div class="grid gap-3 px-4 pb-4 sm:grid-cols-2">
                            @foreach ($module['permissions'] as $permission)
                                @php($own = $held($permission['name']))
                                <label wire:key="p-{{ $permission['name'] }}" class="flex items-start gap-2 text-sm" @unless ($own) title="{{ __('You do not have this permission, so you cannot grant or remove it.') }}" @endunless>
                                    <input type="checkbox" value="{{ $permission['name'] }}" wire:model="form.permissions" @disabled($locked || ! $canManage || ! $own)
                                        class="mt-0.5 size-4 rounded border-line-strong text-primary focus:ring-primary disabled:opacity-50">
                                    <span>
                                        <span class="block text-ink">{{ $permission['description'] ?: $permission['name'] }}
                                            @if (in_array($permission['name'], $added, true))<x-ui.badge size="sm" tone="success">{{ __('added') }}</x-ui.badge>@endif
                                            @if (in_array($permission['name'], $removed, true))<x-ui.badge size="sm" tone="danger">{{ __('removed') }}</x-ui.badge>@endif
                                            @unless ($own)<x-ui.icon name="lock" class="inline size-3 text-ink-subtle" />@endunless
                                        </span>
                                        <span class="block font-mono text-xs text-ink-subtle">{{ $permission['name'] }}@if ($permission['is_sensitive']) · <span class="text-warning">{{ __('sensitive') }}</span>@endif</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </details>
                @empty
                    <x-ui.empty-state compact icon="search-x" :title="__('No permission matches')" />
                @endforelse
            </div>
            @error('form.permissions')<p class="text-sm text-danger">{{ $message }}</p>@enderror
            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
        </div>
    </div>
</div>
