<div>
    <x-ui.page-header :title="__('Post announcements')" :description="__('Save a draft, check it, then publish. Publishing notifies everyone in the audience.')" :back="route('announcements.index')" :back-label="__('Announcements')">
        <x-slot:actions><x-ui.button icon="plus" :href="route('announcements.create')" wire:navigate>{{ __('New announcement') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 w-48"><x-ui.select wire:model.live="status" :options="['draft' => __('Drafts'), 'published' => __('Published'), 'withdrawn' => __('Withdrawn')]" :placeholder="__('All')" /></div>

    <x-ui.table :empty="$items === []">
        <x-slot:head>
            <x-ui.th>{{ __('Announcement') }}</x-ui.th>
            <x-ui.th>{{ __('Audience') }}</x-ui.th>
            <x-ui.th>{{ __('Seen') }}</x-ui.th>
            <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
        </x-slot:head>
        @foreach ($items as $a)
            <x-ui.tr wire:key="ma-{{ $a['id'] }}">
                <x-ui.td primary>
                    <a href="{{ route('announcements.show', $a['id']) }}" wire:navigate class="font-medium text-ink hover:underline">{{ $a['title'] }}</a>
                    <span class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-ink-subtle"><x-ui.status-badge :status="$a['status']" size="sm" />{{ $a['from'] }}@if ($a['published_at']) · {{ \App\Support\Format::date($a['published_at']) }}@endif</span>
                </x-ui.td>
                <x-ui.td :label="__('Audience')">{{ $a['audience'] }}@if ($a['recipients_count'])<span class="block text-xs text-ink-muted">{{ trans_choice(':n person|:n people', $a['recipients_count'], ['n' => $a['recipients_count']]) }}</span>@endif</x-ui.td>
                <x-ui.td :label="__('Seen')">@if ($a['status'] !== 'draft'){{ $a['read_count'] }} / {{ $a['recipients_count'] }}@if ($a['requires_ack'])<span class="block text-xs text-ink-muted">{{ __(':n acknowledged', ['n' => $a['ack_count']]) }}</span>@endif @else — @endif</x-ui.td>
                <x-ui.td class="whitespace-nowrap text-right">
                    @if ($a['status'] === 'draft')
                        <x-ui.button size="sm" variant="ghost" :href="route('announcements.edit', $a['id'])" wire:navigate>{{ __('Edit') }}</x-ui.button>
                        <x-ui.button size="sm" :icon="$a['publish_at'] ? 'clock' : 'send'" wire:click="publish('{{ $a['id'] }}')" wire:confirm="{{ $a['publish_at'] ? __('Schedule it to go out at the chosen time?') : __('Publish and notify everyone in the audience?') }}">{{ $a['publish_at'] ? __('Schedule') : __('Publish') }}</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" icon="trash-2" wire:click="delete('{{ $a['id'] }}')" wire:confirm="{{ __('Delete this draft?') }}"><span class="sr-only">{{ __('Delete') }}</span></x-ui.button>
                    @elseif ($a['status'] === 'scheduled')
                        <span class="mr-2 text-xs text-ink-muted">{{ __('Goes out :d', ['d' => \App\Support\Format::dateTime($a['publish_at'])]) }}</span>
                        <x-ui.button size="sm" variant="ghost" wire:click="withdraw('{{ $a['id'] }}')">{{ __('Cancel schedule') }}</x-ui.button>
                    @elseif ($a['status'] === 'published')
                        <x-ui.button size="sm" variant="ghost" wire:click="withdraw('{{ $a['id'] }}')" wire:confirm="{{ __('Withdraw this announcement? People will no longer see it.') }}">{{ __('Withdraw') }}</x-ui.button>
                    @endif
                </x-ui.td>
            </x-ui.tr>
        @endforeach
        <x-slot:emptyState><x-ui.empty-state compact icon="megaphone" :title="__('No announcements yet')" /></x-slot:emptyState>
    </x-ui.table>

</div>
