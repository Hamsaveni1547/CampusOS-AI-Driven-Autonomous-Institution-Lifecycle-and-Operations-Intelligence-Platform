<div @if ($d['status'] === 'parsing') wire:poll.3s="refresh" @endif>
    <x-ui.page-header :title="__('Semester :n syllabus', ['n' => $d['semester']])" :description="$d['programme']['name'].' · '.$d['regulation']" :back="route('syllabus.index')" :back-label="__('Syllabus')">
        <x-slot:meta><x-ui.status-badge :status="$d['status']" /></x-slot:meta>
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="file-text" :href="route('files.download', $d['file']['id'])" target="_blank" rel="noopener">{{ __('Open PDF') }}</x-ui.button>
            @if ($canManage && $d['status'] === 'review')
                <x-ui.button variant="secondary" wire:click="saveCorrections" loading="saveCorrections">{{ __('Keep corrections') }}</x-ui.button>
                <x-ui.button icon="check" wire:click="save" loading="save" wire:confirm="{{ __('Save the ticked subjects into the courses and the scheme’s curriculum?') }}">{{ __('Save to courses') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($d['status'] === 'parsing')
        <x-ui.card><p class="flex items-center gap-2 text-sm text-ink-muted"><x-ui.spinner class="size-4" />{{ __('Reading the subjects from the PDF…') }}</p></x-ui.card>
    @elseif ($d['status'] === 'failed')
        <x-ui.alert tone="danger">{{ $d['error'] }}</x-ui.alert>
    @else
        @if ($d['status'] === 'saved')
            <x-ui.alert class="mb-6" tone="success">
                {{ __('Saved into the courses.') }}
                @if ($d['curriculum'])
                    {{ $d['curriculum']['status'] === 'draft' ? __('The scheme’s curriculum (version :v) is a draft: submit it for approval on the Curricula page.', ['v' => $d['curriculum']['version']]) : __('Curriculum version :v.', ['v' => $d['curriculum']['version']]) }}
                @endif
                @if ($summary && $summary['kept_syllabus'] !== [])
                    {{ __('Modules of :c were kept because topics are already marked as taught.', ['c' => implode(', ', $summary['kept_syllabus'])]) }}
                @endif
            </x-ui.alert>
        @else
            <x-ui.alert class="mb-6" tone="info">{{ __('Check each subject. Untick any you do not want to save. Modules, outcomes and the CO–PO table can be edited on the course page after saving.') }}</x-ui.alert>
        @endif

        <div class="space-y-4">
            @foreach ($courses as $i => $c)
                @php($editable = $canManage && $d['status'] === 'review')
                <x-ui.card wire:key="sc-{{ $i }}" :padding="false">
                    <div class="flex flex-wrap items-start gap-4 border-b border-line px-5 py-4">
                        @if ($editable)
                            <x-ui.checkbox wire:model="courses.{{ $i }}.include" :label="__('Save')" />
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink">{{ $c['code'] ?? '—' }} · {{ $c['title'] }}</p>
                            <p class="text-xs text-ink-muted">
                                {{ $c['source_type'] ?? '' }}@if ($c['is_elective'] ?? false) · {{ __('elective') }}@endif
                                @if ($existing[$i] ?? null) · <a class="text-primary hover:underline" href="{{ route('courses.show', $existing[$i]['id']) }}" wire:navigate>{{ __('updates the existing course') }}</a>@else · {{ __('new course') }}@endif
                            </p>
                        </div>
                        <span class="flex flex-wrap gap-1">
                            @forelse ($c['issues'] ?? [] as $issue)
                                <x-ui.badge wire:key="is-{{ $i }}-{{ $loop->index }}" size="sm" tone="warning">{{ $issue }}</x-ui.badge>
                            @empty
                                <x-ui.badge size="sm" tone="success">{{ __('Read completely') }}</x-ui.badge>
                            @endforelse
                        </span>
                    </div>

                    <div class="grid gap-6 px-5 py-4 lg:grid-cols-3">
                        <div class="grid grid-cols-2 gap-3 lg:col-span-1">
                            <x-ui.input :label="__('Code')" wire:model="courses.{{ $i }}.code" :disabled="! $editable" />
                            <x-ui.select :label="__('Type')" wire:model="courses.{{ $i }}.type" :options="$types" :disabled="! $editable" />
                            <x-ui.input class="col-span-2" :label="__('Title')" wire:model="courses.{{ $i }}.title" :disabled="! $editable" />
                            <x-ui.input type="number" step="0.5" min="0" :label="__('Credits')" wire:model="courses.{{ $i }}.credits" :disabled="! $editable" />
                            <x-ui.input type="number" step="0.5" min="0" :label="__('Exam hours')" wire:model="courses.{{ $i }}.exam_hours" :disabled="! $editable" />
                            <x-ui.input type="number" min="0" :label="__('CIE')" wire:model="courses.{{ $i }}.cie" :disabled="! $editable" />
                            <x-ui.input type="number" min="0" :label="__('SEE')" wire:model="courses.{{ $i }}.see" :disabled="! $editable" />
                            <p class="col-span-2 text-xs text-ink-muted">{{ __('L:P:SDA :l', ['l' => $c['ltp'] ? $c['ltp']['l'].':'.$c['ltp']['p'].':'.$c['ltp']['sda'] : '—']) }}</p>
                        </div>

                        <div class="space-y-2 text-sm">
                            <p class="text-xs font-semibold uppercase text-ink-subtle">{{ __('Modules') }}</p>
                            @forelse ($c['units'] ?? [] as $u)
                                <details wire:key="un-{{ $i }}-{{ $u['number'] }}">
                                    <summary class="cursor-pointer text-ink">{{ __('Module :n', ['n' => $u['number']]) }}: {{ $u['title'] }} <span class="text-xs text-ink-muted">({{ count($u['topics']) }})</span></summary>
                                    <ul class="ml-5 mt-1 list-disc space-y-0.5 text-xs text-ink-muted">@foreach ($u['topics'] as $t)<li wire:key="tp-{{ $i }}-{{ $u['number'] }}-{{ $loop->index }}">{{ $t }}</li>@endforeach</ul>
                                </details>
                            @empty
                                <p class="text-xs text-ink-muted">{{ __('None') }}</p>
                            @endforelse
                            @if (($c['experiments'] ?? []) !== [])
                                <details>
                                    <summary class="cursor-pointer text-ink">{{ __('Experiments') }} <span class="text-xs text-ink-muted">({{ count($c['experiments']) }})</span></summary>
                                    <ol class="ml-5 mt-1 list-decimal space-y-0.5 text-xs text-ink-muted">@foreach ($c['experiments'] as $e)<li wire:key="xp-{{ $i }}-{{ $loop->index }}">{{ $e }}</li>@endforeach</ol>
                                </details>
                            @endif
                            <p class="pt-2 text-xs text-ink-muted">{{ trans_choice(':n textbook or reference|:n textbooks and references', count($c['textbooks'] ?? []) + count($c['references'] ?? []), ['n' => count($c['textbooks'] ?? []) + count($c['references'] ?? [])]) }}</p>
                        </div>

                        <div class="space-y-2 text-sm">
                            <p class="text-xs font-semibold uppercase text-ink-subtle">{{ __('Course outcomes and CO–PO') }}</p>
                            @forelse ($c['outcomes'] ?? [] as $o)
                                <p wire:key="co-{{ $i }}-{{ $o['code'] }}" class="text-xs"><span class="font-semibold text-ink">{{ $o['code'] }}</span> {{ $o['description'] }} @if ($o['bloom_level'])<x-ui.badge size="sm">{{ \App\Support\Format::label($o['bloom_level']) }}</x-ui.badge>@endif</p>
                            @empty
                                <p class="text-xs text-ink-muted">{{ __('None found') }}</p>
                            @endforelse
                            @if (($c['co_po'] ?? []) !== [])
                                <div class="overflow-x-auto">
                                    <table class="mt-2 w-full text-center text-xs">
                                        <thead class="text-ink-muted"><tr><th></th>@foreach ($c['po_codes'] as $po)<th wire:key="ph-{{ $i }}-{{ $po }}" class="px-1">{{ $po }}</th>@endforeach</tr></thead>
                                        <tbody>
                                            @foreach ($c['co_po'] as $co => $row)
                                                <tr wire:key="cr-{{ $i }}-{{ $co }}" class="border-t border-line"><th class="py-0.5 text-left">{{ $co }}</th>@foreach ($c['po_codes'] as $po)<td wire:key="cv-{{ $i }}-{{ $co }}-{{ $po }}">{{ $row[$po] ?? '–' }}</td>@endforeach</tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        @if ($formError)<x-ui.alert class="mt-4" tone="danger">{{ $formError }}</x-ui.alert>@endif
    @endif
</div>
