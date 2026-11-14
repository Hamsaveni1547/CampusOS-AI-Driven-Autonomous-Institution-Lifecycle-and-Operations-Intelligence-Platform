{{--
    <x-learning.outcome-bars :outcomes="$course['outcomes']" /> — score per course outcome with the class average as a marker.
    Slot "actions" is not used; pass :quiz-course to show a "Practise" button per outcome.
--}}
@props(['outcomes', 'quizCourse' => null, 'ai' => false])
@php($tones = ['strong' => ['bg-emerald-500', 'success', __('Strong')], 'on_track' => ['bg-sky-500', 'info', __('On track')], 'needs_work' => ['bg-rose-500', 'danger', __('Needs work')], 'not_assessed' => ['bg-slate-300', 'neutral', __('Not assessed yet')]])
<ul {{ $attributes->class(['space-y-3']) }}>
    @foreach ($outcomes as $o)
        @php([$bar, $tone, $label] = $tones[$o['level']] ?? $tones['not_assessed'])
        <li wire:key="co-{{ $quizCourse }}-{{ $o['code'] }}">
            <div class="mb-1 flex flex-wrap items-center justify-between gap-2 text-sm">
                <span class="min-w-0 text-ink"><span class="font-medium">{{ $o['code'] }}</span> <span class="text-ink-muted">{{ $o['description'] }}</span></span>
                <span class="flex items-center gap-2">
                    <x-ui.badge size="sm" :tone="$tone">{{ $label }}</x-ui.badge>
                    @if ($quizCourse && $ai)
                        <x-ai.button wire:click="startQuiz('{{ $quizCourse }}', '{{ $o['code'] }}')" loading="startQuiz('{{ $quizCourse }}', '{{ $o['code'] }}')">{{ __('Practise') }}</x-ai.button>
                    @endif
                </span>
            </div>
            <div class="relative h-2.5 rounded-full bg-surface-muted" role="img" aria-label="{{ __(':code: you :me%, class :class%', ['code' => $o['code'], 'me' => $o['score'] ?? '—', 'class' => $o['class_average'] ?? '—']) }}">
                @if ($o['score'] !== null)<span class="absolute inset-y-0 left-0 rounded-full {{ $bar }}" style="width: {{ min(100, $o['score']) }}%"></span>@endif
                @if ($o['class_average'] !== null)<span class="absolute -inset-y-1 w-0.5 rounded bg-ink" style="left: {{ min(100, $o['class_average']) }}%" title="{{ __('Class average') }}"></span>@endif
            </div>
            <p class="mt-0.5 text-xs text-ink-subtle">{{ __('You :me% · class :class%', ['me' => $o['score'] ?? '—', 'class' => $o['class_average'] ?? '—']) }}</p>
        </li>
    @endforeach
</ul>
