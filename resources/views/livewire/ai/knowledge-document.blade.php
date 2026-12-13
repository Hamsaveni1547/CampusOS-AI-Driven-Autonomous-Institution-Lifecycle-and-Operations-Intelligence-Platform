<div>
    <x-ui.page-header :title="$d['title']" :description="$d['summary']" :back="route('assistant')" :back-label="__('Ask CampusOS')">
        <x-slot:meta><x-ui.status-badge :status="$d['status']" /></x-slot:meta>
    </x-ui.page-header>

    <x-ui.card>
        <dl class="mb-5 grid gap-3 text-sm sm:grid-cols-4">
            <div><dt class="text-xs text-ink-subtle">{{ __('Area') }}</dt><dd class="text-ink">{{ $d['category_label'] }}</dd></div>
            <div><dt class="text-xs text-ink-subtle">{{ __('Version') }}</dt><dd class="text-ink">v{{ $d['version'] }}</dd></div>
            <div><dt class="text-xs text-ink-subtle">{{ __('Effective from') }}</dt><dd class="text-ink">{{ $d['effective_from'] ? \App\Support\Format::date($d['effective_from']) : '—' }}</dd></div>
            <div><dt class="text-xs text-ink-subtle">{{ __('Approved') }}</dt><dd class="text-ink">{{ $d['approved_at'] ? \App\Support\Format::date($d['approved_at']) : '—' }}</dd></div>
        </dl>
        <article class="prose prose-sm max-w-none dark:prose-invert">{!! \App\Support\Markdown::safe((string) ($d['text'] ?? '')) !!}</article>
    </x-ui.card>
</div>
