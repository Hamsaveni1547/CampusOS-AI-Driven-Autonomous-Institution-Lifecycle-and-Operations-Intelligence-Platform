{{--
    <x-ai.button wire:click="suggest" loading="suggest">Suggest</x-ai.button> — an AI action, marked with a sparkle.
    A thin wrapper over <x-ui.button variant="ai">, so sizes, the loading spinner and focus styles match every other
    button. size: sm (default) | md | lg.
--}}
@props(['loading' => null, 'size' => 'sm', 'icon' => 'sparkles'])
<x-ui.button variant="ai" :size="$size" :icon="$icon" :loading="$loading" {{ $attributes }}>{{ $slot }}</x-ui.button>
