{{--
    A titled group of fields inside a form (dialogs and drawers). Long forms are split into a few of these.
    <x-ui.fieldset :legend="__('Tags')" columns="3"> …fields… </x-ui.fieldset>
--}}
@props(['legend', 'description' => null, 'columns' => 2])
<fieldset {{ $attributes->class(['min-w-0 border-t border-line pt-4 first:border-t-0 first:pt-0']) }}>
    <legend class="float-left mb-3 w-full">
        <span class="block text-xs font-semibold uppercase tracking-wide text-ink-subtle">{{ $legend }}</span>
        @if ($description)<span class="mt-0.5 block text-xs text-ink-muted">{{ $description }}</span>@endif
    </legend>
    <div @class(['clear-both grid gap-4', 'sm:grid-cols-2' => (int) $columns === 2, 'sm:grid-cols-3' => (int) $columns === 3, 'sm:grid-cols-4' => (int) $columns === 4])>
        {{ $slot }}
    </div>
</fieldset>
