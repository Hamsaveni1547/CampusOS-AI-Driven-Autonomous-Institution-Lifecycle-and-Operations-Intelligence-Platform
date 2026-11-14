<div>
    <x-ui.page-header :title="__('Paper setting')" :description="__('Selected faculty submit questions unit-wise; the HOD or exam cell builds candidate papers from them, compares, and sends one for review and sealing.')">
        @if ($canManage)
            <x-slot:actions><x-ui.button icon="send" :href="route('paper-setting.create')" wire:navigate>{{ __('Ask setters') }}</x-ui.button></x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        @if ($canManage)
            <x-ui.card :title="__('Requests')" :padding="false">
                @forelse ($d['requests'] as $r)
                    <a wire:key="pr-{{ $r['id'] }}" href="{{ route('paper-setting.show', $r['id']) }}" wire:navigate class="flex items-center justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-0 hover:bg-surface-muted">
                        <span><span class="font-medium text-ink">{{ $r['title'] }}</span><span class="block text-xs text-ink-muted">{{ $r['course']['code'] }} · {{ __('due :d', ['d' => \App\Support\Format::date($r['deadline'])]) }}</span></span>
                        <span class="flex items-center gap-2"><span class="text-xs text-ink-muted">{{ __(':s/:t submitted', ['s' => $r['setters']['submitted'], 't' => $r['setters']['total']]) }}</span><x-ui.status-badge size="sm" :status="$r['overdue'] ? 'overdue' : $r['status']" /></span>
                    </a>
                @empty
                    <p class="px-5 py-3 text-sm text-ink-muted">{{ __('No requests yet.') }}</p>
                @endforelse
            </x-ui.card>
        @endif

        <x-ui.card :title="__('Asked of me')" :description="__('Confidential: do not share these questions.')" :padding="false">
            @forelse ($d['invitations'] as $r)
                <a wire:key="pi-{{ $r['id'] }}" href="{{ route('paper-setting.mine', $r['id']) }}" wire:navigate class="flex items-center justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-0 hover:bg-surface-muted">
                    <span><span class="font-medium text-ink">{{ $r['title'] }}</span><span class="block text-xs text-ink-muted">{{ $r['course']['code'] }} {{ $r['course']['title'] }} · {{ __('due :d', ['d' => \App\Support\Format::date($r['deadline'])]) }}</span></span>
                    <x-ui.status-badge size="sm" :status="$r['my_status']" />
                </a>
            @empty
                <p class="px-5 py-3 text-sm text-ink-muted">{{ __('You have not been asked to set any paper.') }}</p>
            @endforelse
        </x-ui.card>
    </div>

</div>
