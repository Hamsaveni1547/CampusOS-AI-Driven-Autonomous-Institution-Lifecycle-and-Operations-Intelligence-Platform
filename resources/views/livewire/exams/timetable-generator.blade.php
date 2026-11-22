<div>
    <x-ui.page-header :title="__('Generate exam timetable')" :description="($cycle['name'] ?? '').' · '.__('No student gets two exams in one session, and each student gets the free days you choose between exams.')" :back="route('exam-cycles.show', ['cycle' => $cycleId, 'tab' => 'timetable'])" :back-label="$cycle['name'] ?? __('Exam cycle')">
        @if ($draft !== null && $draft['rows'] !== [])
            <x-slot:actions>
                <x-ui.button icon="check" wire:click="approve" :disabled="$draft['clashes'] > 0" wire:confirm="{{ __('Save this as the exam timetable? It replaces the exams already scheduled in this cycle.') }}" loading="approve">{{ __('Approve and save') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Settings')" class="h-fit">
            <form wire:submit="generate" class="space-y-4">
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
                    @if (count($sessions) < 4)<button type="button" wire:click="addSession" class="mt-2 text-xs font-medium text-primary hover:underline">+ {{ __('Add a session') }}</button>@endif
                </div>
                <x-ui.select :label="__('Free days between a student\'s exams')" wire:model="form.gap_days" :options="[0 => __('None (different sessions only)'), 1 => '1', 2 => '2', 3 => '3']" />
                <x-ui.input type="number" min="1" :label="__('Max marks for new exams')" wire:model="form.max_marks" :hint="__('Exams already scheduled keep their marks.')" />
                <x-ui.switch wire:model="form.sundays" :label="__('Use Sundays')" :description="__('Holidays from the academic calendar are always skipped.')" />
                <x-ui.switch wire:model="form.keep_existing" :label="__('Keep exams already scheduled')" />
                <x-ui.button type="submit" icon="wand-sparkles" loading="generate" class="w-full">{{ $draft ? __('Generate again') : __('Generate draft') }}</x-ui.button>
            </form>
        </x-ui.card>

        <div class="space-y-4 lg:col-span-2">
            @if ($draft === null)
                <x-ui.empty-state icon="calendar-range" :title="__('No draft yet')" :description="__('Choose the dates and sessions, then generate. Nothing is saved until you approve.')" />
            @else
                <div class="grid gap-3 sm:grid-cols-3">
                    <x-ui.stat :label="__('Exams placed')" :value="count($draft['rows'])" icon="calendar-check" />
                    <x-ui.stat :label="__('Exam days used')" :value="$byDay->count()" icon="calendar-days" />
                    <x-ui.stat :label="__('Clashes')" :value="$draft['clashes']" icon="triangle-alert" :tone="$draft['clashes'] > 0 ? 'danger' : 'success'" />
                </div>
                @if ($draft['unplaced'] !== [])
                    <x-ui.alert tone="warning">{{ __('Did not fit: :c. Widen the dates, add a session or allow fewer free days.', ['c' => collect($draft['unplaced'])->pluck('code')->implode(', ')]) }}</x-ui.alert>
                @endif
                @foreach ($byDay as $date => $exams)
                    <x-ui.card wire:key="day-{{ $date }}" :title="\App\Support\Format::date($date, 'l, d M Y')" :padding="false">
                        @foreach ($exams as $exam)
                            @php($index = collect($draft['rows'])->search(fn ($r) => $r['course']['id'] === $exam['course']['id']))
                            <div wire:key="ex-{{ $exam['course']['id'] }}" @class(['flex flex-wrap items-center gap-3 border-b border-line px-4 py-2.5 text-sm last:border-0', 'bg-danger/5' => $exam['conflicts'] !== null])>
                                <span class="min-w-0 flex-1">
                                    <span class="font-medium text-ink">{{ $exam['course']['code'] }}</span> <span class="text-ink-muted">{{ $exam['course']['title'] }}</span>
                                    <span class="block text-xs text-ink-subtle">{{ trans_choice(':n student|:n students', $exam['students'], ['n' => $exam['students']]) }}
                                        @if ($exam['conflicts'])
                                            · <span class="text-danger">{{ $exam['conflicts']['same_session'] > 0 ? __(':n with another exam in this session', ['n' => $exam['conflicts']['same_session']]) : __(':n without a free day', ['n' => $exam['conflicts']['too_close']]) }}</span>
                                        @endif
                                    </span>
                                </span>
                                <select class="h-8 rounded-md border border-line bg-surface px-2 text-xs" aria-label="{{ __('Day for :c', ['c' => $exam['course']['code']]) }}" wire:change="move({{ $index }}, 'date', $event.target.value)">
                                    @foreach ($dayOptions as $value => $label)<option wire:key="do-{{ $exam['course']['id'] }}-{{ $value }}" value="{{ $value }}" @selected($value === $exam['date'])>{{ $label }}</option>@endforeach
                                </select>
                                <select class="h-8 rounded-md border border-line bg-surface px-2 text-xs" aria-label="{{ __('Session for :c', ['c' => $exam['course']['code']]) }}" wire:change="move({{ $index }}, 'session', $event.target.value)">
                                    @foreach ($sessionOptions as $value => $label)<option wire:key="so-{{ $exam['course']['id'] }}-{{ $value }}" value="{{ $value }}" @selected($value === $exam['session'])>{{ $label }}</option>@endforeach
                                </select>
                            </div>
                        @endforeach
                    </x-ui.card>
                @endforeach
                @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
            @endif
        </div>
    </div>
</div>
