@props(['layout'])
@php
    $h = $layout['header'];
    $c = $layout['columns'];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
    $span = 3 + ($c['marks'] ? 1 : 0) + ($c['level'] ? 1 : 0) + ($c['co'] ? 1 : 0);
    $duration = intdiv((int) $h['duration_minutes'], 60).' h'.((int) $h['duration_minutes'] % 60 ? ' '.((int) $h['duration_minutes'] % 60).' min' : '');
@endphp
{{-- A4 sheet (210 × 297 mm) drawn like the printed PDF: same header, instructions, table and OR rows. --}}
<div {{ $attributes->class('overflow-x-auto rounded-lg bg-surface-muted p-3 sm:p-6') }}>
    <article class="mx-auto min-h-[297mm] w-[210mm] max-w-none bg-white px-[12mm] py-[10mm] font-serif text-[11px] leading-snug text-black shadow-md ring-1 ring-black/10">
        <div class="flex items-start justify-between">
            <div class="flex items-center gap-1 text-[10px] font-bold">USN
                @for ($i = 0; $i < 10; $i++)<span wire:key="usn-{{ $i }}" class="inline-block size-[18px] border border-black"></span>@endfor
            </div>
            <span class="border-[1.5px] border-black px-2 py-0.5 text-xs font-bold">SET {{ $h['set_code'] }}</span>
        </div>

        <header class="mt-3 text-center">
            <p class="text-sm font-bold uppercase">{{ $h['institution'] }}</p>
            @if ($h['affiliation'])<p class="text-[9px]">{{ $h['affiliation'] }}</p>@endif
            @if ($h['department'])<p class="text-[9px]">{{ __('Department of :d', ['d' => $h['department']]) }}</p>@endif
            <p class="mt-1.5 text-xs font-bold">{{ $h['exam'] }}</p>
            <p class="text-[11px]">{{ $h['course_code'] }} — {{ $h['course_title'] }}</p>
        </header>
        <div class="mt-2 flex justify-between border-b-[1.5px] border-black pb-1.5 text-[10px]">
            <span>{{ __('Date') }}: <b>{{ $h['date'] ? \App\Support\Format::date($h['date']) : '' }}</b></span>
            <span>{{ __('Time') }}: <b>{{ $h['starts_at'] ? $h['starts_at'].($h['ends_at'] ? ' – '.$h['ends_at'] : '') : '' }}</b> ({{ $duration }})</span>
            <span>{{ __('Max. Marks') }}: <b>{{ $num($h['max_marks']) }}</b></span>
        </div>

        @if ($layout['answers'])
            <p class="my-2 border-[1.5px] border-black py-0.5 text-center font-bold tracking-wide">{{ __('SCHEME OF EVALUATION — CONFIDENTIAL') }}</p>
        @endif

        @if ($layout['instructions'] !== [])
            <div class="my-2 text-[10px]"><b>{{ __('Instructions:') }}</b>
                <ol class="ml-4 list-decimal">@foreach ($layout['instructions'] as $line)<li wire:key="ins-{{ $loop->index }}">{{ $line }}</li>@endforeach</ol>
            </div>
        @endif

        <table class="w-full border-collapse">
            <thead>
                <tr class="border-y border-black text-left text-[10px]">
                    <th class="w-8 px-1 py-0.5">Q.No</th><th colspan="2" class="px-1">{{ __('Question') }}</th>
                    @if ($c['marks'])<th class="w-8 text-center">M</th>@endif
                    @if ($c['level'])<th class="w-8 text-center">L</th>@endif
                    @if ($c['co'])<th class="w-10 text-center">C</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($layout['sections'] as $si => $section)
                    @if (count($layout['sections']) > 1 || $section['rule'] !== 'Answer all questions')
                        <tr wire:key="sec-{{ $si }}"><td colspan="{{ $span }}" class="pt-3 text-center text-xs font-bold">{{ $section['title'] }} <span class="text-[10px] font-normal italic">({{ $section['rule'] }}@if ($section['marks'] > 0) · {{ $num($section['marks']) }} {{ __('marks') }}@endif)</span></td></tr>
                    @endif
                    @foreach ($section['rows'] as $ri => $row)
                        @if ($row['or_before'])
                            <tr wire:key="or-{{ $si }}-{{ $ri }}"><td colspan="{{ $span }}" class="py-0.5 text-center font-bold tracking-[0.3em]">OR</td></tr>
                        @endif
                        @if ($row['set_before'] ?? null)
                            <tr wire:key="set-{{ $si }}-{{ $ri }}"><td colspan="{{ $span }}" class="pt-2 font-bold underline">{{ $row['set_before'] }}</td></tr>
                        @endif
                        <tr wire:key="row-{{ $si }}-{{ $ri }}" class="align-top">
                            <td class="px-1 py-1 font-bold">{{ $row['number'] }}</td>
                            <td class="w-4 py-1">{{ $row['part'] ? $row['part'].')' : '' }}</td>
                            <td class="px-1 py-1">
                                @if ($row['text'] !== null)
                                    <span class="whitespace-pre-line">{{ $row['text'] }}</span>
                                    @if (! empty($row['options']))
                                        <span class="mt-0.5 grid grid-cols-2 gap-x-4">@foreach ($row['options'] as $o => $option)<span wire:key="op-{{ $si }}-{{ $ri }}-{{ $o }}">({{ chr(97 + $o) }}) {{ $option }}</span>@endforeach</span>
                                    @endif
                                    @if ($layout['answers'])
                                        <span class="mt-1 block border-l-2 border-neutral-500 bg-neutral-100 px-1.5 py-0.5"><b>{{ __('Answer / scheme:') }}</b> <span class="whitespace-pre-line">{{ $row['answer'] ?? '—' }}</span></span>
                                    @endif
                                @else
                                    <span class="italic text-neutral-400">{{ __('(not set)') }}</span>
                                @endif
                            </td>
                            @if ($c['marks'])<td class="py-1 text-center">{{ $num($row['marks']) }}</td>@endif
                            @if ($c['level'])<td class="py-1 text-center">{{ $row['level'] }}</td>@endif
                            @if ($c['co'])<td class="py-1 text-center">{{ $row['co'] }}</td>@endif
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
        <p class="mt-4 text-center text-[9px]">*** {{ __('END') }} ***</p>
    </article>
</div>
