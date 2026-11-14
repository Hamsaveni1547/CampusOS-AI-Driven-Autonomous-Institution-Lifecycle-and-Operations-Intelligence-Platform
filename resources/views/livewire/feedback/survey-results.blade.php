<div>
    <x-ui.page-header :title="$data['title']" :description="\App\Support\Format::date($data['opens_on']).' – '.\App\Support\Format::date($data['closes_on'])" :back="route('surveys.index')" :back-label="__('Surveys')">
        <x-slot:meta><x-ui.status-badge :status="$data['status']" /></x-slot:meta>
    </x-ui.page-header>

    @if (app(\App\Support\AiFeatures::class)->on('feedback'))
        <x-ai.result class="mb-6" :title="__('AI insights from comments')" :note="$insights ? __('Written by AI from anonymous comments. No names are shared.') : false">
            <x-slot:tools><x-ai.button size="md" wire:click="analyse" loading="analyse">{{ $insights ? __('Analyse again') : __('Analyse comments') }}</x-ai.button></x-slot:tools>
            @if ($formError)<x-ui.alert tone="warning">{{ $formError }}</x-ui.alert>@endif
            @if ($insights)<x-ai.feedback-insights :insights="$insights" />@else<p class="text-ink-muted">{{ __('Find themes and the mood in written comments.') }}</p>@endif
        </x-ai.result>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Overall')"><x-feedback.results :results="$data['overall']" /></x-ui.card>
        <div class="space-y-4 lg:col-span-2">
            @foreach ($data['classes'] as $class)
                <x-ui.card wire:key="rc-{{ $class['id'] }}" :title="$class['course']['code'].' · '.$class['course']['title']" :description="$class['section'].' · '.implode(', ', $class['teachers'])">
                    <x-feedback.results :results="$class['results']" />
                </x-ui.card>
            @endforeach
        </div>
    </div>
</div>
