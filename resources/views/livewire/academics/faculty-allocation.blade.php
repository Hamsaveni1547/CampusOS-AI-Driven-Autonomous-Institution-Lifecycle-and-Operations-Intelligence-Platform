<div>
    <x-ui.page-header :title="__('Faculty allocation')" :description="__('Choose the term and semester, then give every subject one teacher per section, and every lab one teacher per lab batch. Do this before generating the timetable.')">
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="gauge" :href="route('faculty-workload.index', ['term' => $term])">{{ __('Workload') }}</x-ui.button>
            <x-ui.button variant="secondary" icon="table" :href="route('timetables.generate', ['term' => $term, 'programme' => $programme, 'semester' => $semester])">{{ __('Generate timetable') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-4">
        <x-ui.select :label="__('Academic year')" wire:model.live="year" :options="$years" :placeholder="__('Choose')" />
        <x-ui.select :label="__('Academic term')" wire:model.live="term" :options="$terms" :placeholder="__('Choose')" />
        <x-ui.select :label="__('Course')" wire:model.live="programme" :options="$programmes" :placeholder="__('Choose')" />
        <x-ui.select :label="__('Semester')" wire:model.live="semester" :options="$semesters" :placeholder="__('Choose')" />
    </div>

    @if ($plan === null)
        <x-ui.empty-state icon="user-plus" :title="__('Choose the term, course and semester')" :description="__('Its subjects, sections and lab batches appear here.')" />
    @else
        <p class="mb-4 text-sm text-ink-muted">
            {{ $plan['programme']['name'] }} · {{ __('Semester :n', ['n' => $plan['semester']]) }} · {{ $plan['term']['name'] }} ({{ $plan['term']['academic_year'] }})
            · {{ trans_choice(':count registered student|:count registered students', $plan['registered']) }}
            · {{ trans_choice(':count section|:count sections', count($plan['sections'])) }}
        </p>

        @if ($plan['not_offered'] !== [])
            <x-ui.alert tone="warning" class="mb-4">
                {{ __('In the curriculum but not offered this term:') }} {{ collect($plan['not_offered'])->map(fn ($c) => $c['code'].' '.$c['title'])->implode(', ') }}
            </x-ui.alert>
        @endif

        @forelse ($plan['subjects'] as $subject)
            <x-ui.card wire:key="sub-{{ $subject['offering_id'] }}" class="mb-4" :title="$subject['code'].' · '.$subject['title']" :description="ucfirst(str_replace('_', ' + ', $subject['type'])).' · '.__(':h hours a week', ['h' => $subject['weekly_hours']])" :padding="false">
                <x-ui.table>
                    <x-slot:head>
                        <x-ui.th>{{ __('Section') }}</x-ui.th>
                        <x-ui.th>{{ __('Faculty') }}</x-ui.th>
                        <x-ui.th class="text-right">{{ __('Actions') }}</x-ui.th>
                    </x-slot:head>
                    @foreach ($subject['classes'] as $class)
                        @if ($subject['type'] === 'lab')
                            @foreach ($class['lab_batches'] as $labBatch)
                                @php($where = __('Section :s', ['s' => $class['section']['name']]).($labBatch['name'] ? ' · '.__('Batch :b', ['b' => $labBatch['name']]) : ''))
                                <x-ui.tr wire:key="lb-{{ $class['id'] }}-{{ $labBatch['id'] ?? 'all' }}">
                                    <x-ui.td :label="__('Section')">{{ $where }}</x-ui.td>
                                    <x-ui.td :label="__('Faculty')">
                                        @if ($labBatch['teacher'])
                                            {{ $labBatch['teacher']['employee']['name'] }} <span class="text-xs text-ink-muted">· {{ $labBatch['teacher']['weekly_hours'] }} h</span>
                                        @else
                                            <x-ui.badge size="sm" tone="danger">{{ __('Not allocated') }}</x-ui.badge>
                                        @endif
                                    </x-ui.td>
                                    <x-ui.td class="text-right">
                                        @if ($labBatch['teacher'])
                                            <x-ui.button size="sm" variant="secondary" icon="pencil" wire:click="open('{{ $class['id'] }}', '{{ $labBatch['id'] }}')">{{ __('Replace') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost" icon="x" wire:click="remove('{{ $labBatch['teacher']['allocation_id'] }}')" wire:confirm="{{ __('Remove this teacher?') }}" :aria-label="__('Remove')" />
                                        @else
                                            <x-ui.button size="sm" icon="user-plus" wire:click="open('{{ $class['id'] }}', '{{ $labBatch['id'] }}')">{{ __('Allocate faculty') }}</x-ui.button>
                                        @endif
                                    </x-ui.td>
                                </x-ui.tr>
                            @endforeach
                        @else
                            @php($where = __('Section :s', ['s' => $class['section']['name']]))
                            @php($teacher = $class['teachers'][0] ?? null)
                            <x-ui.tr wire:key="cl-{{ $class['id'] }}">
                                <x-ui.td :label="__('Section')">{{ $where }}</x-ui.td>
                                <x-ui.td :label="__('Faculty')">
                                    @forelse ($class['teachers'] as $t)
                                        <span class="me-2">{{ $t['employee']['name'] }} <span class="text-xs text-ink-muted">· {{ $t['weekly_hours'] }} h</span></span>
                                    @empty
                                        <x-ui.badge size="sm" tone="danger">{{ __('Not allocated') }}</x-ui.badge>
                                    @endforelse
                                    @if (count($class['teachers']) > 1)<x-ui.badge size="sm" tone="warning">{{ __('Keep one teacher') }}</x-ui.badge>@endif
                                </x-ui.td>
                                <x-ui.td class="text-right">
                                    @if ($teacher)
                                        <x-ui.button size="sm" variant="secondary" icon="pencil" wire:click="open('{{ $class['id'] }}')">{{ __('Replace') }}</x-ui.button>
                                        @foreach ($class['teachers'] as $t)
                                            <x-ui.button size="sm" variant="ghost" icon="x" wire:click="remove('{{ $t['allocation_id'] }}')" wire:confirm="{{ __('Remove :name from this section?', ['name' => $t['employee']['name']]) }}" :aria-label="__('Remove')" />
                                        @endforeach
                                    @else
                                        <x-ui.button size="sm" icon="user-plus" wire:click="open('{{ $class['id'] }}')">{{ __('Allocate faculty') }}</x-ui.button>
                                    @endif
                                </x-ui.td>
                            </x-ui.tr>
                        @endif
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @empty
            <x-ui.empty-state icon="library" :title="__('No subjects are offered for this semester')" :description="__('Offer the semester’s subjects in Course offerings first.')" />
        @endforelse
    @endif

    <x-ui.modal name="allocation-form" :title="$target['allocation_id'] ? __('Replace the teacher') : __('Allocate faculty')" size="sm">
        <form wire:submit="save" id="allocation-form" class="space-y-4">
            <p class="text-sm text-ink">
                <strong>{{ $target['subject'] }}</strong> · {{ $target['where'] }}
                @if ($target['current'])<br><span class="text-ink-muted">{{ __('Now: :name', ['name' => $target['current']]) }}</span>@endif
            </p>
            <x-ui.combobox :label="__('Teacher')" wire:model.live="form.employee_id" :options="$teachers" required />
            <x-ui.input :label="__('Hours / week')" type="number" min="1" max="30" wire:model.live.debounce.400ms="form.weekly_hours" required :disabled="(bool) $target['allocation_id']" />
            @if ($workload !== [])
                @php($weeklyLimit = (int) ($workload['limits']['weekly'] ?? 0))
                <div class="space-y-2 rounded-lg border border-line p-3 text-sm" data-workload>
                    <p class="font-medium text-ink">{{ __(':name: :current h now → :total h with this class', ['name' => $workload['employee']['name'], 'current' => $workload['current'], 'total' => $workload['total']]) }}</p>
                    @if ($weeklyLimit > 0)
                        <x-ui.progress :value="$workload['total'] * 100 / $weeklyLimit" :tone="$workload['over'] ? 'danger' : 'success'" :label="__('Weekly limit :limit h · :daily periods a day', ['limit' => $weeklyLimit, 'daily' => $workload['limits']['daily'] ?: '—'])" />
                    @endif
                    @if ($workloadClasses !== '')<p class="text-xs text-ink-muted">{{ $workloadClasses }}</p>@endif
                </div>
                @if ($workload['over'])
                    <x-ui.alert :tone="$workload['can_override'] ? 'warning' : 'danger'">
                        {{ implode(' ', $workload['warnings']) }}
                        {{ $workload['can_override'] ? __('Give a reason to allow it.') : __('Ask the Principal to allow it, or choose another teacher.') }}
                    </x-ui.alert>
                    @if ($workload['can_override'])
                        <x-ui.textarea :label="__('Reason for going over the limit')" wire:model="form.override_reason" rows="2" maxlength="500" required />
                    @endif
                @endif
            @endif
            @if ($this->errorFrom('save'))<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'allocation-form')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="allocation-form" loading="save">{{ $target['allocation_id'] ? __('Replace') : __('Allocate') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
