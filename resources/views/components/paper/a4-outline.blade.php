{{--
    A4-proportioned outline of a question paper built from a pattern tree (no questions yet): header, USN boxes,
    instructions, sections with their rules, numbered questions and parts, OR between paired questions, and the
    M / L / C columns. Used live in the pattern builder.

    <x-paper.a4-outline :tree="$structure" :instructions="$instructions" exam="…" :course="['code' => …, 'title' => …]" :duration="90" :max-marks="50" :columns="['marks', 'bloom', 'co']" />
--}}
@props(['tree', 'instructions' => [], 'exam' => '', 'course' => [], 'duration' => null, 'maxMarks' => 0, 'columns' => ['marks', 'bloom', 'co']])
@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $ruleText = function (array $section): string {
        return match ($section['rule']['type'] ?? 'all') {
            'any' => __('Answer any :n', ['n' => $section['rule']['count'] ?? 1]),
            'either_or' => __('Answer one from each OR pair'),
            'either_set' => __('Answer either SET 1 or SET 2 completely'),
            default => __('Answer all'),
        };
    };
    $hours = $duration ? intdiv((int) $duration, 60).' h'.((int) $duration % 60 ? ' '.((int) $duration % 60).' min' : '') : '';
@endphp
<div {{ $attributes->class(['rounded-lg border border-line bg-surface-muted p-3']) }}>
    <p class="mb-2 flex items-center justify-between text-xs text-ink-muted"><span>{{ __('A4 outline') }}</span><span>{{ __('questions are filled in later') }}</span></p>
    <div class="mx-auto aspect-[210/297] w-full overflow-y-auto bg-white p-[7%] font-serif text-[8.5px] leading-snug text-slate-900 shadow-sm ring-1 ring-slate-200" role="img" aria-label="{{ __('Outline of the question paper') }}">
        <div class="flex justify-end gap-[2px]">
            <span class="mr-1 self-center font-sans text-[7px] text-slate-500">USN</span>
            @for ($i = 0; $i < 10; $i++)<span class="size-[11px] border border-slate-700"></span>@endfor
        </div>
        <p class="mt-1 text-center text-[10px] font-bold uppercase">{{ __('Institution name') }}</p>
        <p class="text-center font-semibold">{{ $exam }}</p>
        <p class="text-center">{{ ($course['code'] ?? '').' — '.($course['title'] ?? '') }}</p>
        <div class="mt-1 flex justify-between border-y border-slate-700 py-0.5 font-semibold"><span>{{ __('Time: :t', ['t' => $hours]) }}</span><span>{{ __('Max. marks: :m', ['m' => $fmt($maxMarks)]) }}</span></div>
        @if ($instructions !== [])
            <div class="mt-1 italic"><span class="font-semibold not-italic">{{ __('Note:') }}</span> @foreach ($instructions as $line)<span wire:key="oi-{{ $loop->index }}">{{ $loop->iteration }}. {{ $line }} </span>@endforeach</div>
        @endif

        <table class="mt-1 w-full border-collapse">
            <thead><tr class="border-b border-slate-700 font-semibold"><td class="w-[8%]">Q.No</td><td></td>@foreach ($columns as $c)<td wire:key="oh-{{ $c }}" class="w-[6%] text-center">{{ ['marks' => 'M', 'bloom' => 'L', 'co' => 'C'][$c] }}</td>@endforeach</tr></thead>
            <tbody>
                @foreach ($tree['sections'] ?? [] as $s => $section)
                    <tr wire:key="os-{{ $s }}"><td colspan="{{ 2 + count($columns) }}" class="pt-1.5 text-center font-bold">{{ $section['title'] }} <span class="font-normal italic">({{ $ruleText($section) }})</span></td></tr>
                    @foreach ($section['slots'] as $q => $slot)
                        @if (($section['rule']['type'] ?? '') === 'either_set' && ($slot['set'] ?? null) !== null && ($section['slots'][$q - 1]['set'] ?? null) !== $slot['set'])
                            @if ($q > 0)<tr wire:key="sor-{{ $s }}-{{ $q }}"><td colspan="{{ 2 + count($columns) }}" class="text-center font-bold">OR</td></tr>@endif
                            <tr wire:key="set-{{ $s }}-{{ $q }}"><td colspan="{{ 2 + count($columns) }}" class="pt-1 font-bold underline">SET {{ $slot['set'] }}</td></tr>
                        @endif
                        @if ($q > 0 && $slot['group'] !== null && ($section['slots'][$q - 1]['group'] ?? null) === $slot['group'])
                            <tr wire:key="oor-{{ $s }}-{{ $q }}"><td colspan="{{ 2 + count($columns) }}" class="text-center font-bold">OR</td></tr>
                        @endif
                        @if ($slot['parts'] === [])
                            <tr wire:key="oq-{{ $s }}-{{ $q }}" class="align-top">
                                <td>{{ $slot['number'] }}{{ $slot['optional'] ? '*' : '' }}</td>
                                <td><span class="block h-[7px] w-[85%] rounded-sm bg-slate-200"></span></td>
                                @foreach ($columns as $c)<td wire:key="oc-{{ $s }}-{{ $q }}-{{ $c }}" class="text-center">{{ $c === 'marks' ? $fmt($slot['marks']) : ($c === 'co' ? ($slot['constraints']['cos'][0] ?? '–') : (isset($slot['constraints']['bloom'][0]) ? 'L'.(array_search($slot['constraints']['bloom'][0], ['remember', 'understand', 'apply', 'analyse', 'evaluate', 'create']) + 1) : '–')) }}</td>@endforeach
                            </tr>
                        @else
                            @foreach ($slot['parts'] as $part)
                                <tr wire:key="op-{{ $s }}-{{ $q }}-{{ $part['label'] }}" class="align-top">
                                    <td>@if ($loop->first){{ $slot['number'] }}@endif {{ $part['label'] }})</td>
                                    <td><span class="block h-[7px] w-[75%] rounded-sm bg-slate-200"></span></td>
                                    @foreach ($columns as $c)<td wire:key="opc-{{ $s }}-{{ $q }}-{{ $part['label'] }}-{{ $c }}" class="text-center">{{ $c === 'marks' ? $fmt($part['marks']) : '–' }}</td>@endforeach
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
