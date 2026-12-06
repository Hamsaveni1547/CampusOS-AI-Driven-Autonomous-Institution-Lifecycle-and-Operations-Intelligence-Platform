@php($dayNames = [1 => __('Mon'), 2 => __('Tue'), 3 => __('Wed'), 4 => __('Thu'), 5 => __('Fri'), 6 => __('Sat'), 7 => __('Sun')])
<div>
    <x-ui.page-header :title="__('Generate timetables')" :description="__('Builds clash-free draft timetables from faculty allocations, rooms, periods and teacher availability. Review them in the builder, then publish.')" :back="route('timetables.index')" :back-label="__('Timetables')">
        <x-slot:actions>
            @if ($semesterPdfUrl)
                <x-ui.button variant="secondary" icon="download" :href="$semesterPdfUrl">{{ __('Semester timetable PDF') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex gap-5 border-b border-line">
        @foreach (['generate' => __('Generate'), 'availability' => __('Teacher availability'), 'usage' => __('Utilisation')] as $key => $label)
            <x-ui.tab-link wire:key="tab-{{ $key }}" href="#" wire:click.prevent="$set('tab', '{{ $key }}')" :active="$tab === $key">{{ $label }}</x-ui.tab-link>
        @endforeach
    </div>

    @if ($tab === 'generate')
        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card :title="__('Options')">
                <form wire:submit="generate" class="space-y-4">
                    <x-ui.select :label="__('Academic year')" wire:model.live="year" :options="$years" :placeholder="__('Every year')" optional />
                    <x-ui.select :label="__('Academic term')" wire:model.live="form.term_id" :options="$terms" required />
                    <x-ui.select :label="__('Course')" wire:model.live="form.programme_id" :options="$programmes" :placeholder="__('Every programme')" optional :hint="__('Choose a programme and semester to generate all its sections and lab batches together.')" />
                    @if ($form['programme_id'] !== '')
                        <x-ui.select :label="__('Semester')" wire:model.live="form.semester" :options="$semesters" :placeholder="__('Every semester')" optional />
                    @else
                        <x-ui.select :label="__('Department')" wire:model.live="form.department_id" :options="$departments" :placeholder="__('Whole college')" optional :hint="__('Heads of department generate for their own department.')" />
                    @endif
                    <x-ui.input type="number" min="2" max="8" :label="__('Most periods a teacher takes in a day')" wire:model="form.max_per_day" required />
                    <x-ui.input type="number" :label="__('Seed (optional)')" wire:model="form.seed" optional :hint="__('Same seed gives the same result; leave empty for a fresh option.')" />
                    <x-ui.checkbox wire:model="form.overwrite" :label="__('Replace unlocked periods in draft timetables')" :description="__('Locked periods and published timetables are never changed.')" />
                    @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
                    <x-ui.button type="button" variant="secondary" icon="list-checks" block wire:click="loadPreview" loading="loadPreview">{{ __('Preview what will be scheduled') }}</x-ui.button>
                    @if ($readiness !== null && ! $readiness['ready'])
                        <x-ui.button type="submit" icon="wand-sparkles" block disabled>{{ __('Generate timetable') }}</x-ui.button>
                        <p class="text-xs text-danger">{{ trans_choice('Complete :count missing item first.|Complete :count missing items first.', $readiness['errors']) }}</p>
                    @else
                        <x-ui.button type="submit" icon="wand-sparkles" block loading="generate">{{ __('Generate timetable') }}</x-ui.button>
                    @endif
                </form>
            </x-ui.card>

            <div class="space-y-6 lg:col-span-2">
                @if ($readiness !== null)
                    <x-ui.card :title="__('Semester readiness')" :description="$readiness['ready'] ? __('Everything needed is in place.') : __('Complete these before generating.')" data-readiness>
                        <x-slot:actions>
                            @if ($readiness['ready'])
                                <x-ui.badge tone="success">{{ __('Ready') }}</x-ui.badge>
                            @else
                                <x-ui.badge tone="danger">{{ trans_choice(':count missing|:count missing', $readiness['errors']) }}</x-ui.badge>
                            @endif
                        </x-slot:actions>
                        <div class="space-y-4">
                            @foreach ($readiness['checks'] as $check)
                                <div wire:key="rc-{{ $check['key'] }}">
                                    <p class="flex items-center gap-2 text-sm font-medium text-ink">
                                        <x-ui.icon :name="$check['ok'] ? 'circle-check' : 'circle-x'" :class="$check['ok'] ? 'size-4 text-success' : 'size-4 text-danger'" />
                                        {{ __($check['title']) }}
                                    </p>
                                    @if ($check['items'] !== [])
                                        <ul class="ms-6 mt-1 list-disc space-y-0.5 text-sm">
                                            @foreach ($check['items'] as $item)
                                                <li @class(['text-danger' => $item['level'] === 'error', 'text-ink-muted' => $item['level'] !== 'error'])>{{ $item['message'] }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if (! $readiness['ready'])
                            <div class="mt-4 flex flex-wrap gap-2">
                                <x-ui.button size="sm" variant="secondary" icon="user-plus" :href="route('faculty-allocation.index', ['term' => $form['term_id'], 'programme' => $form['programme_id'], 'semester' => $form['semester']])">{{ __('Faculty allocation') }}</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" icon="split" :href="route('section-plan.index')">{{ __('Sections & lab batches') }}</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" icon="clipboard-list" :href="route('course-offerings.index')">{{ __('Course offerings') }}</x-ui.button>
                            </div>
                        @endif
                    </x-ui.card>
                @endif
                @if ($preview)
                    <x-ui.card :title="__('Preview')" :description="__(':w teaching weeks (:d working days, :h holidays) · :p periods a week · :c classrooms, :l laboratories', ['w' => $preview['term']['weeks'], 'd' => $preview['term']['working_days'], 'h' => $preview['term']['holidays'], 'p' => $preview['periods_per_week'], 'c' => $preview['rooms']['classrooms'], 'l' => $preview['rooms']['laboratories']])" :padding="false">
                        <x-slot:actions><x-ui.button size="sm" variant="ghost" icon="x" wire:click="$set('preview', null)">{{ __('Close') }}</x-ui.button></x-slot:actions>
                        <x-timetable.generation-warnings :warnings="$preview['warnings']" />
                        @forelse ($preview['sections'] as $s)
                            <div wire:key="pv-{{ $s['id'] }}" class="border-b border-line px-5 py-3 text-sm last:border-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-ink">{{ $s['name'] }}</span>
                                    <span class="text-ink-muted">· {{ trans_choice(':n student|:n students', $s['students'], ['n' => $s['students']]) }}</span>
                                    @foreach ($s['lab_batches'] as $b)
                                        <x-ui.badge wire:key="pvb-{{ $s['id'] }}-{{ $b['name'] }}" size="sm" tone="info">{{ $b['name'] }} · {{ $b['students'] }}</x-ui.badge>
                                    @endforeach
                                    @if ($s['published'])<x-ui.badge size="sm" tone="warning">{{ __('Published: will be skipped') }}</x-ui.badge>@endif
                                </div>
                                @foreach ($s['classes'] as $c)
                                    <p wire:key="pvc-{{ $s['id'] }}-{{ $loop->index }}" class="mt-1 text-xs text-ink-muted">{{ $c['course'] }}: {{ collect($c['teachers'])->map(fn ($t) => $t['name'].' ('.$t['component'].' '.$t['weekly_hours'].'h)')->implode(', ') ?: __('no teacher allocated') }}</p>
                                @endforeach
                            </div>
                        @empty
                            <p class="px-5 py-3 text-sm text-ink-muted">{{ __('No sections match. Check the programme, semester and the courses offered this term.') }}</p>
                        @endforelse
                    </x-ui.card>
                @endif

                @if ($result)
                    @php($r = $result['report'])
                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-ui.stat :label="__('Periods placed')" :value="$r['placed'].' / '.$r['required']" icon="calendar-check" :tone="$r['quality'] === 100 ? 'success' : 'warning'" />
                        <x-ui.stat :label="__('Quality')" :value="$r['quality'].'%'" icon="gauge" />
                        <x-ui.stat :label="__('Time taken')" :value="round($r['duration_ms'] / 1000, 1).' s'" icon="timer" :hint="__('Seed :s', ['s' => $result['seed']])" />
                    </div>

                    <x-ui.card :title="__('Sections')" :padding="false">
                        <x-timetable.generation-warnings :warnings="$r['warnings'] ?? []" />
                        @foreach ($r['sections'] as $s)
                            <div wire:key="gs-{{ $s['timetable_id'] }}" class="border-b border-line px-5 py-3 text-sm last:border-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span>
                                        <a href="{{ route('timetables.show', $s['timetable_id']) }}" wire:navigate class="font-medium text-ink hover:underline">{{ $s['section'] }}</a>
                                        @if (($s['lab_batches'] ?? []) !== [])<span class="text-xs text-ink-muted"> · {{ __('lab batches :list', ['list' => implode(', ', $s['lab_batches'])]) }}</span>@endif
                                    </span>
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
