<div>
    <x-ui.page-header :title="__('My results')" :description="__('Choose a semester to see its grade card, SGPA and CGPA.')">
        <x-slot:actions>
            @if ($results !== [])
                <x-ui.button variant="secondary" icon="printer" x-on:click="window.print()">{{ __('Print') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat :label="__('CGPA')" :value="$data['cgpa'] ?? '—'" icon="award" />
        <x-ui.stat :label="__('Semesters with results')" :value="count($semesters)" icon="layers" />
        <x-ui.stat :label="__('Backlogs')" :value="$data['backlogs']" icon="triangle-alert" :tone="$data['backlogs'] > 0 ? 'danger' : 'success'" />
    </div>

    @if ($semesters === [])
        <x-ui.empty-state icon="award" :title="__('No results yet')" :description="__('Results appear here once the exam cell publishes them.')" />
    @else
        <div class="mb-4 flex flex-wrap items-end justify-between gap-4 print:hidden">
            <x-ui.select class="w-56" :label="__('Semester')" wire:model.live="semester" :options="$semesters" />
            @if (count(array_filter($trend)) > 1)
                <div class="flex items-end gap-2" aria-label="{{ __('SGPA by semester') }}">
                    @foreach ($trend as $k => $sgpa)
                        <button type="button" wire:key="tr-{{ $k }}" wire:click="$set('semester', '{{ $k }}')" class="flex flex-col items-center gap-1 text-[10px] text-ink-muted" title="{{ $semesters[$k] }}: {{ $sgpa ?? '—' }}">
                            <span @class(['w-6 rounded-t', 'bg-primary' => (string) $k === $selected, 'bg-primary/30' => (string) $k !== $selected]) style="height: {{ max(4, (float) $sgpa * 4) }}px"></span>
                            {{ is_numeric($k) ? 'S'.$k : \Illuminate\Support\Str::limit($k, 4, '') }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-4">
            @foreach ($results as $result)
                <section wire:key="sem-{{ $result['cycle']['id'] }}">
                    <x-ui.card :padding="false">
                        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 py-4">
                            <div>
                                <h2 class="text-base font-semibold text-ink">{{ ($result['semester'] ?? null) ? __('Semester :n', ['n' => ($result['semester'] ?? null)]) : ($result['term'] ?? '') }} · {{ $result['cycle']['name'] }}</h2>
                                <p class="text-xs text-ink-muted">{{ ($result['term'] ?? '') }}@if ($result['cycle']['published_at']) · {{ __('published :d', ['d' => \App\Support\Format::date($result['cycle']['published_at'])]) }}@endif</p>
                            </div>
                            <dl class="flex gap-6 text-sm">
                                <div><dt class="text-xs text-ink-muted">{{ __('SGPA') }}</dt><dd class="text-lg font-semibold text-ink">{{ $result['sgpa'] ?? '—' }}</dd></div>
                                <div><dt class="text-xs text-ink-muted">{{ __('CGPA') }}</dt><dd class="text-lg font-semibold text-ink">{{ $result['cgpa'] ?? '—' }}</dd></div>
                                <div><dt class="text-xs text-ink-muted">{{ __('Credits') }}</dt><dd class="text-lg font-semibold text-ink">{{ $result['credits_earned'] + 0 }} / {{ $result['credits_registered'] + 0 }}</dd></div>
                            </dl>
                            <x-ui.button size="sm" variant="secondary" icon="download" class="print:hidden" :href="route('documents.pdf', ['grade-card', $result['cycle']['id']])">{{ __('Grade card PDF') }}</x-ui.button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-surface-muted text-left text-xs uppercase tracking-wide text-ink-subtle">
                                    <tr>
                                        <th class="px-4 py-2">{{ __('Course') }}</th>
                                        <th class="px-3 py-2 text-right">{{ __('Credits') }}</th>
                                        <th class="px-3 py-2 text-right">{{ __('Internal') }}</th>
                                        <th class="px-3 py-2 text-right">{{ __('Exam') }}</th>
                                        <th class="px-3 py-2 text-right">{{ __('Total') }}</th>
                                        <th class="px-3 py-2 text-center">{{ __('Grade') }}</th>
                                        <th class="px-3 py-2 text-right">{{ __('Points') }}</th>
                                        <th class="px-3 py-2">{{ __('Result') }}</th>
                                        <th class="px-3 py-2 print:hidden"><span class="sr-only">{{ __('Revaluation') }}</span></th>
                                    </tr>
                                </thead>
                                <tbody class="tabular-nums">
                                    @foreach ($result['courses'] as $course)
                                        <tr wire:key="rc-{{ $course['id'] }}" class="border-t border-line">
                                            <td class="px-4 py-2"><span class="font-medium text-ink">{{ $course['code'] }}</span> <span class="block text-xs text-ink-muted">{{ $course['title'] }}</span></td>
                                            <td class="px-3 py-2 text-right">{{ $course['credits'] + 0 }}</td>
                                            <td class="px-3 py-2 text-right">{{ $course['internal'] !== null ? $course['internal'] + 0 : '—' }}</td>
                                            <td class="px-3 py-2 text-right">{{ $course['external'] !== null ? $course['external'] + 0 : '—' }}</td>
                                            <td class="px-3 py-2 text-right font-medium">{{ ($course['total'] ?? null) !== null ? $course['total'] + 0 : '—' }}</td>
                                            <td @class(['px-3 py-2 text-center font-semibold', 'text-danger' => $course['passed'] === false, 'text-ink' => $course['passed'] !== false])>{{ $course['grade'] ?? '—' }}</td>
                                            <td class="px-3 py-2 text-right">{{ ($course['grade_points'] ?? null) !== null ? $course['grade_points'] + 0 : '—' }}</td>
                                            <td class="px-3 py-2">@if ($course['passed'] === false)<x-ui.badge size="sm" tone="danger">{{ __('Fail') }}</x-ui.badge>@elseif ($course['passed'])<x-ui.badge size="sm" tone="success">{{ __('Pass') }}</x-ui.badge>@endif</td>
                                            <td class="px-3 py-2 text-right print:hidden">
                                                @if ($course['revaluation'])
                                                    <span class="text-xs text-ink-muted">{{ __('Revaluation: :s', ['s' => \App\Support\Format::label($course['revaluation']['status'])]) }}@if ($course['revaluation']['new_marks'] !== null) ({{ $course['revaluation']['old_marks'] + 0 }} → {{ $course['revaluation']['new_marks'] + 0 }})@endif</span>
                                                @elseif ($course['can_request_revaluation'])
                                                    <x-ui.button size="sm" variant="ghost" wire:click="openRevaluation('{{ $course['id'] }}', {{ \Illuminate\Support\Js::from($course['code']) }})">{{ __('Revaluation') }}</x-ui.button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-ui.card>
                </section>
            @endforeach
        </div>
    @endif

    <x-ui.modal name="revaluation-request" :title="__('Ask for revaluation')" size="sm">
        <form wire:submit="requestRevaluation" id="revaluation-request-form" class="space-y-4">
            <p class="text-sm text-ink-muted">{{ $request['course'] }}</p>
            <x-ui.textarea :label="__('Reason')" wire:model="request.reason" rows="2" required />
            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'revaluation-request')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="revaluation-request-form" loading="requestRevaluation">{{ __('Send') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
