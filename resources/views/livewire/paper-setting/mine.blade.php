@php($editable = $d['status'] === 'open' && $d['my_status'] !== 'submitted')
<div>
    <x-ui.page-header :title="$d['title']" :description="$d['course']['code'].' '.$d['course']['title'].(isset($d['exam']['title']) && $d['exam']['title'] !== '' ? ' · '.$d['exam']['title'] : '').' · '.__('due :d', ['d' => \App\Support\Format::date($d['deadline'])])" :back="route('paper-setting.index')" :back-label="__('Paper setting')">
        <x-slot:meta><x-ui.status-badge :status="$d['my_status']" /></x-slot:meta>
        @if ($editable)
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="plus" wire:click="open">{{ __('Add question') }}</x-ui.button>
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
                            <span class="text-ink-muted">{{ $row['have'] }} / {{ $row['needed'] }}</span>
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
                            <x-ui.button size="sm" variant="ghost" icon="pencil" wire:click="open('{{ $q['id'] }}')"><span class="sr-only">{{ __('Edit') }}</span></x-ui.button>
                            <x-ui.button size="sm" variant="ghost" icon="trash-2" wire:click="remove('{{ $q['id'] }}')" wire:confirm="{{ __('Remove this question?') }}"><span class="sr-only">{{ __('Remove') }}</span></x-ui.button>
                        </span>
                    @endif
                </div>
            @empty
                <x-ui.empty-state compact icon="file-question" :title="__('No questions yet')" :description="__('Add questions unit-wise. The coverage panel shows when the paper pattern is met.')" />
            @endforelse
        </x-ui.card>
    </div>

    <x-ui.modal name="setter-question" :title="($form['id'] ?? null) ? __('Edit question') : __('Add question')" size="lg">
        <form wire:submit="save" id="setter-question-form" class="space-y-5">
            <x-ui.fieldset :legend="__('Question')" columns="1">
                <x-ui.textarea :label="__('Question')" wire:model="form.text" rows="4" required />
                @if (($form['type'] ?? '') === 'mcq')
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (range(0, 3) as $i)<x-ui.input wire:key="mo-{{ $i }}" :label="__('Option :n', ['n' => $i + 1])" wire:model="form.options.{{ $i }}" />@endforeach
                    </div>
                @endif
            </x-ui.fieldset>
            <x-ui.fieldset :legend="__('Where it fits')" :description="__('Used to match the paper pattern and balance units and outcomes.')" columns="4">
                @if ($d['units'] ?? [])<x-ui.select :label="__('Unit')" wire:model="form.unit" :options="collect($d['units'])->mapWithKeys(fn ($u) => [$u['number'] => $u['number'].' · '.$u['title']])->all()" required />@else<x-ui.input type="number" min="1" :label="__('Unit')" wire:model="form.unit" required />@endif
                <x-ui.select :label="__('Type')" wire:model.live="form.type" :options="$types" required />
                <x-ui.input type="number" step="0.5" min="0.5" :label="__('Marks')" wire:model="form.marks" required />
                @if ($d['outcomes'] ?? [])<x-ui.select :label="__('CO')" wire:model="form.co_code" :options="collect($d['outcomes'])->mapWithKeys(fn ($o) => [$o['code'] => $o['code']])->all()" :placeholder="__('None')" optional />@else<x-ui.input :label="__('CO')" wire:model="form.co_code" placeholder="CO1" optional />@endif
                <x-ui.select :label="__('Bloom level')" wire:model="form.bloom_level" :options="$blooms" optional />
                <x-ui.select :label="__('Difficulty')" wire:model="form.difficulty" :options="$difficulties" required />
                <x-ui.select :label="__('Weightage')" wire:model="form.weightage" :options="[1 => '1 · '.__('low'), 2 => '2', 3 => '3', 4 => '4', 5 => '5 · '.__('must ask')]" optional class="sm:col-span-2" />
            </x-ui.fieldset>
            <x-ui.fieldset :legend="__('Answer')" columns="1">
                <x-ui.textarea :label="__('Expected answer / scheme')" wire:model="form.answer" rows="2" optional />
            </x-ui.fieldset>
            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'setter-question')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="setter-question-form" loading="save">{{ __('Save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
