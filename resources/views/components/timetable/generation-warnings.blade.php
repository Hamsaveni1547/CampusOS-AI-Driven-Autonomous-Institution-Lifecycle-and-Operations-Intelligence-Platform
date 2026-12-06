{{--
    Warnings from the timetable generator (preview or run report):
    <x-timetable.generation-warnings :warnings="$report['warnings'] ?? []" />
    workload: teachers over their limits · syllabus: classes whose hours cannot finish the syllabus · rooms: lab shortages.
--}}
@props(['warnings' => []])
@php
    $workload = (array) ($warnings['workload'] ?? []);
    $syllabus = collect((array) ($warnings['syllabus'] ?? []))->pluck('message')->all();
    $rooms = (array) ($warnings['rooms'] ?? []);
@endphp
@if ($workload !== [] || $syllabus !== [] || $rooms !== [])
    <div {{ $attributes->class(['space-y-2 border-b border-line px-5 py-3']) }}>
        @if ($workload !== [])
            <x-ui.alert tone="warning" :title="__('Faculty workload')">
                <ul class="list-disc space-y-0.5 pl-4">@foreach ($workload as $line)<li wire:key="ww-{{ $loop->index }}">{{ $line }}</li>@endforeach</ul>
            </x-ui.alert>
        @endif
        @if ($syllabus !== [])
            <x-ui.alert tone="warning" :title="__('Syllabus cannot be finished in the term')">
                <ul class="list-disc space-y-0.5 pl-4">@foreach ($syllabus as $line)<li wire:key="ws-{{ $loop->index }}">{{ $line }}</li>@endforeach</ul>
            </x-ui.alert>
        @endif
        @if ($rooms !== [])
            <x-ui.alert tone="danger" :title="__('Room and lab shortages')">
                <ul class="list-disc space-y-0.5 pl-4">@foreach ($rooms as $line)<li wire:key="wr-{{ $loop->index }}">{{ $line }}</li>@endforeach</ul>
            </x-ui.alert>
        @endif
    </div>
@endif
