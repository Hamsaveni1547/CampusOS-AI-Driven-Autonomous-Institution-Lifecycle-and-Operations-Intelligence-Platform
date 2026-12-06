<div>
    <x-ui.page-header :title="$timetable['section']['batch'].' · '.$timetable['section']['name']" :description="$timetable['term']['name'].' · '.$timetable['template']['name']" :back="route('timetables.index')" :back-label="__('Timetables')">
        <x-slot:meta>
            <x-ui.status-badge :status="$timetable['status']" />
            @if ($timetable['published_at'])<span class="text-xs text-ink-muted">v{{ $timetable['version'] }} · {{ __('by :name', ['name' => $timetable['published_by']]) }}</span>@endif
        </x-slot:meta>
        <x-slot:actions>
            @if ($can['publish'])
                @if ($timetable['status'] === 'published')
                    <x-ui.button variant="secondary" icon="pencil" wire:click="unpublish" wire:confirm="{{ __('Take back to draft? Students and teachers will not see it until it is published again.') }}">{{ __('Edit') }}</x-ui.button>
                @else
                    <x-ui.button icon="send" wire:click="publish" loading="publish">{{ __('Publish') }}</x-ui.button>
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($timetable['clashes'] !== [])
        <x-ui.alert class="mb-6" tone="danger" :title="__('Clashes to fix before publishing')">
            @foreach ($timetable['clashes'] as $clash)
                <p wire:key="lp1-{{ $loop->index }}">{{ $days[$clash['day_of_week']] ?? $clash['day_of_week'] }} {{ $clash['slot'] }}: {{ match ($clash['kind']) { 'teacher' => __('teacher also booked for :with', ['with' => $clash['with']]), 'lab_time' => __(':with (same semester) has a lab at the same time', ['with' => $clash['with']]), default => __('room also booked for :with', ['with' => $clash['with']]) } }}</p>
            @endforeach
        </x-ui.alert>
    @endif
    @if ($this->errorFrom('publish', 'unpublish'))<x-ui.alert class="mb-6" tone="danger">{{ $formError }}</x-ui.alert>@endif

    <div class="mb-6 overflow-x-auto rounded-lg border border-line bg-surface">
        <table class="w-full min-w-[720px] border-collapse text-sm">
            <thead>
                <tr class="bg-surface-muted/60">
                    <th class="w-20 border-b border-line px-3 py-2 text-left text-xs font-medium text-ink-muted"></th>
                    @foreach ($timetable['slots'] as $slot)
                        <th wire:key="h-{{ $slot['id'] }}" class="border-b border-l border-line px-2 py-2 text-left text-xs font-medium text-ink-muted">
                            {{ $slot['label'] }}<span class="block font-mono font-normal">{{ $slot['starts_at'] }}–{{ $slot['ends_at'] }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($days as $day => $dayLabel)
                    <tr wire:key="d-{{ $day }}">
                        <th class="border-b border-line px-3 py-2 text-left text-xs font-semibold text-ink">{{ $dayLabel }}</th>
                        @foreach ($timetable['slots'] as $slot)
                            @php($cellEntries = $grid->get($day.'-'.$slot['id'], collect()))
                            @php($batchPeriod = $cellEntries->isNotEmpty() && $cellEntries->every(fn ($e) => ($e['lab_batch'] ?? null) !== null))
                            <td wire:key="c-{{ $day }}-{{ $slot['id'] }}" @class(['h-16 border-b border-l border-line p-1 align-top', 'bg-surface-muted/50' => $slot['is_break']])>
                                @if ($slot['is_break'])
                                    <span class="block text-center text-xs text-ink-subtle">{{ $slot['label'] }}</span>
                                @elseif ($cellEntries->isNotEmpty())
                                    <div class="space-y-1">
                                        @foreach ($cellEntries as $entry)
                                            <button type="button" wire:key="ce-{{ $entry['id'] }}" @if ($can['manage']) wire:click="openCell({{ $day }}, '{{ $slot['id'] }}', '{{ $entry['id'] }}')" @endif
                                                @class(['w-full rounded-md px-2 py-1 text-left', 'h-full' => ! $batchPeriod, 'bg-primary-soft hover:ring-1 hover:ring-primary' => ! in_array($entry['id'], $clashIds, true), 'bg-danger-soft ring-1 ring-danger' => in_array($entry['id'], $clashIds, true), 'cursor-default' => ! $can['manage']])>
                                                <span class="flex items-center justify-between gap-1 font-mono text-xs font-semibold text-primary-ink">{{ ($entry['lab_batch']['name'] ?? null) ? $entry['lab_batch']['name'].' · ' : '' }}{{ $entry['course']['code'] }}@if ($entry['is_locked'] ?? false)<x-ui.icon name="lock" class="size-3" :label="__('Locked')" />@endif</span>
                                                <span class="block truncate text-xs text-ink">{{ $entry['teacher']['name'] ?? __('No teacher') }}</span>
                                                <span class="block text-[11px] text-ink-muted">{{ $entry['room']['code'] ?? '' }}@if ($entry['component'] !== 'theory') · {{ \App\Support\Format::label($entry['component']) }}@endif</span>
                                            </button>
                                        @endforeach
                                        @if ($can['manage'] && $batchPeriod && $cellEntries->count() < count($batchOptions))
                                            <button type="button" wire:click="openCell({{ $day }}, '{{ $slot['id'] }}', null, true)" class="w-full rounded-md border border-dashed border-line px-2 py-0.5 text-[11px] text-ink-muted hover:bg-surface-muted hover:text-ink">{{ __('+ lab for another batch') }}</button>
                                        @endif
                                    </div>
                                @elseif ($can['manage'])
                                    <button type="button" wire:click="openCell({{ $day }}, '{{ $slot['id'] }}')" class="flex h-full w-full items-center justify-center rounded-md text-ink-subtle hover:bg-surface-muted hover:text-ink" aria-label="{{ __('Add class') }}"><x-ui.icon name="plus" /></button>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-ui.card :title="__('Periods per week')" :description="__('Planned in this timetable compared with the hours allocated to each course.')" :padding="false">
        @forelse ($timetable['planned_hours'] as $row)
            <div wire:key="ph-{{ $row['class_id'] }}" class="flex items-center gap-3 border-b border-line px-5 py-2.5 text-sm last:border-0">
                <span class="min-w-0 flex-1 truncate text-ink">{{ $row['course'] }}</span>
                <span @class(['font-medium', 'text-success' => $row['planned'] === $row['allocated'] && $row['allocated'] > 0, 'text-warning' => $row['planned'] !== $row['allocated']])>{{ $row['planned'] }} / {{ $row['allocated'] }}</span>
            </div>
        @empty
            <p class="px-5 py-4 text-sm text-ink-muted">{{ __('No courses are offered to this section yet.') }}</p>
        @endforelse
    </x-ui.card>

    @if ($can['manage'])
        <x-ui.modal name="cell-form" :title="($days[$cell['day_of_week']] ?? '').' · '.(collect($timetable['slots'])->firstWhere('id', $cell['time_slot_id'])['label'] ?? '')" size="sm">
            <form wire:submit="saveCell" id="cell-form" class="space-y-4">
                <x-ui.select :label="__('Course')" wire:model.live="cell.offering_section_id" :options="$classOptions" :placeholder="__('Choose')" required />
                <x-ui.select :label="__('Teacher')" wire:model="cell.employee_id" :options="$teacherOptions" :placeholder="__('Allocated teacher')" optional />
                <x-ui.combobox :label="__('Room')" wire:model="cell.room_id" :options="$rooms" optional />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select :label="__('Part')" wire:model.live="cell.component" :options="['theory' => __('Theory'), 'lab' => __('Lab'), 'tutorial' => __('Tutorial')]" />
                    @if ($batchOptions !== [] && $cell['component'] === 'lab')
                        <x-ui.select :label="__('Lab batch')" wire:model="cell.lab_batch_id" :options="$batchOptions" :placeholder="__('Whole section')" optional :hint="__('Batches have their labs in the same period.')" />
                    @endif
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select :label="__('Day')" wire:model="cell.day_of_week" :options="$days" required :hint="$entryId ? __('Change to move the class.') : null" />
                    <x-ui.select :label="__('Period')" wire:model="cell.time_slot_id" :options="$slotOptions" required />
                </div>
                @if ($this->errorFrom('saveCell'))<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
            </form>
            <x-slot:footer>
                @if ($entryId)
                    <x-ui.button variant="ghost" class="text-danger" wire:click="clearCell" loading="clearCell">{{ __('Clear') }}</x-ui.button>
                    <x-ui.button variant="ghost" class="mr-auto" icon="lock" wire:click="toggleLock" loading="toggleLock">{{ (collect($timetable['entries'] ?? [])->firstWhere('id', $entryId)['is_locked'] ?? false) ? __('Unlock') : __('Lock') }}</x-ui.button>
                @endif
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'cell-form')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="cell-form" loading="saveCell">{{ __('Save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
