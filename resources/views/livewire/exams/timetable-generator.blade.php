<div>
    <x-ui.page-header :title="__('Generate exam timetable')" :description="($cycle['name'] ?? '').' · '.($scopeLabel ?? __('All subjects of the chosen departments')).' · '.__('No student gets two exams at once, in this cycle or another cycle of the term.')" :back="route('exam-cycles.show', ['cycle' => $cycleId, 'tab' => 'timetable'])" :back-label="$cycle['name'] ?? __('Exam cycle')">
        @if ($approved !== null)
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="printer" :href="$printUrl" target="_blank" rel="noopener">{{ __('Print') }}</x-ui.button>
                <x-ui.button icon="download" :href="$downloadUrl">{{ __('Download PDF') }}</x-ui.button>
            </x-slot:actions>
        @elseif ($draft !== null && $draft['rows'] !== [])
            <x-slot:actions>
                <x-ui.button icon="check" wire:click="approve" :disabled="! $canApprove" wire:confirm="{{ $scopeLabel ? __('Approve this timetable for :s? It replaces only the exams of this course and semester in this cycle.', ['s' => $scopeLabel]) : __('Save this as the exam timetable? It replaces the exams already scheduled in this cycle.') }}" loading="approve">{{ __('Approve timetable') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="generate" class="h-fit space-y-4">
            <x-ui.card :title="__('What')" :description="__('Every subject of the chosen course and semester in the approved curriculum. Subjects of other semesters are never mixed in.')">
                <div class="space-y-4">
                    <x-ui.select :label="__('Course')" wire:model.live="programmeId" :options="$programmes" :placeholder="__('Choose a course…')" />
                    @if ($programmeId !== '')
                        <x-ui.select :label="__('Semester')" wire:model.live="semester" :options="$semesterOptions" :placeholder="__('Choose…')" required />
                    @else
                        <div>
                            <p class="mb-2 text-sm font-medium text-ink">{{ __('Or by departments (all semesters)') }}</p>
                            <div class="grid gap-1.5">
                                @foreach ($departmentOptions as $department)
                                    <x-ui.checkbox wire:key="dep-{{ $department['id'] }}" wire:model="departments" value="{{ $department['id'] }}" :label="$department['name']" />
                                @endforeach
                            </div>
                            <p class="mt-2 text-xs text-ink-muted">{{ __('None ticked means every department.') }}</p>
                        </div>
                    @endif
                </div>
                @if ($excluded !== [])
                    <p class="mt-3 text-xs text-warning">{{ trans_choice(':n subject left out|:n subjects left out', count($excluded), ['n' => count($excluded)]) }}</p>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('When')">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.date-picker :label="__('From')" wire:model="form.from" required />
                        <x-ui.date-picker :label="__('To')" wire:model="form.to" required />
                    </div>
                    <div>
                        <p class="mb-1.5 text-sm font-medium text-ink">{{ __('Sessions each day') }}</p>
                        <div class="space-y-2">
                            @foreach ($sessions as $i => $session)
                                <div wire:key="ses-{{ $i }}" class="flex items-end gap-2">
                                    <x-ui.input type="time" class="flex-1" :label="$i === 0 ? __('Starts') : null" :aria-label="__('Session :n starts', ['n' => $i + 1])" wire:model="sessions.{{ $i }}.starts_at" />
                                    <x-ui.input type="time" class="flex-1" :label="$i === 0 ? __('Ends') : null" :aria-label="__('Session :n ends', ['n' => $i + 1])" wire:model="sessions.{{ $i }}.ends_at" />
                                    <x-ui.button variant="ghost" square icon="x" :label="__('Remove session')" wire:click="removeSession({{ $i }})" :disabled="count($sessions) === 1" />
                                </div>
                            @endforeach
                        </div>
                        @if (count($sessions) < 4)<x-ui.button variant="link" size="sm" icon="plus" wire:click="addSession" class="mt-2">{{ __('Add a session') }}</x-ui.button>@endif
                    </div>
                    <x-ui.select :label="__('Free days between a student\'s exams')" wire:model="form.gap_days" :options="[0 => __('None (different sessions only)'), 1 => '1', 2 => '2', 3 => '3']" />
                    <x-ui.switch wire:model="form.sundays" :label="__('Use Sundays')" :description="__('Holidays from the academic calendar are always skipped.')" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Saving')">
                <div class="space-y-4">
                    <x-ui.input type="number" min="1" :label="__('Max marks for new exams')" wire:model="form.max_marks" :hint="__('Exams already scheduled keep their marks.')" />
                    <x-ui.switch wire:model="form.keep_existing" :label="__('Keep exams already scheduled')" />
                </div>
            </x-ui.card>
            <x-ui.button type="submit" icon="wand-sparkles" loading="generate" class="w-full">{{ $draft ? __('Generate again') : __('Generate draft') }}</x-ui.button>
        </form>

        <div class="space-y-4 lg:col-span-2">
            @if ($approved !== null)
                <x-ui.alert tone="success" :title="__('Timetable approved for :s', ['s' => $scopeLabel])">{{ __('The exams are saved in this cycle. Print the official timetable or download it as a PDF; other courses and semesters can be planned next.') }}</x-ui.alert>
            @endif
            @if ($draft === null)
                <x-ui.empty-state icon="calendar-range" :title="__('No draft yet')" :description="__('Choose the course, semester, dates and sessions, then generate. Nothing is saved until you approve.')" />
            @else
                <div class="grid gap-3 sm:grid-cols-4">
                    <x-ui.stat :label="__('Subjects placed')" :value="count($draft['rows']).' / '.($draft['subjects'] ?? count($draft['rows']))" icon="calendar-check" :tone="$draft['unplaced'] === [] ? 'success' : 'warning'" />
                    <x-ui.stat :label="__('Exam days used')" :value="$byDay->count()" icon="calendar-days" />
                    <x-ui.stat :label="__('Clashes')" :value="$blocking" icon="triangle-alert" :tone="$blocking > 0 ? 'danger' : 'success'" />
                    <x-ui.stat :label="__('Over hall capacity')" :value="count($draft['over_capacity'] ?? [])" icon="armchair" :tone="($draft['over_capacity'] ?? []) !== [] ? 'warning' : 'success'" />
                </div>

                @if ($draft['unplaced'] !== [])
                    <x-ui.card :title="__('Not placed yet')" :description="__('Every subject needs a date before saving. Widen the dates, add a session or allow fewer free days, or leave a subject out.')" :padding="false">
                        @foreach ($draft['unplaced'] as $subject)
                            <div wire:key="un-{{ $subject['id'] }}" class="flex items-center justify-between gap-3 border-b border-line px-4 py-2.5 text-sm last:border-0">
                                <span><span class="font-medium text-ink">{{ $subject['code'] }}</span> <span class="text-ink-muted">{{ $subject['title'] }} · {{ trans_choice(':n student|:n students', $subject['students'], ['n' => $subject['students']]) }}</span></span>
                                <x-ui.button size="sm" variant="ghost" icon="circle-minus" wire:click="toggleExcluded('{{ $subject['id'] }}')">{{ __('Leave out') }}</x-ui.button>
                            </div>
                        @endforeach
                    </x-ui.card>
                @endif
                @if (($draft['hall_capacity'] ?? 0) === 0)
                    <x-ui.alert tone="info">{{ __('No exam halls are set up (Rooms → type "Exam hall"), so seating capacity is not checked.') }}</x-ui.alert>
                @endif
                @foreach ($draft['over_capacity'] ?? [] as $over)
                    <x-ui.alert wire:key="oc-{{ $over['date'] }}-{{ $over['session'] }}" tone="warning">{{ __(':d, :s: :n students but exam halls seat :c.', ['d' => \App\Support\Format::date($over['date'], 'D, d M'), 's' => $sessionOptions[$over['session']] ?? '', 'n' => $over['students'], 'c' => $over['capacity']]) }}</x-ui.alert>
                @endforeach

                <p class="flex items-start gap-2 text-xs text-ink-muted"><x-ui.icon name="info" class="mt-0.5 size-3.5 shrink-0" />{{ __('Subjects in the same session are written by different classes, so no student has two exams at once. A student who would is marked in red.') }}</p>

                @foreach ($byDay as $date => $exams)
                    <x-ui.card wire:key="day-{{ $date }}" :title="\App\Support\Format::date($date, 'l, d M Y')" :padding="false">
                        @foreach ($exams as $exam)
                            @php($index = collect($draft['rows'])->search(fn ($r) => $r['course']['id'] === $exam['course']['id']))
                            @php($clash = ($exam['conflicts']['same_session'] ?? 0) > 0 || ($exam['other_cycles'] ?? []) !== [])
                            <div wire:key="ex-{{ $exam['course']['id'] }}" @class(['flex flex-wrap items-center gap-3 border-b border-line px-4 py-2.5 text-sm last:border-0', 'bg-danger/5' => $clash, 'bg-warning/5' => ! $clash && $exam['conflicts'] !== null])>
                                <span class="min-w-0 flex-1">
                                    <span class="font-medium text-ink">{{ $exam['course']['code'] }}</span> <span class="text-ink-muted">{{ $exam['course']['title'] }}</span>
                                    @if (($exam['source'] ?? '') === 'curriculum')<x-ui.badge size="sm" tone="neutral">{{ __('from curriculum') }}</x-ui.badge>@endif
                                    <span class="block text-xs text-ink-subtle">{{ trans_choice(':n student|:n students', $exam['students'], ['n' => $exam['students']]) }}@if (($exam['groups'] ?? []) !== []) · {{ implode(', ', $exam['groups']) }}@endif
                                        @if (($exam['conflicts']['same_session'] ?? 0) > 0)
                                            · <span class="text-danger">{{ __(':n with another exam in this session', ['n' => $exam['conflicts']['same_session']]) }}</span>
                                        @elseif (($exam['conflicts']['too_close'] ?? 0) > 0)
                                            · <span class="text-warning">{{ __(':n without a free day', ['n' => $exam['conflicts']['too_close']]) }}</span>
                                        @endif
                                        @foreach ($exam['other_cycles'] ?? [] as $other)
                                            · <span wire:key="oc-{{ $exam['course']['id'] }}-{{ $loop->index }}" class="text-danger">{{ __('clashes with :e (:n students)', ['e' => $other['exam'], 'n' => $other['students']]) }}</span>
                                        @endforeach
                                    </span>
                                </span>
                                <select class="cos-control cos-control-sm" aria-label="{{ __('Day for :c', ['c' => $exam['course']['code']]) }}" wire:change="move({{ $index }}, 'date', $event.target.value)">
                                    @foreach ($dayOptions as $value => $label)<option wire:key="do-{{ $exam['course']['id'] }}-{{ $value }}" value="{{ $value }}" @selected($value === $exam['date'])>{{ $label }}</option>@endforeach
                                </select>
                                <select class="cos-control cos-control-sm" aria-label="{{ __('Session for :c', ['c' => $exam['course']['code']]) }}" wire:change="move({{ $index }}, 'session', $event.target.value)">
                                    @foreach ($sessionOptions as $value => $label)<option wire:key="so-{{ $exam['course']['id'] }}-{{ $value }}" value="{{ $value }}" @selected($value === $exam['session'])>{{ $label }}</option>@endforeach
                                </select>
                                <x-ui.button size="sm" variant="ghost" square icon="circle-minus" :label="__('Leave :c out', ['c' => $exam['course']['code']])" wire:click="toggleExcluded('{{ $exam['course']['id'] }}')" />
                            </div>
                        @endforeach
                    </x-ui.card>
                @endforeach
                @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
            @endif
        </div>
    </div>
</div>
