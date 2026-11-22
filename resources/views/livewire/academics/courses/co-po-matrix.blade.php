<div>
    <x-ui.page-header :title="__('CO–PO mapping')" :description="$d['course']['code'].' · '.$d['course']['title'].' · '.__('3 high, 2 medium, 1 low, – not related.')" :back="route('courses.show', $courseId)" :back-label="$d['course']['code']">
        @if ($canManage && $d['cos'] !== [] && $d['pos'] !== [])
            <x-slot:actions><x-ui.button icon="check" wire:click="save" loading="save">{{ __('Save mapping') }}</x-ui.button></x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($d['programmes'] === [])
        <x-ui.empty-state icon="graduation-cap" :title="__('No programme in this department')" :description="__('Add a programme first; programme outcomes belong to a programme.')" />
    @else
        @if (count($d['programmes']) > 1)
            <div class="mb-4 w-80"><x-ui.select :label="__('Programme')" wire:model.live="programme" :options="$programmeOptions" /></div>
        @endif

        @if ($d['pos'] === [])
            <x-ui.empty-state icon="target" :title="__('No programme outcomes yet')" :description="__('Start from the NBA graduate attributes PO1–PO12 and two programme-specific outcomes.')">
                @if ($canManage)<x-ui.button icon="plus" wire:click="loadDefaults" loading="loadDefaults">{{ __('Load NBA PO1–PO12 and PSOs') }}</x-ui.button>@endif
            </x-ui.empty-state>
        @elseif ($d['cos'] === [])
            <x-ui.empty-state icon="target" :title="__('No course outcomes yet')" :description="__('Add CO1, CO2… for this course (Internal marks → Outcomes), then map them here.')" />
        @else
            <x-ui.card :padding="false" class="mb-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-surface-muted text-xs text-ink-muted">
                            <tr>
                                <th class="sticky left-0 bg-surface-muted px-3 py-2 text-left">{{ __('CO') }}</th>
                                @foreach ($d['pos'] as $po)
                                    <th wire:key="ph-{{ $po['id'] }}" class="px-1 py-2 text-center font-semibold" title="{{ $po['title'] }}">{{ $po['code'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($d['cos'] as $co)
                                <tr wire:key="cr-{{ $co['id'] }}" class="border-t border-line">
                                    <th class="sticky left-0 bg-surface px-3 py-1.5 text-left font-medium text-ink" title="{{ $co['description'] }}">{{ $co['code'] }}</th>
                                    @foreach ($d['pos'] as $po)
                                        <td wire:key="c-{{ $co['id'] }}-{{ $po['id'] }}" class="px-1 py-1 text-center">
                                            <select wire:model.live="levels.{{ $co['id'] }}.{{ $po['id'] }}" @disabled(! $canManage) aria-label="{{ $co['code'] }} → {{ $po['code'] }}"
                                                @class(['h-8 w-12 rounded border border-line text-center text-xs', 'bg-primary/20 font-semibold' => ($levels[$co['id']][$po['id']] ?? 0) === 3, 'bg-primary/10' => ($levels[$co['id']][$po['id']] ?? 0) === 2, 'bg-primary/5' => ($levels[$co['id']][$po['id']] ?? 0) === 1, 'bg-surface' => ($levels[$co['id']][$po['id']] ?? 0) === 0])>
                                                <option value="0">–</option><option value="1">1</option><option value="2">2</option><option value="3">3</option>
                                            </select>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="border-t-2 border-line bg-surface-muted font-semibold">
                                <th class="sticky left-0 bg-surface-muted px-3 py-2 text-left text-ink">{{ __('Average') }}</th>
                                @foreach ($d['pos'] as $po)
                                    <td wire:key="av-{{ $po['id'] }}" class="px-1 py-2 text-center text-xs tabular-nums">{{ $averages[$po['id']] ?? '–' }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif

        @if ($d['pos'] !== [])
            <div class="grid gap-6 lg:grid-cols-2">
                <x-ui.card :title="__('Programme outcomes')" :description="$d['programme']['name'] ?? ''">
                    <dl class="space-y-1.5 text-sm">
                        @foreach (collect($d['pos'])->where('is_specific', false) as $po)
                            <div wire:key="pl-{{ $po['id'] }}" class="flex gap-2"><dt class="w-12 shrink-0 font-semibold text-ink">{{ $po['code'] }}</dt><dd class="text-ink-muted">{{ $po['title'] }}</dd></div>
                        @endforeach
                    </dl>
                </x-ui.card>
                <x-ui.card :title="__('Programme-specific outcomes')" :description="__('Name what graduates of this programme can do.')">
                    <form wire:submit="savePsos" class="space-y-3">
                        @foreach ($psos as $i => $pso)
                            <div wire:key="pso-{{ $i }}" class="flex items-end gap-2">
                                <span class="w-12 pb-2 text-sm font-semibold text-ink">{{ $pso['code'] }}</span>
                                <x-ui.input class="flex-1" wire:model="psos.{{ $i }}.title" :aria-label="$pso['code']" :disabled="! $canManage" />
                            </div>
                        @endforeach
                        @if ($canManage)
                            <div class="flex justify-between">
                                <button type="button" wire:click="addPso" class="text-xs font-medium text-primary hover:underline">+ {{ __('Add PSO') }}</button>
                                <x-ui.button type="submit" size="sm" variant="secondary" loading="savePsos">{{ __('Save PSOs') }}</x-ui.button>
                            </div>
                        @endif
                    </form>
                </x-ui.card>
            </div>
        @endif
        @if ($formError)<x-ui.alert class="mt-4" tone="danger">{{ $formError }}</x-ui.alert>@endif
    @endif
</div>
