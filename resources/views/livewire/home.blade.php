@php
    $hour = (int) now()->setTimezone($currentUser?->timezone() ?? 'Asia/Kolkata')->format('G');
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening'));
@endphp
<div>
    <x-ui.page-header :title="$greeting.', '.strtok((string) $currentUser?->name(), ' ')"
        :description="$term ? __(':term · :year', ['term' => $term['name'], 'year' => $term['academic_year']['name'] ?? '']) : ($currentUser?->institution()['name'] ?? null)" />

    @if ($currentUser && ! $currentUser->get('mfa.enabled'))
        <x-ui.alert tone="warning" :title="__('Protect your account with two-step verification')" class="mb-6">
            {{ __('It takes a minute and stops others signing in even if they know your password.') }}
            <x-slot:actions><x-ui.button size="sm" variant="secondary" :href="route('account.security')">{{ __('Set it up') }}</x-ui.button></x-slot:actions>
        </x-ui.alert>
    @endif

    @if ($candidate !== null)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/30 bg-primary-soft/40 p-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-primary-ink">{{ __('Candidate profile') }}</p>
                @if ($candidate)
                    <p class="mt-1 text-sm text-ink">{{ $candidate['seat']['programme']['name'] ?? '' }} · <span class="font-mono">{{ $candidate['application_no'] ?? __('Draft') }}</span></p>
                    <p class="text-xs text-ink-muted">{{ __('Your application number is your ID until admission. After the admission fee is paid you get a register number and this becomes your student account.') }}</p>
                @else
                    <p class="mt-1 text-sm text-ink">{{ __('You have not started an application yet.') }}</p>
                @endif
            </div>
            <span class="flex items-center gap-2">
                @if ($candidate)<x-ui.status-badge :status="$candidate['status']" :label="$candidate['status_label'] ?? null" />@endif
                <x-ui.button size="sm" :href="$candidate ? route('my-applications.show', $candidate['id']) : route('my-applications.index')" icon-right="arrow-right">{{ $candidate ? __('Open application') : __('Start application') }}</x-ui.button>
            </span>
        </div>
    @endif

    @if ($attention !== [] || $actions !== [])
        <div class="mb-6 grid gap-6 lg:grid-cols-3">
            <x-ui.card class="lg:col-span-2" :title="__('Needs your attention')" :padding="false">
                @forelse ($attention as $item)
                    <a wire:key="att-{{ $item['key'] }}" href="{{ $item['url'] ?? '#' }}" @if ($item['url']) wire:navigate @endif class="flex items-center gap-3 border-b border-line px-5 py-3 text-sm last:border-0 hover:bg-surface-muted">
                        <span @class(['flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold tabular', 'bg-danger-soft text-danger' => $item['urgent'], 'bg-primary-soft text-primary-ink' => ! $item['urgent']])>{{ $item['count'] }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-ink">{{ __($item['label']) }}</span>
                            @if ($item['hint'])<span class="block text-xs text-ink-muted">{{ $item['hint'] }}</span>@endif
                        </span>
                        <x-ui.icon name="chevron-right" class="size-4 text-ink-subtle" />
                    </a>
                @empty
                    <x-ui.empty-state compact icon="circle-check" :title="__('Nothing waiting on you')" :description="__('Approvals, deadlines and alerts that need you appear here.')" />
                @endforelse
            </x-ui.card>

            @if ($actions !== [])
                <x-ui.card :title="__('Quick actions')">
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($actions as $action)
                            <a wire:key="qa-{{ $loop->index }}" href="{{ $action['url'] }}" wire:navigate class="flex flex-col items-center gap-2 rounded-lg border border-line px-3 py-4 text-center text-sm font-medium text-ink transition hover:border-primary/50 hover:bg-primary-soft/30">
                                <x-ui.icon :name="$action['icon']" class="size-5 text-primary" />{{ $action['label'] }}
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>
    @endif

    @if ($cards !== [] && $aiOn)
        @if ($explanation)
            <div class="mb-4 rounded-xl border border-violet-200 bg-violet-50/60 p-4 dark:border-violet-800 dark:bg-violet-950/30">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <p class="flex items-center gap-1.5 text-sm font-medium text-violet-800 dark:text-violet-300"><x-ui.icon name="sparkles" class="size-4" />{{ __('Your numbers today') }}</p>
                    <span class="flex gap-1">
                        <x-ai.button wire:click="explain('{{ $explanation['language'] === 'kn' ? 'en' : 'kn' }}')" loading="explain">{{ $explanation['language'] === 'kn' ? 'English' : 'ಕನ್ನಡ' }}</x-ai.button>
                        <x-ui.button size="sm" variant="ghost" icon="x" wire:click="$set('explanation', null)"><span class="sr-only">{{ __('Close') }}</span></x-ui.button>
                    </span>
                </div>
                <p class="text-sm text-ink">{{ $explanation['summary'] }}</p>
                @if ($explanation['suggestion'])<p class="mt-2 text-sm text-ink"><span class="font-medium">{{ __('Suggestion:') }}</span> {{ $explanation['suggestion'] }}</p>@endif
                <p class="mt-2 text-xs text-ink-subtle">{{ __('Written by AI from the figures below. Check before acting.') }}</p>
            </div>
        @else
            <div class="mb-3 flex justify-end">
                <x-ai.button size="md" wire:click="explain" loading="explain">{{ __('Explain these numbers') }}</x-ai.button>
            </div>
        @endif
    @endif

    @if ($cards !== [])
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($cards as $card)
                @php
                    $value = match (true) {
                        $card['value'] === null => '—',
                        $card['format'] === 'money' => '₹'.number_format((float) $card['value'], 0),
                        $card['format'] === 'percent' => $card['value'].'%',
                        default => $card['value'],
                    };
                @endphp
                <x-ui.stat wire:key="dc-{{ $card['key'] }}" :label="__($card['label'])" :value="$value" :hint="$card['hint']" :href="$card['url']"
                    :tone="$card['tone'] === 'neutral' ? 'primary' : $card['tone']" :icon="['danger' => 'circle-alert', 'warning' => 'bell', 'success' => 'circle-check'][$card['tone']] ?? 'chart-column'" />
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="__('Latest notifications')" :padding="false">
                <x-slot:actions><x-ui.button size="sm" variant="ghost" :href="route('notifications.index')" icon-right="arrow-right">{{ __('View all') }}</x-ui.button></x-slot:actions>
                @forelse ($notifications as $notification)
                    <div wire:key="n-{{ $notification['id'] }}" @class(['flex gap-3 border-b border-line px-5 py-3.5 last:border-0', 'bg-primary-soft/30' => ! $notification['read_at']])>
                        <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-primary' => ! $notification['read_at'], 'bg-transparent' => $notification['read_at']])></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-ink">{{ $notification['title'] }}</p>
                            <p class="mt-0.5 line-clamp-2 text-sm text-ink-muted">{{ $notification['body'] }}</p>
                        </div>
                        <x-ui.time :value="$notification['created_at']" class="shrink-0 text-xs text-ink-subtle" />
                    </div>
                @empty
                    <x-ui.empty-state compact icon="inbox" :title="__('You are all caught up')" :description="__('New messages about your account and work appear here.')" />
                @endforelse
            </x-ui.card>

            @if ($today !== [])
                <x-ui.card :title="__('Today')" :padding="false">
                    <x-slot:actions><x-ui.button size="sm" variant="ghost" :href="route('my-timetable.show')" icon-right="arrow-right">{{ __('Timetable') }}</x-ui.button></x-slot:actions>
                    @foreach ($today as $period)
                        <div wire:key="td-{{ $loop->index }}" @class(['flex items-center gap-3 border-b border-line px-5 py-2.5 text-sm last:border-0', 'opacity-60' => ($period['status'] ?? '') === 'cancelled'])>
                            <span class="w-24 shrink-0 tabular text-xs text-ink-muted">{{ $period['starts_at'] }}–{{ $period['ends_at'] }}</span>
                            <span class="min-w-0 flex-1"><span class="font-medium text-ink">{{ $period['course']['code'] }}</span> <span class="text-ink-muted">{{ $period['course']['title'] }}</span></span>
                            <span class="shrink-0 text-xs text-ink-muted">{{ $period['room'] ?? '' }}</span>
                            @if (! in_array($period['status'] ?? 'regular', ['regular', 'scheduled'], true))<x-ui.badge size="sm" tone="warning">{{ \App\Support\Format::label($period['status']) }}</x-ui.badge>@endif
                        </div>
                    @endforeach
                </x-ui.card>
            @endif
        </div>

        <x-ui.card :title="__('Coming up')" :padding="false">
            <x-slot:actions><x-ui.button size="sm" variant="ghost" :href="route('calendar.index')" icon-right="arrow-right">{{ __('Calendar') }}</x-ui.button></x-slot:actions>
            @forelse ($events as $event)
                <div wire:key="e-{{ $event['id'] }}" class="flex gap-3 border-b border-line px-5 py-3 last:border-0">
                    <div class="w-11 shrink-0 rounded-md border border-line text-center">
                        <p class="bg-surface-muted text-[10px] font-semibold uppercase text-ink-muted">{{ \App\Support\Format::date($event['starts_on'], 'M') }}</p>
                        <p class="tabular py-0.5 text-base font-semibold text-ink">{{ \App\Support\Format::date($event['starts_on'], 'j') }}</p>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-ink">{{ $event['title'] }}</p>
                        <p class="text-xs text-ink-muted">
                            {{ \App\Support\Format::label($event['type']) }}
                            @if ($event['ends_on'] !== $event['starts_on']) · {{ __('until :date', ['date' => \App\Support\Format::date($event['ends_on'], 'd M')]) }} @endif
                        </p>
                    </div>
                    @if ($event['is_holiday'])<x-ui.badge tone="success" size="sm" class="ml-auto self-start">{{ __('Holiday') }}</x-ui.badge>@endif
                </div>
            @empty
                <x-ui.empty-state compact icon="calendar" :title="__('Nothing in the next 30 days')" />
            @endforelse
        </x-ui.card>
    </div>
</div>
