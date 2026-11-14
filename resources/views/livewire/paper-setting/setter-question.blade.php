<div>
    <x-ui.page-header :title="$questionId ? __('Edit question') : __('Write a question')" :description="$d['title'].' · '.$d['course']['code'].' '.$d['course']['title']" :back="route('paper-setting.mine', $requestId)" :back-label="__('My questions')" />

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <x-ui.card>
                <x-ui.fieldset :legend="__('Question')" columns="1">
                    <x-ui.textarea :label="__('Question')" wire:model="form.text" rows="6" required />
                    @if ($form['type'] === 'mcq')
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach (range(0, 3) as $i)<x-ui.input wire:key="so-{{ $i }}" :label="__('Option :n', ['n' => $i + 1])" wire:model="form.options.{{ $i }}" />@endforeach
                        </div>
                    @endif
                </x-ui.fieldset>
            </x-ui.card>
            <x-ui.card>
                <x-ui.fieldset :legend="__('Where it fits')" :description="__('Matched against the paper pattern.')" columns="3">
                    @if ($d['units'] ?? [])<x-ui.select :label="__('Unit')" wire:model.live="form.unit" :options="collect($d['units'])->mapWithKeys(fn ($u) => [$u['number'] => $u['number'].' · '.$u['title']])->all()" required />@else<x-ui.input type="number" min="1" :label="__('Unit')" wire:model.live="form.unit" required />@endif
                    <x-ui.select :label="__('Type')" wire:model.live="form.type" :options="$types" required />
                    <x-ui.input type="number" step="0.5" min="0.5" :label="__('Marks')" wire:model.live.debounce.500ms="form.marks" required />
                    @if ($d['outcomes'] ?? [])<x-ui.select :label="__('CO')" wire:model.live="form.co_code" :options="collect($d['outcomes'])->mapWithKeys(fn ($o) => [$o['code'] => $o['code']])->all()" :placeholder="__('None')" optional />@else<x-ui.input :label="__('CO')" wire:model.live.debounce.500ms="form.co_code" placeholder="CO1" optional />@endif
                    <x-ui.select :label="__('Bloom level')" wire:model.live="form.bloom_level" :options="$blooms" optional />
                    <x-ui.select :label="__('Difficulty')" wire:model.live="form.difficulty" :options="$difficulties" required />
                    <x-ui.select :label="__('Weightage')" wire:model="form.weightage" :options="[1 => '1 · '.__('low'), 2 => '2', 3 => '3', 4 => '4', 5 => '5 · '.__('must ask')]" optional />
                </x-ui.fieldset>
            </x-ui.card>
            <x-ui.card>
                <x-ui.fieldset :legend="__('Answer')" columns="1">
                    <x-ui.textarea :label="__('Expected answer / marking scheme')" wire:model="form.answer" rows="3" optional />
                </x-ui.fieldset>
            </x-ui.card>
            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
        </div>

        <div class="space-y-4">
            <x-ui.card :title="__('Written for')">
                @if ($r)
                    <p class="text-sm font-medium text-ink">{{ __(':m-mark question', ['m' => $r['marks'] + 0]) }}</p>
                    <ul class="mt-2 space-y-1 text-xs text-ink-muted">
                        @if ($r['type'])<li>{{ __('Type: :t', ['t' => $types[$r['type']] ?? $r['type']]) }}</li>@endif
                        @if ($r['units'])<li>{{ __('Unit :u', ['u' => implode(' / ', $r['units'])]) }}</li>@endif
                        @if ($r['cos'])<li>{{ implode(' / ', $r['cos']) }}</li>@endif
                        @if ($r['bloom'])<li>{{ __('Bloom: :b', ['b' => implode(' / ', $r['bloom'])]) }}</li>@endif
                        @if ($r['difficulty'])<li>{{ __('Difficulty: :d', ['d' => $r['difficulty']]) }}</li>@endif
                    </ul>
                    <p class="mt-2 text-xs text-ink-muted">{{ __(':h of :n written', ['h' => $r['have'], 'n' => $r['needed']]) }}</p>
                    @if ($misfits)
                        <x-ui.alert tone="warning" class="mt-3">{{ __('This will not count for this row: :m.', ['m' => implode('; ', $misfits)]) }}</x-ui.alert>
                    @else
                        <p class="mt-3 flex items-center gap-1.5 text-sm text-success"><x-ui.icon name="circle-check" class="size-4" />{{ __('Fits this row') }}</p>
                    @endif
                @else
                    <p class="text-sm text-ink-muted">{{ __('A free question. It counts towards whichever row of the checklist it fits.') }}</p>
                @endif
            </x-ui.card>
            <div class="flex flex-col gap-2">
                <x-ui.button type="submit" icon="check" loading="save" class="w-full">{{ __('Save') }}</x-ui.button>
                @unless ($questionId)<x-ui.button type="button" variant="secondary" wire:click="save(true)" class="w-full">{{ __('Save and write another') }}</x-ui.button>@endunless
            </div>
        </div>
    </form>
</div>
