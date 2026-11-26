<div>
    <x-ui.page-header :title="__('My syllabus')" :description="$current ? $current['programme']['name'].' · '.$current['regulation'] : null">
        @if ($current)
            <x-slot:actions>
                @if (count($semesters) > 1)
                    <x-ui.select wire:model.live="semester" :options="$semesters" :aria-label="__('Semester')" />
                @endif
                <x-ui.button variant="secondary" icon="file-text" :href="route('files.download', $current['file']['id'])" target="_blank" rel="noopener">{{ __('Open PDF') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if (! $current)
        <x-ui.empty-state icon="file-text" :title="__('No syllabus published yet')" :description="__('Your department has not uploaded the syllabus for your programme.')" />
    @else
        <div class="space-y-4">
            @foreach ($current['courses'] as $c)
                @continue(! ($c['include'] ?? true))
                <x-ui.card wire:key="ms-{{ $current['id'] }}-{{ $loop->index }}" :title="($c['code'] ?? '').' · '.$c['title']" :description="__(':cr credits · CIE :cie / SEE :see', ['cr' => $c['credits'] ?? '—', 'cie' => $c['cie'] ?? '—', 'see' => $c['see'] ?? '—'])">
                    <div class="grid gap-6 text-sm lg:grid-cols-2">
                        <div class="space-y-2">
                            @foreach ($c['units'] ?? [] as $u)
                                <details wire:key="mu-{{ $loop->parent->index }}-{{ $u['number'] }}">
                                    <summary class="cursor-pointer text-ink">{{ __('Module :n', ['n' => $u['number']]) }}: {{ $u['title'] }}</summary>
                                    <ul class="ml-5 mt-1 list-disc space-y-0.5 text-xs text-ink-muted">@foreach ($u['topics'] as $t)<li wire:key="mt-{{ $loop->parent->parent->index }}-{{ $u['number'] }}-{{ $loop->index }}">{{ $t }}</li>@endforeach</ul>
                                </details>
                            @endforeach
                            @if (($c['experiments'] ?? []) !== [])
                                <details>
                                    <summary class="cursor-pointer text-ink">{{ __('Experiments') }}</summary>
                                    <ol class="ml-5 mt-1 list-decimal space-y-0.5 text-xs text-ink-muted">@foreach ($c['experiments'] as $e)<li wire:key="me-{{ $loop->parent->index }}-{{ $loop->index }}">{{ $e }}</li>@endforeach</ol>
                                </details>
                            @endif
                        </div>
                        <div class="space-y-1">
                            <p class="text-xs font-semibold uppercase text-ink-subtle">{{ __('Course outcomes') }}</p>
                            @forelse ($c['outcomes'] ?? [] as $o)
                                <p wire:key="mo-{{ $loop->parent->index }}-{{ $o['code'] }}" class="text-xs"><span class="font-semibold text-ink">{{ $o['code'] }}</span> {{ $o['description'] }}</p>
                            @empty
                                <p class="text-xs text-ink-muted">{{ __('None listed') }}</p>
                            @endforelse
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
