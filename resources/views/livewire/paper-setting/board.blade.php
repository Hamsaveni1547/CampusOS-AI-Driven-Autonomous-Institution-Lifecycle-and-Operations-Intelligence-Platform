@php
    $submitted = collect($d['setters'])->where('status', 'submitted')->count();
    $canBuild = $d['status'] === 'open' && $submitted >= $d['min_submissions'];
    $exam = $d['exam'] ?? null;
    $examLine = $exam && $exam['date'] ? $exam['title'].' · '.\App\Support\Format::date($exam['date']).' '.$exam['starts_at'].'–'.$exam['ends_at'] : null;
    $units = collect($d['papers'])->flatMap(fn ($p) => array_keys($p['stats']['units']))->unique()->sort()->values();
    $outcomes = collect($d['papers'])->flatMap(fn ($p) => array_keys($p['stats']['outcomes']))->unique()->sort()->values();
@endphp
<div>
    <x-ui.page-header :title="$d['title']" :description="$d['course']['code'].' '.$d['course']['title'].' · '.$d['blueprint']['name'].($examLine ? ' · '.$examLine : '').' · '.__('setters due :d', ['d' => \App\Support\Format::date($d['deadline'])])" :back="route('paper-setting.index')" :back-label="__('Paper setting')">
        <x-slot:meta><x-ui.status-badge :status="$d['status']" /></x-slot:meta>
        @if ($d['status'] === 'open')
            <x-slot:actions>
                @if ($submitted < count($d['setters']))<x-ui.button variant="secondary" icon="bell" wire:click="remind" loading="remind">{{ __('Remind setters') }}</x-ui.button>@endif
                <x-ui.button variant="secondary" icon="list-checks" :href="route('paper-setting.compose', $d['id'])" wire:navigate>{{ __('Compose a paper') }}</x-ui.button>
                <x-ui.button icon="wand-sparkles" wire:click="generate(3)" loading="generate" :disabled="! $canBuild">{{ __('Generate 3 papers') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($d['status'] === 'open' && ! $canBuild)
        <x-ui.alert class="mb-6" tone="info">{{ __('Waiting for setters: :s of :n needed have submitted.', ['s' => $submitted, 'n' => $d['min_submissions']]) }}</x-ui.alert>
    @endif

    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2" :title="__('Setters')" :padding="false">
            @foreach ($d['setters'] as $s)
                <div wire:key="bs-{{ $s['id'] }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-0">
                    <span><span class="font-medium text-ink">{{ $s['name'] }}</span><span class="block text-xs text-ink-muted">{{ trans_choice(':n question|:n questions', $s['questions'], ['n' => $s['questions']]) }}@if ($s['submitted_at']) · {{ __('submitted :d', ['d' => \App\Support\Format::date($s['submitted_at'])]) }}@endif</span></span>
                    <span class="flex flex-wrap items-center gap-1.5">
                        @foreach ($s['coverage']['sections'] as $c)<x-ui.badge wire:key="bsc-{{ $s['id'] }}-{{ $loop->index }}" size="sm" :tone="$c['ok'] ? 'success' : 'neutral'">{{ $c['name'] }} {{ $c['available'] }}/{{ $c['needed'] }}</x-ui.badge>@endforeach
                        @isset($s['demand'])<x-ui.badge wire:key="bsd-{{ $s['id'] }}" size="sm" :tone="$s['demand']['complete'] ? 'success' : 'warning'">{{ __(':h/:n asked', ['h' => $s['demand']['have'], 'n' => $s['demand']['needed']]) }}</x-ui.badge>@endisset
                        <x-ui.status-badge size="sm" :status="$s['status']" />
                    </span>
                </div>
            @endforeach
        </x-ui.card>

        <x-ui.card :title="__('Pooled questions')" :description="__('From setters who have submitted.')">
            <ul class="space-y-2 text-sm">
                @foreach ($d['pool']['sections'] as $c)
                    <li wire:key="pl-{{ $loop->index }}" class="flex justify-between"><span>{{ $c['name'] }}</span><span @class(['text-success' => $c['ok'], 'text-danger' => ! $c['ok']])>{{ $c['available'] }} / {{ $c['needed'] }}</span></li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-ink-muted">{{ __('Units:') }} @foreach ($d['pool']['units'] as $u => $n){{ __('U:u ×:n', ['u' => $u, 'n' => $n]) }} @endforeach</p>
        </x-ui.card>
    </div>

    @if (collect($d['papers'])->where('status', 'draft')->count() >= 2)
        <div class="mb-3 flex justify-end"><x-ui.button variant="secondary" icon="columns-2" :href="route('paper-setting.compare', $d['id'])" wire:navigate>{{ __('Compare on A4') }}</x-ui.button></div>
    @endif
    <x-ui.card :title="__('Compare candidate papers')" :description="__('Marks by unit and outcome, Bloom levels and setter weightage. Open a paper to read it, make two equivalent samples, or choose it as final.')" :padding="false">
        @if ($d['papers'] === [])
            <x-ui.empty-state compact icon="files" :title="__('No candidates yet')" :description="__('Generate papers from the pooled questions, or compose one place by place.')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-surface-muted text-left text-xs text-ink-muted">
                        <tr>
                            <th class="px-4 py-2"></th>
                            @foreach ($d['papers'] as $p)
                                <th wire:key="ph-{{ $p['id'] }}" class="px-4 py-2">
                                    <span class="text-sm font-semibold text-ink">{{ __('Set :s', ['s' => $p['set_code']]) }}</span>
                                    <span class="block font-normal">{{ \App\Support\Format::label($p['origin'] ?? 'generated') }}@if ($p['final']) · <span class="text-success">{{ __('Final') }}</span>@endif</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-t border-line"><td class="px-4 py-2 text-ink-muted">{{ __('Total marks') }}</td>@foreach ($d['papers'] as $p)<td wire:key="pm-{{ $p['id'] }}" class="px-4 py-2">{{ $p['stats']['marks'] + 0 }}</td>@endforeach</tr>
                        @foreach ($units as $u)
                            <tr wire:key="pu-{{ $u }}" class="border-t border-line"><td class="px-4 py-2 text-ink-muted">{{ __('Unit :u', ['u' => $u]) }}</td>
                                @foreach ($d['papers'] as $p)@php($m = $p['stats']['units'][$u] ?? 0)
                                    <td wire:key="pu-{{ $u }}-{{ $p['id'] }}" class="px-4 py-2"><span class="inline-block h-2 rounded bg-violet-500 align-middle" style="width: {{ max(2, $m * 4) }}px"></span> <span class="text-xs text-ink-muted">{{ $m + 0 }}</span></td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="border-t border-line"><td class="px-4 py-2 text-ink-muted">{{ __('Outcomes') }}</td>@foreach ($d['papers'] as $p)<td wire:key="po-{{ $p['id'] }}" class="px-4 py-2 text-xs">@foreach ($p['stats']['outcomes'] as $c => $m){{ $c }}: {{ $m + 0 }} @endforeach</td>@endforeach</tr>
                        <tr class="border-t border-line"><td class="px-4 py-2 text-ink-muted">{{ __('Bloom levels') }}</td>@foreach ($d['papers'] as $p)<td wire:key="pb-{{ $p['id'] }}" class="px-4 py-2 text-xs">@foreach ($p['stats']['bloom'] as $b => $n){{ \App\Support\Format::label($b) }} ×{{ $n }} @endforeach</td>@endforeach</tr>
                        <tr class="border-t border-line"><td class="px-4 py-2 text-ink-muted">{{ __('Difficulty') }}</td>@foreach ($d['papers'] as $p)<td wire:key="pd-{{ $p['id'] }}" class="px-4 py-2 text-xs">@foreach ($p['stats']['difficulty'] as $b => $n){{ \App\Support\Format::label($b) }} ×{{ $n }} @endforeach</td>@endforeach</tr>
                        <tr class="border-t border-line"><td class="px-4 py-2 text-ink-muted">{{ __('Avg. weightage · setters') }}</td>@foreach ($d['papers'] as $p)<td wire:key="pw-{{ $p['id'] }}" class="px-4 py-2 text-xs">{{ $p['stats']['weightage'] ?? '—' }} · {{ $p['stats']['setters'] }}</td>@endforeach</tr>
                        <tr class="border-t border-line">
                            <td></td>
                            @foreach ($d['papers'] as $p)
                                <td wire:key="pa-{{ $p['id'] }}" class="px-4 py-2">
                                    <span class="flex flex-wrap gap-1">
                                        @if ($p['status'] !== 'sealed')<x-ui.button size="sm" variant="secondary" icon="eye" :href="route('paper-setting.compose', [$d['id'], 'paper' => $p['id']])" wire:navigate>{{ $d['status'] === 'open' ? __('Open & edit') : __('Open') }}</x-ui.button>@endif
                                        @if ($d['status'] === 'open')<x-ui.button size="sm" variant="ghost" icon="copy" wire:click="variants('{{ $p['id'] }}')" loading="variants">{{ __('2 samples like this') }}</x-ui.button>@endif
                                        @if ($p['final'])<x-ui.button size="sm" variant="ghost" icon="arrow-right" :href="route('question-papers.show', $p['id'])">{{ __('Review & seal') }}</x-ui.button>@endif
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

</div>
