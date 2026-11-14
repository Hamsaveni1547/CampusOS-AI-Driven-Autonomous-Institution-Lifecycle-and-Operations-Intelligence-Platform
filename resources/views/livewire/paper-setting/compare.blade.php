<div>
    <x-ui.page-header :title="__('Compare papers')" :description="$board['title'].' · '.$board['course']['code'].' '.$board['course']['title']" :back="route('paper-setting.show', $requestId)" :back-label="__('Paper board')">
        <x-slot:actions>
            <label class="flex items-center gap-2 text-sm text-ink-muted"><input type="checkbox" wire:model.live="answers" class="accent-primary">{{ __('Show answers') }}</label>
        </x-slot:actions>
    </x-ui.page-header>

    @if (count($options) < 2)
        <x-ui.empty-state icon="files" :title="__('Need two candidate papers')" :description="__('Generate papers or compose one on the board, then compare them here.')" />
    @else
        <div class="grid gap-6 xl:grid-cols-2">
            @foreach (['a' => $left, 'b' => $right] as $side => $paper)
                <section wire:key="side-{{ $side }}" class="min-w-0 space-y-3">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <x-ui.select class="w-56" :label="$side === 'a' ? __('Left') : __('Right')" wire:model.live="{{ $side }}" :options="$options" />
                        @if ($paper && $board['status'] === 'open')
                            <span class="flex gap-2">
                                <x-ui.button size="sm" variant="secondary" icon="pencil" :href="route('paper-setting.compose', [$requestId, 'paper' => $paper['id']])" wire:navigate>{{ __('Edit') }}</x-ui.button>
                                <x-ui.button size="sm" icon="check" wire:click="finalise('{{ $paper['id'] }}')" wire:confirm="{{ __('Choose this as the final paper? Other candidates will be removed.') }}" loading="finalise">{{ __('Choose as final') }}</x-ui.button>
                            </span>
                        @endif
                    </div>
                    @if ($paper)
                        <div class="flex flex-wrap gap-1.5 text-xs">
                            @foreach ($paper['stats']['units'] as $u => $m)<x-ui.badge wire:key="su-{{ $side }}-{{ $u }}" size="sm">{{ __('U:u · :m', ['u' => $u, 'm' => $m + 0]) }}</x-ui.badge>@endforeach
                            @foreach ($paper['stats']['outcomes'] as $co => $m)<x-ui.badge wire:key="sc-{{ $side }}-{{ $co }}" size="sm" tone="info">{{ $co }} · {{ $m + 0 }}</x-ui.badge>@endforeach
                        </div>
                        <div class="[zoom:0.72]">
                            <x-paper.a4-sheet :layout="$paper['layout']" />
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</div>
