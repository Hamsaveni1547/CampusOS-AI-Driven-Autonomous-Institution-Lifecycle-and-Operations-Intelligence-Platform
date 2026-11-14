@php
    $paper = $d['paper'];
    $editable = $paper === null || $paper['status'] === 'draft';
    $structure = $d['pattern']['structure'];
    $limits = function (array $c): string {
        return implode(' · ', array_filter([
            $c['type'] ?? null,
            ($c['units'] ?? []) ? __('Unit :u', ['u' => implode('/', $c['units'])]) : null,
            ($c['cos'] ?? []) ? implode('/', $c['cos']) : null,
            ($c['bloom'] ?? []) ? implode('/', $c['bloom']) : null,
            $c['difficulty'] ?? null,
        ]));
    };
@endphp
<div>
    <x-ui.page-header :title="$paper ? __('Set :s', ['s' => $paper['set_code']]) : __('New paper')" :description="__(':f of :t places filled · :m marks · questions from :s', ['f' => $filled, 't' => $total, 'm' => $d['pattern']['answerable_marks'] + 0, 's' => $d['source'] === 'bank' ? __('the whole course bank') : __('the setters\' pool')])" :back="route('paper-setting.show', $requestId)" :back-label="__('Paper board')">
        @if ($paper)
            <x-slot:meta><x-ui.status-badge :status="$paper['status']" /></x-slot:meta>
        @endif
        @if ($editable)
            <x-slot:actions>
                @if ($paper)<x-ui.button variant="secondary" icon="file-text" :href="route('paper-setting.compare', [$requestId, 'a' => $paper['id']])" wire:navigate>{{ __('A4 preview') }}</x-ui.button>@endif
                <x-ui.button variant="secondary" icon="wand-sparkles" wire:click="autoFill" loading="autoFill">{{ __('Auto-fill empty places') }}</x-ui.button>
                @if ($paper && $filled === $total)
                    <x-ui.button variant="secondary" icon="copy" wire:click="samples" loading="samples">{{ __('2 equivalent samples') }}</x-ui.button>
                    <x-ui.button icon="check" wire:click="finalise" wire:confirm="{{ __('Choose this as the final paper? Other candidates will be removed.') }}" loading="finalise">{{ __('Choose as final') }}</x-ui.button>
                @endif
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($paper === null)
        <div class="mb-6 flex flex-wrap items-center gap-3 text-sm">
            <span class="text-ink-muted">{{ __('Take questions from') }}</span>
            <x-ui.radio-group inline wire:model.live="source" :options="['pool' => __('Setters\' pool'), 'bank' => __('Whole course bank')]" />
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-3">
            @foreach ($sections as $s => $places)
                @php($sec = $structure['sections'][$s] ?? ['title' => '', 'rule' => ['type' => 'all']])
                <x-ui.card wire:key="cs-{{ $s }}" :title="$sec['title']" :description="match ($sec['rule']['type'] ?? 'all') { 'any' => __('Answer any :n', ['n' => $sec['rule']['count'] ?? '']), 'either_or' => __('Answer one of each pair'), default => __('Answer all') }" :padding="false">
                    @foreach ($places as $p)
                        @php($q = $p['question'] ? ($questions[$p['question']] ?? null) : null)
                        @php($key = (string) $p['key'])
                        @if (! $loop->first && $p['group'] !== null && $p['group'] === $places[$loop->index - 1]['group'] && $p['slot'] !== $places[$loop->index - 1]['slot'])
                            <p wire:key="or-{{ $key }}" class="border-b border-line bg-surface-muted py-1 text-center text-xs font-semibold tracking-widest text-ink-muted">{{ __('OR') }}</p>
                        @endif
                        <div wire:key="cp-{{ $key }}" @class(['flex items-start gap-3 border-b border-line px-4 py-3 text-sm last:border-0', 'bg-primary/5 ring-1 ring-inset ring-primary' => $selected === $key])>
                            <button type="button" wire:click="select('{{ $key }}')" @disabled(! $editable) class="w-12 shrink-0 text-left font-semibold text-ink">{{ $p['part'] ? $p['slot'].'('.$p['part'].')' : $p['slot'] }}</button>
                            <div class="min-w-0 flex-1">
                                @if ($q)
                                    <p class="whitespace-pre-line text-ink">{{ $q['text'] }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ __('Unit :u', ['u' => $q['unit']]) }}@if ($q['co_code']) · {{ $q['co_code'] }}@endif @if ($q['bloom_level']) · {{ \App\Support\Format::label($q['bloom_level']) }}@endif · {{ \App\Support\Format::label($q['difficulty']) }}@if ($q['setter']) · {{ $q['setter'] }}@endif</p>
                                @else
                                    <button type="button" wire:click="select('{{ $key }}')" @disabled(! $editable) class="text-left text-ink-subtle hover:text-primary">{{ __('Empty: choose a question') }}</button>
                                    @if ($limits($p['constraints']))<p class="mt-1 text-xs text-ink-subtle">{{ $limits($p['constraints']) }}</p>@endif
                                @endif
                            </div>
                            <span class="shrink-0 text-xs font-medium text-ink-muted">{{ $p['marks'] + 0 }}</span>
                            @if ($editable && $q)
                                <span class="flex shrink-0 gap-0.5">
                                    <x-ui.button size="sm" variant="ghost" :icon="$p['locked'] ? 'lock' : 'lock-open'" wire:click="toggleLock('{{ $key }}')" @class(['text-warning' => $p['locked']])><span class="sr-only">{{ $p['locked'] ? __('Unlock') : __('Lock') }}</span></x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" icon="x" wire:click="clear('{{ $key }}')" :disabled="$p['locked']"><span class="sr-only">{{ __('Clear') }}</span></x-ui.button>
                                </span>
                            @endif
                        </div>
                    @endforeach
                </x-ui.card>
            @endforeach
        </div>

        <div class="lg:col-span-2">
            <div class="space-y-4 lg:sticky lg:top-4">
                <x-ui.card :title="$place ? __('Questions for Q:k (:m marks)', ['k' => $place['part'] ? $place['slot'].'('.$place['part'].')' : $place['slot'], 'm' => $place['marks'] + 0]) : __('Choose a place')" :description="$place ? ($limits($place['constraints']) ?: __('Any unit or CO.')) : __('Click a question number on the left to see the questions that fit it.')" :padding="false">
                    @if ($place)
                        <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-2 text-xs">
                            <select wire:model.live="unitFilter" class="rounded-md border border-line bg-surface px-2 py-1 text-xs">
                                <option value="">{{ __('All units') }}</option>
                                @foreach ($questions->pluck('unit')->filter()->unique()->sort() as $u)<option wire:key="uf-{{ $u }}" value="{{ $u }}">{{ __('Unit :u', ['u' => $u]) }}</option>@endforeach
                            </select>
                            <label class="flex items-center gap-1.5"><input type="checkbox" wire:model.live="onlyUnused" class="accent-primary">{{ __('Hide questions already placed') }}</label>
                        </div>
                        <div class="max-h-[60vh] overflow-y-auto">
                            @forelse ($candidates as $c)
                                <button type="button" wire:key="cc-{{ $c['id'] }}" wire:click="place('{{ $c['id'] }}')" @class(['block w-full border-b border-line px-4 py-2.5 text-left text-sm last:border-0 hover:bg-surface-muted', 'bg-success/5' => $c['id'] === $place['question']])>
                                    <span class="whitespace-pre-line text-ink">{{ \Illuminate\Support\Str::limit($c['text'], 220) }}</span>
                                    <span class="mt-1 block text-xs text-ink-muted">{{ __('Unit :u', ['u' => $c['unit']]) }}@if ($c['co_code']) · {{ $c['co_code'] }}@endif · {{ \App\Support\Format::label($c['difficulty']) }}@if ($c['weightage']) · {{ __('weight :w', ['w' => $c['weightage']]) }}@endif @if ($c['setter']) · {{ $c['setter'] }}@endif</span>
                                </button>
                            @empty
                                <x-ui.empty-state compact icon="search-x" :title="__('No question fits')" :description="$d['source'] === 'pool' ? __('Ask setters for more, or start a paper from the whole course bank.') : __('Add questions of this kind to the course bank.')" />
                            @endforelse
                        </div>
                    @endif
                </x-ui.card>

                @if ($paper && $paper['stats']['marks'] > 0)
                    <x-ui.card :title="__('Balance')">
                        <dl class="space-y-1.5 text-xs">
                            <div class="flex justify-between gap-2"><dt class="text-ink-muted">{{ __('Marks by unit') }}</dt><dd>@foreach ($paper['stats']['units'] as $u => $m){{ __('U:u', ['u' => $u]) }} {{ $m + 0 }}@if (! $loop->last) · @endif @endforeach</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-ink-muted">{{ __('Marks by CO') }}</dt><dd>@foreach ($paper['stats']['outcomes'] as $c => $m){{ $c }} {{ $m + 0 }}@if (! $loop->last) · @endif @endforeach</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-ink-muted">{{ __('Difficulty') }}</dt><dd>@foreach ($paper['stats']['difficulty'] as $k => $n){{ \App\Support\Format::label($k) }} ×{{ $n }}@if (! $loop->last) · @endif @endforeach</dd></div>
                        </dl>
                        <p class="mt-2 text-xs text-ink-subtle">{{ __('Counts every placed question, including both choices of an OR pair.') }}</p>
                    </x-ui.card>
                @endif
                @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
            </div>
        </div>
    </div>
</div>
