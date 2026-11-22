@php
    $kinds = ['ia_test' => __('Internal assessment test'), 'assignment_test' => __('Assignment test'), 'semester_end' => __('Semester end examination'), 'supplementary' => __('Supplementary examination')];
    $ruleTypes = ['all' => __('Answer all'), 'any' => __('Answer any N'), 'either_or' => __('Either / or pairs'), 'either_set' => __('Answer one complete set')];
    $tree = $check['structure'] ?? ['sections' => []];
    $marksOk = abs(($check['answerable_marks'] ?? 0) - (float) $p['max_marks']) < 0.001 && (float) $p['max_marks'] > 0;
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
@endphp
<div>
    <x-ui.page-header :title="$patternId ? __('Edit paper pattern') : __('New paper pattern')" :description="$courseInfo['code'].' · '.$courseInfo['title']" :back="route('question-papers.index', ['course' => $course])" :back-label="__('Question papers')">
        <x-slot:actions><x-ui.button icon="check" wire:click="save" loading="save">{{ __('Save pattern') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if ($templates !== [])
        <div class="mb-6">
            <p class="mb-2 text-sm font-medium text-ink">{{ __('Start from a template') }}</p>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($templates as $t)
                    <button type="button" wire:key="tpl-{{ $t['key'] }}" wire:click="useTemplate('{{ $t['key'] }}')" @class(['rounded-lg border p-3 text-left text-sm transition', 'border-primary bg-primary-soft' => $template === $t['key'], 'border-line hover:border-primary/50' => $template !== $t['key']])>
                        <span class="block font-medium text-ink">{{ $t['name'] }}</span>
                        <span class="mt-1 block text-xs text-ink-muted">{{ $t['description'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div class="space-y-6">
            <x-ui.card :title="__('Paper')">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-ui.input :label="__('Pattern name')" wire:model="name" required class="sm:col-span-2" :placeholder="__('e.g. IA-2 · 50 marks')" />
                    <x-ui.select :label="__('Exam')" wire:model.live="p.exam_kind" :options="$kinds" />
                    <x-ui.input type="number" min="15" :label="__('Duration (minutes)')" wire:model="duration" required />
                    <div>
                        <x-ui.input type="number" step="0.5" min="1" :label="__('Maximum marks')" wire:model.live.debounce.400ms="p.max_marks" required />
                        @unless ($marksOk)<button type="button" wire:click="matchMarks" class="mt-1 text-xs text-primary hover:underline">{{ __('Use :m (what students answer)', ['m' => $fmt($check['answerable_marks'] ?? 0)]) }}</button>@endunless
                    </div>
                    <x-ui.select :label="__('Sections to answer')" wire:model.live="p.section_rule_type" :options="['all' => __('All sections'), 'any' => __('Any N sections completely')]" />
                    @if ($p['section_rule_type'] === 'any')
                        <x-ui.input type="number" min="1" :label="__('How many sections')" wire:model.live.debounce.400ms="p.section_rule_count" />
                    @endif
                    <x-ui.input type="number" min="0" :label="__('Avoid questions of last N papers')" wire:model="avoid" />
                    <div class="sm:col-span-2 lg:col-span-4">
                        <p class="mb-1.5 text-sm font-medium text-ink">{{ __('Columns printed next to each question') }}</p>
                        <div class="flex flex-wrap gap-4 text-sm">
                            @foreach (['marks' => __('M · Marks'), 'bloom' => __("L · Bloom's level"), 'co' => __('C · Course outcome')] as $col => $label)
                                <label wire:key="col-{{ $col }}" class="flex items-center gap-2"><input type="checkbox" value="{{ $col }}" wire:model.live="p.columns" class="accent-primary">{{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                    <x-ui.textarea :label="__('Extra instructions (one per line)')" wire:model.live.debounce.600ms="p.notes" rows="2" optional class="sm:col-span-2 lg:col-span-4" :placeholder="__('e.g. Draw neat diagrams wherever necessary.')" />
                </div>
            </x-ui.card>

            @foreach ($p['sections'] as $s => $section)
                @php($sectionTree = $tree['sections'][$s] ?? ['slots' => []])
                <x-ui.card wire:key="sec-{{ $s }}" :padding="false">
                    <div class="flex flex-wrap items-end gap-3 border-b border-line px-5 py-4">
                        <div class="min-w-48 flex-1"><x-ui.input :label="__('Section title')" wire:model.live.debounce.500ms="p.sections.{{ $s }}.title" /></div>
                        <div class="w-48"><x-ui.select :label="__('Rule')" wire:model.live="p.sections.{{ $s }}.rule_type" :options="$ruleTypes" /></div>
                        @if ($section['rule_type'] === 'any')
                            <div class="w-24"><x-ui.input type="number" min="1" :label="__('Any')" wire:model.live.debounce.400ms="p.sections.{{ $s }}.rule_count" /></div>
                        @endif
                        <x-ui.button variant="ghost" icon="trash-2" wire:click="removeSection({{ $s }})" wire:confirm="{{ __('Remove this section?') }}"><span class="sr-only">{{ __('Remove section') }}</span></x-ui.button>
                    </div>

                    <div class="divide-y divide-line">
                        @foreach ($section['slots'] as $q => $slot)
                            @php($number = $sectionTree['slots'][$q]['number'] ?? '?')
                            <div wire:key="sl-{{ $s }}-{{ $q }}" class="px-5 py-3">
                                <div class="grid items-end gap-2 sm:grid-cols-[3rem_5rem_repeat(5,minmax(0,1fr))_auto]">
                                    <span class="pb-2 text-sm font-semibold text-ink">Q{{ $number }}</span>
                                    @if ($slot['parts'] === [])
                                        <x-ui.input type="number" step="0.5" min="0.5" :label="__('Marks')" wire:model.live.debounce.400ms="p.sections.{{ $s }}.slots.{{ $q }}.marks" />
                                    @else
                                        <div><p class="mb-1.5 text-sm font-medium text-ink">{{ __('Marks') }}</p><p class="pb-2 text-sm text-ink-muted">{{ $fmt($sectionTree['slots'][$q]['marks'] ?? 0) }}</p></div>
                                    @endif
                                    <x-ui.select :label="__('Type')" wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.type" :options="$types" :placeholder="__('Any')" />
                                    <x-ui.select :label="__('Unit')" wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.unit" :options="$units" :placeholder="__('Any')" />
                                    <x-ui.select :label="__('CO')" wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.co" :options="$outcomes" :placeholder="__('Any')" />
                                    <x-ui.select :label="__('Bloom')" wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.bloom" :options="$blooms" :placeholder="__('Any')" />
                                    <x-ui.select :label="__('Difficulty')" wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.difficulty" :options="$difficulties" :placeholder="__('Any')" />
                                    <span class="flex gap-0.5 pb-0.5">
                                        <x-ui.button size="sm" variant="ghost" square icon="arrow-up" :label="__('Move up')" wire:click="moveSlot({{ $s }}, {{ $q }}, -1)" />
                                        <x-ui.button size="sm" variant="ghost" square icon="arrow-down" :label="__('Move down')" wire:click="moveSlot({{ $s }}, {{ $q }}, 1)" />
                                        <x-ui.button size="sm" variant="ghost" square icon="trash-2" :label="__('Remove question')" wire:click="removeSlot({{ $s }}, {{ $q }})" />
                                    </span>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-4 pl-[3.5rem] text-xs text-ink-muted">
                                    @if ($section['rule_type'] === 'either_set')
                                        <label class="flex items-center gap-1.5">{{ __('Set') }}
                                            <select wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.set" class="h-7 rounded border border-line bg-surface px-1.5 text-xs text-ink" aria-label="{{ __('Set of Q:n', ['n' => $number]) }}">
                                                <option value="">{{ __('Choose') }}</option><option value="1">{{ __('Set 1') }}</option><option value="2">{{ __('Set 2') }}</option>
                                            </select>
                                        </label>
                                    @endif
                                    @if ($section['rule_type'] === 'either_or')
                                        <label class="flex items-center gap-1.5">{{ __('OR pair') }} <input type="text" wire:model.live.debounce.400ms="p.sections.{{ $s }}.slots.{{ $q }}.group" class="h-7 w-14 rounded border border-line bg-surface px-2 text-xs text-ink" aria-label="{{ __('OR pair of Q:n', ['n' => $number]) }}"></label>
                                    @endif
                                    <label class="flex items-center gap-1.5"><input type="checkbox" wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.optional" class="accent-primary">{{ __('Optional (may be skipped)') }}</label>
                                    <button type="button" wire:click="addPart({{ $s }}, {{ $q }})" class="text-primary hover:underline">+ {{ __('Add part (a, b, c)') }}</button>
                                </div>

                                @foreach ($slot['parts'] as $i => $part)
                                    <div wire:key="pt-{{ $s }}-{{ $q }}-{{ $i }}" class="mt-2 grid items-end gap-2 border-l-2 border-line pl-3 sm:ml-[3rem] sm:grid-cols-[2rem_5rem_repeat(5,minmax(0,1fr))_auto]">
                                        <span class="pb-2 text-sm text-ink-muted">{{ chr(97 + $i) }})</span>
                                        <x-ui.input type="number" step="0.5" min="0.5" :aria-label="__('Marks')" wire:model.live.debounce.400ms="p.sections.{{ $s }}.slots.{{ $q }}.parts.{{ $i }}.marks" />
                                        <x-ui.select wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.parts.{{ $i }}.type" :options="$types" :placeholder="__('Type: same')" :aria-label="__('Type')" />
                                        <x-ui.select wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.parts.{{ $i }}.unit" :options="$units" :placeholder="__('Unit: same')" :aria-label="__('Unit')" />
                                        <x-ui.select wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.parts.{{ $i }}.co" :options="$outcomes" :placeholder="__('CO: same')" :aria-label="__('CO')" />
                                        <x-ui.select wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.parts.{{ $i }}.bloom" :options="$blooms" :placeholder="__('Bloom: same')" :aria-label="__('Bloom level')" />
                                        <x-ui.select wire:model.live="p.sections.{{ $s }}.slots.{{ $q }}.parts.{{ $i }}.difficulty" :options="$difficulties" :placeholder="__('Difficulty: same')" :aria-label="__('Difficulty')" />
                                        <x-ui.button size="sm" variant="ghost" square icon="x" :label="__('Remove part')" wire:click="removePart({{ $s }}, {{ $q }}, {{ $i }})" />
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-line px-5 py-3">
                        <x-ui.button size="sm" variant="secondary" icon="plus" wire:click="addSlot({{ $s }})">{{ __('Add question') }}</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" icon="split" wire:click="addPair({{ $s }})">{{ __('Add OR pair') }}</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" icon="layers" wire:click="addSets({{ $s }}, 2)" wire:confirm="{{ __('Replace this section with two sets of 2 questions?') }}">{{ __('Two sets of 2') }}</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" icon="layers" wire:click="addSets({{ $s }}, 3)" wire:confirm="{{ __('Replace this section with two sets of 3 questions?') }}">{{ __('Two sets of 3') }}</x-ui.button>
                        <span class="ml-auto self-center text-xs text-ink-muted">{{ __('Students answer :m marks here', ['m' => $fmt($check['section_marks'][$s] ?? 0)]) }}</span>
                    </div>
                </x-ui.card>
            @endforeach

            <x-ui.button variant="secondary" icon="plus" wire:click="addSection">{{ __('Add section') }}</x-ui.button>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-4 xl:self-start">
            <x-ui.card :padding="false">
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-ink-subtle">{{ __('Students answer') }}</p>
                        <p @class(['text-2xl font-semibold', 'text-success' => $marksOk, 'text-danger' => ! $marksOk])>{{ $fmt($check['answerable_marks'] ?? 0) }} / {{ $fmt($p['max_marks']) }}</p>
                    </div>
                    <div class="text-right text-xs text-ink-muted">
                        <p>{{ trans_choice(':n question|:n questions', $check['questions'] ?? 0, ['n' => $check['questions'] ?? 0]) }}</p>
                        <p>{{ __(':n places to fill', ['n' => $check['places'] ?? 0]) }}</p>
                        <p>{{ __(':m marks printed', ['m' => $fmt($check['printed_marks'] ?? 0)]) }}</p>
                    </div>
                </div>
                @if (($check['issues'] ?? []) !== [])
                    <ul class="space-y-1 border-t border-line bg-danger-soft/40 px-5 py-3 text-xs text-danger">
                        @foreach ($check['issues'] as $issue)<li wire:key="is-{{ $loop->index }}">• {{ $issue['message'] }}</li>@endforeach
                    </ul>
                @else
                    <p class="border-t border-line px-5 py-3 text-xs text-success">{{ __('The pattern is complete and adds up.') }}</p>
                @endif
            </x-ui.card>

            <x-paper.a4-outline :tree="$tree" :instructions="$check['instructions'] ?? []" :exam="$kinds[$p['exam_kind']] ?? ''" :course="$courseInfo" :duration="$duration" :max-marks="$p['max_marks']" :columns="$p['columns']" />
        </aside>
    </div>
</div>
