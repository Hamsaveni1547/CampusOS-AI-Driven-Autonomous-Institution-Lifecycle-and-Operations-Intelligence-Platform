@php
    $levels = ['strong' => [__('Strong fit'), 'success'], 'developing' => [__('Developing'), 'info'], 'early' => [__('Early stage'), 'warning'], 'not_enough_data' => [__('Not enough results yet'), 'neutral']];
    $goal = collect($p['tracks'])->firstWhere('key', $p['goal']);
@endphp
<div>
    <x-ui.page-header :title="__('My learning')" :description="__('How you are doing in each course outcome this semester, what to study next, and how ready you are for the role you want.')">
        <x-slot:actions>
            <div class="w-32"><x-ui.select wire:model.live="language" :options="['en' => 'English', 'kn' => 'ಕನ್ನಡ']" /></div>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <x-ui.stat :label="__('Courses this semester')" :value="count($p['courses'])" icon="book-open" />
        <x-ui.stat :label="__('Outcomes to work on')" :value="count($p['weak_outcomes'])" icon="target" :tone="count($p['weak_outcomes']) > 0 ? 'warning' : 'success'" />
        <x-ui.stat :label="__('CGPA so far')" :value="$p['past']['cgpa'] ?? '—'" icon="award" />
        <x-ui.stat :label="__('Practice quizzes')" :value="count($p['quizzes'])" icon="list-checks" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @forelse ($p['courses'] as $course)
                <x-ui.card wire:key="course-{{ $course['id'] }}" :title="$course['code'].' · '.$course['title']" :description="__('Overall :o% · attendance :a%', ['o' => $course['overall'] ?? '—', 'a' => $course['attendance'] ?? '—'])">
                    @if ($p['ai'])
                        <x-slot:actions><x-ai.button size="md" wire:click="makePlan('{{ $course['id'] }}')" loading="makePlan('{{ $course['id'] }}')">{{ __('2-week study plan') }}</x-ai.button></x-slot:actions>
                    @endif
                    <x-learning.outcome-bars :outcomes="$course['outcomes']" :quiz-course="$course['id']" :ai="$p['ai']" />
                    @if ($course['textbooks'])
                        <p class="mt-4 text-xs text-ink-muted"><span class="font-medium">{{ __('Textbooks:') }}</span> {{ implode(' · ', $course['textbooks']) }}</p>
                    @endif
                </x-ui.card>
            @empty
                <x-ui.empty-state icon="book-open" :title="__('No courses this semester yet')" :description="__('Once you register for the semester and internal tests are marked, your strengths appear here.')" />
            @endforelse
        </div>

        <div class="space-y-6">
            <x-ui.card :title="__('Career track')" :description="__('Fit is based on your marks in related courses.')">
                <ul class="space-y-2.5">
                    @foreach ($p['tracks'] as $track)
                        @php([$levelLabel, $levelTone] = $levels[$track['level']] ?? $levels['not_enough_data'])
                        <li wire:key="track-{{ $track['key'] }}">
                            <button type="button" wire:click="chooseTrack('{{ $track['key'] }}')" @class(['w-full rounded-lg border p-2.5 text-left transition', 'border-primary bg-primary-soft' => $p['goal'] === $track['key'], 'border-line hover:border-primary/50' => $p['goal'] !== $track['key']])>
                                <span class="flex items-center justify-between gap-2 text-sm"><span class="font-medium text-ink">{{ $track['label'] }}</span><span class="text-ink-muted">{{ $track['fit'] !== null ? $track['fit'].'/100' : '—' }}</span></span>
                                <span class="mt-1 block h-1.5 rounded-full bg-surface-muted"><span class="block h-1.5 rounded-full bg-violet-500" style="width: {{ $track['fit'] ?? 0 }}%"></span></span>
                                <span class="mt-1 block text-xs text-ink-subtle">{{ $levelLabel }}@if ($p['goal'] === $track['key']) · {{ __('Your goal') }}@endif</span>
                            </button>
                        </li>
                    @endforeach
                </ul>

                @if ($goal && $p['ai'])
                    <x-ai.button size="md" class="mt-4" wire:click="careerAdvice" loading="careerAdvice">{{ __('What should I learn next?') }}</x-ai.button>
                @elseif (! $goal)
                    <p class="mt-3 text-xs text-ink-muted">{{ __('Pick the role you are preparing for.') }}</p>
                @endif

                @if ($advice)
                    <div class="mt-4 space-y-3 border-t border-line pt-4 text-sm">
                        <p class="text-ink">{{ $advice['summary'] }}</p>
                        @if ($advice['strengths'])<p class="text-xs text-success">{{ __('Strengths:') }} {{ implode(', ', $advice['strengths']) }}</p>@endif
                        <ol class="space-y-2">
                            @foreach ($advice['learn_next'] as $i => $item)
                                <li wire:key="ln-{{ $i }}" class="rounded-lg bg-surface-muted p-2.5">
                                    <p class="font-medium text-ink">{{ $item['skill'] }}</p>
                                    <p class="text-xs text-ink-muted">{{ $item['why'] }}</p>
                                    <p class="text-xs text-primary-ink">{{ $item['resource'] }}</p>
                                </li>
                            @endforeach
                        </ol>
                        @if ($advice['project'])<p class="text-xs text-ink"><span class="font-medium">{{ __('Project idea:') }}</span> {{ $advice['project'] }}</p>@endif
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('Recent quizzes')" :padding="false">
                @forelse ($p['quizzes'] as $q)
                    <div wire:key="qz-{{ $q['id'] }}" class="flex items-center justify-between border-b border-line px-5 py-2.5 text-sm last:border-0">
                        <span class="text-ink">{{ $q['course'] }} · {{ $q['co_code'] }}</span>
                        <x-ui.badge size="sm" :tone="$q['score'] >= 4 ? 'success' : ($q['score'] >= 3 ? 'info' : 'warning')">{{ $q['score'] }}/{{ $q['total'] }}</x-ui.badge>
                    </div>
                @empty
                    <p class="px-5 py-3 text-sm text-ink-muted">{{ __('Use “Practise” next to an outcome for a 5-question quiz.') }}</p>
                @endforelse
            </x-ui.card>
        </div>
    </div>

    <x-ui.modal name="learning-plan" :title="$plan ? __('Study plan · :c', ['c' => $plan['course']['code']]) : __('Study plan')" size="lg">
        @if ($plan)
            <p class="mb-4 text-sm text-ink">{{ $plan['summary'] }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($plan['weeks'] as $w => $week)
                    <div wire:key="wk-{{ $w }}" class="rounded-lg border border-line p-3">
                        <p class="mb-2 text-sm font-medium text-ink">{{ $week['title'] }}</p>
                        <ul class="list-disc space-y-1 pl-4 text-sm text-ink-muted">
                            @foreach ($week['tasks'] as $t => $task)<li wire:key="wk-{{ $w }}-{{ $t }}">{{ $task }}</li>@endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            @if ($plan['tip'])<p class="mt-4 text-xs text-ink-muted"><span class="font-medium">{{ __('Tip:') }}</span> {{ $plan['tip'] }}</p>@endif
        @endif
        <x-slot:footer><x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'learning-plan')">{{ __('Close') }}</x-ui.button></x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="learning-quiz" :title="$quiz ? __('Practice quiz · :c :o', ['c' => $quiz['course']['code'], 'o' => $quiz['co_code']]) : __('Practice quiz')" size="lg">
        @if ($quiz)
            @if ($quiz['completed'])
                <x-ui.alert class="mb-4" :tone="$quiz['score'] >= 4 ? 'success' : 'info'" :title="__('You scored :s out of :t', ['s' => $quiz['score'], 't' => $quiz['total']])">{{ $quiz['score'] >= 4 ? __('Well done!') : __('Read the hints below and try another quiz later.') }}</x-ui.alert>
            @endif
            <ol class="space-y-4">
                @foreach ($quiz['questions'] as $i => $q)
                    <li wire:key="qq-{{ $i }}">
                        <p class="mb-2 text-sm font-medium text-ink">{{ $i + 1 }}. {{ $q['text'] }}</p>
                        <div class="grid gap-1.5 sm:grid-cols-2">
                            @foreach ($q['options'] as $o => $option)
                                @php($state = $quiz['completed'] ? ($o === $q['answer'] ? 'right' : ($o === $q['chosen'] ? 'wrong' : 'plain')) : 'open')
                                <label wire:key="qq-{{ $i }}-{{ $o }}" @class(['flex items-center gap-2 rounded-lg border px-3 py-2 text-sm', 'border-line' => in_array($state, ['open', 'plain'], true), 'border-emerald-400 bg-emerald-50 dark:bg-emerald-950/30' => $state === 'right', 'border-rose-400 bg-rose-50 dark:bg-rose-950/30' => $state === 'wrong'])>
                                    <input type="radio" value="{{ $o }}" wire:model="answers.{{ $i }}" @disabled($quiz['completed']) class="accent-primary">{{ $option }}
                                </label>
                            @endforeach
                        </div>
                        @if ($quiz['completed'] && ! $q['correct'] && $q['hint'])<p class="mt-1 text-xs text-ink-muted">{{ __('Hint:') }} {{ $q['hint'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
            @if ($formError)<x-ui.alert tone="danger" class="mt-4">{{ $formError }}</x-ui.alert>@endif
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'learning-quiz')">{{ __('Close') }}</x-ui.button>
            @if ($quiz && ! $quiz['completed'])<x-ui.button icon="check" wire:click="submitQuiz" loading="submitQuiz">{{ __('Check answers') }}</x-ui.button>@endif
        </x-slot:footer>
    </x-ui.modal>
</div>
