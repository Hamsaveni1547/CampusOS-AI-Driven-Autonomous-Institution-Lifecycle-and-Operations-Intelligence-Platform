{{--
    The one way AI output is shown: a violet-edged card with a sparkle title, the content, a reminder that it is
    an AI draft, and the actions the person can take (accept, edit, save, discard…).

    <x-ai.result :title="__('Your numbers today')" close="$set('explanation', null)">
        <p>…</p>
        <x-slot:tools><x-ai.button …>ಕನ್ನಡ</x-ai.button></x-slot:tools>      (optional, top right)
        <x-slot:actions><x-ui.button …>Save as note</x-ui.button></x-slot:actions>  (optional, bottom)
    </x-ai.result>

    note: override the reminder line (e.g. what was and was not sent to the AI); false hides it.
--}}
@props(['title', 'close' => null, 'note' => null])
<section {{ $attributes->class(['rounded-xl border border-violet-200 bg-violet-50/60 p-4 dark:border-violet-800 dark:bg-violet-950/30']) }} aria-label="{{ $title }}">
    <header class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <p class="flex items-center gap-1.5 text-sm font-medium text-violet-800 dark:text-violet-300"><x-ui.icon name="sparkles" class="size-4" />{{ $title }}</p>
        <span class="flex items-center gap-1">
            {{ $tools ?? '' }}
            @if ($close)
                <x-ui.button size="sm" variant="ghost" icon="x" wire:click="{{ $close }}"><span class="sr-only">{{ __('Close') }}</span></x-ui.button>
            @endif
        </span>
    </header>

    <div class="text-sm text-ink">{{ $slot }}</div>

    @if (isset($actions) || $note !== false)
        <footer class="mt-3 flex flex-wrap items-center gap-2">
            {{ $actions ?? '' }}
            @if ($note !== false)
                <span class="text-xs text-ink-subtle">{{ $note ?? __('AI draft — check before using.') }}</span>
            @endif
        </footer>
    @endif
</section>
