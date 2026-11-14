@php($editable = $d['status'] === 'open' && $d['my_status'] !== 'submitted')
<div>
    <x-ui.page-header :title="$d['title']" :description="$d['course']['code'].' '.$d['course']['title'].(isset($d['exam']['title']) && $d['exam']['title'] !== '' ? ' · '.$d['exam']['title'] : '').' · '.__('due :d', ['d' => \App\Support\Format::date($d['deadline'])])" :back="route('paper-setting.index')" :back-label="__('Paper setting')">
        <x-slot:meta><x-ui.status-badge :status="$d['my_status']" /></x-slot:meta>
        @if ($editable)
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="plus" :href="route('paper-setting.questions.create', $requestId)" wire:navigate>{{ __('Add question') }}</x-ui.button>
                <x-ui.button icon="send" wire:click="submit" wire:confirm="{{ __('Submit your questions? You cannot change them afterwards.') }}" loading="submit">{{ __('Submit') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($d['instructions'])<x-ui.alert class="mb-6" tone="info">{{ $d['instructions'] }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('What to write')" :description="__('From the :b pattern. Each question counts towards one row.', ['b' => $d['blueprint']['name']])">
            @isset($d['demand'])
                <ul class="mb-4 space-y-2 text-sm">
                    @foreach ($d['demand']['rows'] as $row)
                        @php($limits = array_filter([$row['type'] ? ($types[$row['type']] ?? $row['type']) : null, $row['units'] ? __('Unit :u', ['u' => implode('/', $row['units'])]) : null, $row['cos'] ? implode('/', $row['cos']) : null, $row['bloom'] ? implode('/', $row['bloom']) : null, $row['difficulty']]))
                        <li wire:key="dm-{{ $loop->index }}" class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5"><x-ui.icon :name="$row['have'] >= $row['needed'] ? 'circle-check' : 'circle-dashed'" @class(['size-4', 'text-success' => $row['have'] >= $row['needed'], 'text-ink-subtle' => $row['have'] < $row['needed']]) />{{ __(':m-mark', ['m' => $row['marks'] + 0]) }}@if ($limits) <span class="text-xs text-ink-muted">{{ implode(' · ', $limits) }}</span>@endif</span>
                            <span class="flex shrink-0 items-center gap-2"><span class="text-ink-muted">{{ $row['have'] }} / {{ $row['needed'] }}</span>@if ($editable && $row['have'] < $row['needed'])<a href="{{ route('paper-setting.questions.create', [$requestId, 'row' => $loop->index]) }}" wire:navigate class="text-xs font-medium text-primary hover:underline">{{ __('Write') }}</a>@endif</span>
                        </li>
                    @endforeach
                </ul>
                @if ($d['demand']['complete'])<p class="mb-3 text-sm text-success">{{ __('You have written everything asked. Submit when ready.') }}</p>@endif
            @endisset
            <p class="mb-2 text-xs font-medium uppercase text-ink-subtle">{{ __('By part of the paper') }}</p>
            <ul class="space-y-2 text-sm">
                @foreach ($d['coverage']['sections'] as $s)
                    <li wire:key="cv-{{ $loop->index }}" class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5"><x-ui.icon :name="$s['ok'] ? 'circle-check' : 'circle-dashed'" @class(['size-4', 'text-success' => $s['ok'], 'text-ink-subtle' => ! $s['ok']]) />{{ $s['name'] }}</span>
                        <span class="text-ink-muted">{{ $s['available'] }} / {{ $s['needed'] }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-1 border-t border-line pt-3 text-xs text-ink-muted">
                <p>{{ __('Units:') }} @foreach ($d['coverage']['units'] as $u => $n)<x-ui.badge wire:key="cu-{{ $u }}" size="sm" class="mr-1">{{ __('U:u ×:n', ['u' => $u, 'n' => $n]) }}</x-ui.badge>@endforeach</p>
                <p>{{ __('Outcomes:') }} @foreach ($d['coverage']['outcomes'] as $c => $n)<x-ui.badge wire:key="cc-{{ $c }}" size="sm" tone="info" class="mr-1">{{ $c }} ×{{ $n }}</x-ui.badge>@endforeach</p>
                <p>{{ __(':m marks of questions', ['m' => $d['coverage']['marks'] + 0]) }}</p>
            </div>
            @if ($d['coverage']['ready'])<p class="mt-3 text-sm text-success">{{ __('Enough questions for a full paper.') }}</p>@endif
        </x-ui.card>

        <x-ui.card class="lg:col-span-2" :title="__('My questions (:n)', ['n' => count($d['questions'])])" :padding="false">
            @forelse ($d['questions'] as $q)
                <div wire:key="mq-{{ $q['id'] }}" class="flex items-start justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-0">
                    <div class="min-w-0">
                        <p class="whitespace-pre-line text-ink">{{ $q['text'] }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ __('Unit :u', ['u' => $q['unit']]) }} · {{ $types[$q['type']] ?? $q['type'] }} · {{ __(':m marks', ['m' => $q['marks'] + 0]) }}@if ($q['co_code']) · {{ $q['co_code'] }}@endif @if ($q['weightage']) · {{ __('weight :w', ['w' => $q['weightage']]) }}@endif</p>
                        @if ($q['answer'])<p class="mt-1 text-xs text-success">{{ __('Answer:') }} {{ \Illuminate\Support\Str::limit($q['answer'], 120) }}</p>@endif
                    </div>
                    @if ($editable)
                        <span class="flex shrink-0 gap-1">
                            <x-ui.button size="sm" variant="ghost" icon="pencil" :href="route('paper-setting.questions.edit', [$requestId, $q['id']])" wire:navigate><span class="sr-only">{{ __('Edit') }}</span></x-ui.button>
                            <x-ui.button size="sm" variant="ghost" icon="trash-2" wire:click="remove('{{ $q['id'] }}')" wire:confirm="{{ __('Remove this question?') }}"><span class="sr-only">{{ __('Remove') }}</span></x-ui.button>
                        </span>
                    @endif
                </div>
            @empty
                <x-ui.empty-state compact icon="file-question" :title="__('No questions yet')" :description="__('Add questions unit-wise. The coverage panel shows when the paper pattern is met.')" />
            @endforelse
        </x-ui.card>
    </div>

</div>
