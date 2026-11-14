@php($dayNames = [1 => __('Mon'), 2 => __('Tue'), 3 => __('Wed'), 4 => __('Thu'), 5 => __('Fri'), 6 => __('Sat'), 7 => __('Sun')])
<div>
    <x-ui.page-header :title="__('Generate timetables')" :description="__('Builds clash-free draft timetables from faculty allocations, rooms, periods and teacher availability. Review them in the builder, then publish.')" :back="route('timetables.index')" :back-label="__('Timetables')" />

    <div class="mb-6 flex gap-5 border-b border-line">
        @foreach (['generate' => __('Generate'), 'availability' => __('Teacher availability'), 'usage' => __('Utilisation')] as $key => $label)
            <x-ui.tab-link wire:key="tab-{{ $key }}" href="#" wire:click.prevent="$set('tab', '{{ $key }}')" :active="$tab === $key">{{ $label }}</x-ui.tab-link>
        @endforeach
    </div>

    @if ($tab === 'generate')
        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card :title="__('Options')">
                <form wire:submit="generate" class="space-y-4">
                    <x-ui.select :label="__('Term')" wire:model="form.term_id" :options="$terms" required />
                    <x-ui.select :label="__('Department')" wire:model="form.department_id" :options="$departments" :placeholder="__('Whole college')" optional :hint="__('Heads of department generate for their own department.')" />
                    <x-ui.input type="number" min="2" max="8" :label="__('Most periods a teacher takes in a day')" wire:model="form.max_per_day" required />
                    <x-ui.input type="number" :label="__('Seed (optional)')" wire:model="form.seed" optional :hint="__('Same seed gives the same result; leave empty for a fresh option.')" />
                    <x-ui.checkbox wire:model="form.overwrite" :label="__('Replace unlocked periods in draft timetables')" :description="__('Locked periods and published timetables are never changed.')" />
                    @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
                    <x-ui.button type="submit" icon="wand-sparkles" block loading="generate">{{ __('Generate') }}</x-ui.button>
                </form>
            </x-ui.card>

            <div class="space-y-6 lg:col-span-2">
                @if ($result)
                    @php($r = $result['report'])
                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-ui.stat :label="__('Periods placed')" :value="$r['placed'].' / '.$r['required']" icon="calendar-check" :tone="$r['quality'] === 100 ? 'success' : 'warning'" />
                        <x-ui.stat :label="__('Quality')" :value="$r['quality'].'%'" icon="gauge" />
                        <x-ui.stat :label="__('Time taken')" :value="round($r['duration_ms'] / 1000, 1).' s'" icon="timer" :hint="__('Seed :s', ['s' => $result['seed']])" />
                    </div>

                    <x-ui.card :title="__('Sections')" :padding="false">
                        @foreach ($r['sections'] as $s)
                            <div wire:key="gs-{{ $s['timetable_id'] }}" class="border-b border-line px-5 py-3 text-sm last:border-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <a href="{{ route('timetables.show', $s['timetable_id']) }}" wire:navigate class="font-medium text-ink hover:underline">{{ $s['section'] }}</a>
                                    <x-ui.badge size="sm" :tone="$s['unplaced'] ? 'warning' : 'success'">{{ $s['placed'] }} / {{ $s['required'] }}</x-ui.badge>
                                </div>
                                @foreach ($s['unplaced'] as $u)
                                    <p wire:key="gu-{{ $s['timetable_id'] }}-{{ $loop->index }}" class="mt-1 text-xs text-danger">{{ $u['course'] }} ({{ $u['component'] }}, {{ trans_choice(':n period|:n periods', $u['periods'], ['n' => $u['periods']]) }}): {{ $u['reason'] }}</p>
                                @endforeach
                            </div>
                        @endforeach
                        @foreach ($r['skipped'] as $s)
                            <div wire:key="gk-{{ $loop->index }}" class="border-b border-line px-5 py-3 text-sm text-ink-muted last:border-0">{{ $s['section'] }} · {{ $s['reason'] }}</div>
                        @endforeach
                    </x-ui.card>
                @else
                    <x-ui.empty-state icon="wand-sparkles" :title="__('No run selected')" :description="__('Choose options and press Generate, or open an earlier run below.')" />
                @endif

                <x-ui.card :title="__('Earlier runs')" :padding="false">
                    @forelse ($history as $g)
                        <button type="button" wire:key="gh-{{ $g['id'] }}" wire:click="show('{{ $g['id'] }}')" class="flex w-full items-center justify-between border-b border-line px-5 py-2.5 text-left text-sm last:border-0 hover:bg-surface-muted">
                            <span>{{ $g['term'] }} · {{ $g['department'] ?? __('Whole college') }}</span>
                            <span class="text-ink-muted">{{ $g['report']['placed'] ?? 0 }}/{{ $g['report']['required'] ?? 0 }} · {{ \App\Support\Format::date($g['created_at']) }}</span>
                        </button>
                    @empty
                        <p class="px-5 py-3 text-sm text-ink-muted">{{ __('No runs yet.') }}</p>
                    @endforelse
                </x-ui.card>
            </div>
        </div>
    @elseif ($tab === 'availability')
        <div class="mb-4 w-72"><x-ui.select wire:model.live="teacher" :options="$teachers" :placeholder="__('Choose a teacher…')" /></div>
        @if ($grid)
            <x-ui.card :title="__('When :n cannot teach', ['n' => $grid['employee']['name']])" :description="__('Tick the periods to keep free. The generator never places this teacher there.')">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr><th class="px-2 py-1"></th>@foreach ($grid['days'] as $d)<th wire:key="ad-{{ $d }}" class="px-2 py-1 text-xs text-ink-muted">{{ $dayNames[$d] }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($grid['slots'] as $slot)
                                <tr wire:key="as-{{ $slot['id'] }}" class="border-t border-line">
                                    <td class="whitespace-nowrap px-2 py-1 text-xs text-ink-muted">{{ $slot['label'] }} <span class="text-ink-subtle">{{ $slot['starts_at'] }}</span></td>
                                    @foreach ($grid['days'] as $d)
                                        <td wire:key="ac-{{ $slot['id'] }}-{{ $d }}" class="px-2 py-1 text-center">
                                            @unless ($slot['is_break'])<input type="checkbox" wire:model="cells.{{ $d }}:{{ $slot['id'] }}" class="size-4 accent-rose-600" aria-label="{{ $dayNames[$d] }} {{ $slot['label'] }}">@endunless
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-slot:footer><x-ui.button icon="save" wire:click="saveAvailability" loading="saveAvailability">{{ __('Save availability') }}</x-ui.button></x-slot:footer>
            </x-ui.card>
        @endif
    @else
        <div class="mb-4 flex flex-wrap gap-3">
            <div class="w-56"><x-ui.select wire:model.live="form.term_id" :options="$terms" /></div>
            <div class="w-40"><x-ui.select wire:model.live="usage" :options="['teacher' => __('Teachers'), 'room' => __('Rooms')]" /></div>
            <div class="w-56"><x-ui.select wire:model.live="form.department_id" :options="$departments" :placeholder="__('Whole college')" /></div>
        </div>
        @if ($usageData)
            <x-ui.card :title="$usage === 'teacher' ? __('Teacher load') : __('Room use')" :description="__('Periods a week out of :c available.', ['c' => $usageData['capacity']])" :padding="false">
                @forelse ($usageData['rows'] as $row)
                    <div wire:key="ur-{{ $row['id'] }}" class="flex items-center gap-3 border-b border-line px-5 py-2 text-sm last:border-0">
                        <span class="w-56 truncate text-ink">{{ $row['name'] }}</span>
                        <span class="h-2 flex-1 rounded-full bg-surface-muted"><span @class(['block h-2 rounded-full', 'bg-rose-500' => $row['percent'] >= 80, 'bg-violet-500' => $row['percent'] < 80 && $row['percent'] >= 20, 'bg-slate-400' => $row['percent'] < 20]) style="width: {{ min(100, $row['percent']) }}%"></span></span>
                        <span class="w-20 text-right text-ink-muted">{{ $row['used'] }} · {{ $row['percent'] }}%</span>
                    </div>
                @empty
                    <p class="px-5 py-3 text-sm text-ink-muted">{{ __('Nothing to show.') }}</p>
                @endforelse
            </x-ui.card>
        @endif
    @endif
</div>
