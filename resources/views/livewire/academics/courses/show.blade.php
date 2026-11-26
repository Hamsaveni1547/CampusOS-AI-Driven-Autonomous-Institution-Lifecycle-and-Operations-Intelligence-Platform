<div>
    <x-ui.page-header :title="$course['title']" :description="$course['code'].' · '.($course['department']['name'] ?? '')" :back="route('courses.index')" :back-label="__('Courses')">
        <x-slot:meta>
            <x-ui.badge>{{ $course['type_label'] }}</x-ui.badge>
            <x-ui.status-badge :status="$course['status']" size="sm" />
        </x-slot:meta>
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="grid-3x3" :href="route('courses.co-po', $courseId)" wire:navigate>{{ __('CO–PO mapping') }}</x-ui.button>
            @if ($canManage)<x-ui.button icon="pencil" wire:click="editSyllabus">{{ __('Edit syllabus') }}</x-ui.button>@endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <x-ui.stat :label="__('Credits')" :value="$course['credits']" />
        <x-ui.stat :label="__('Lecture')" :value="__(':n hrs/week', ['n' => $course['lecture_hours']])" />
        <x-ui.stat :label="__('Tutorial')" :value="__(':n hrs/week', ['n' => $course['tutorial_hours']])" />
        <x-ui.stat :label="__('Practical')" :value="__(':n hrs/week', ['n' => $course['practical_hours']])" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            @forelse ($course['units'] as $unit)
                <x-ui.card wire:key="u-{{ $unit['id'] }}" :title="__('Unit :n: :title', ['n' => $unit['number'], 'title' => $unit['title']])" :description="$unit['hours'] ? __(':n hours', ['n' => $unit['hours']]) : null">
                    <ul class="list-disc space-y-1 pl-5 text-sm text-ink">
                        @foreach ($unit['topics'] as $topic)<li wire:key="t-{{ $topic['id'] }}">{{ $topic['title'] }}</li>@endforeach
                    </ul>
                </x-ui.card>
            @empty
                <x-ui.empty-state icon="book-open" :title="__('No syllabus yet')" :description="$canManage ? __('Use “Edit syllabus” to add units and topics.') : null" />
            @endforelse
        </div>
        <div class="space-y-6">
            @php($ev = $course['evaluation'])
            <x-ui.card :title="__('Scheme of evaluation')" :description="$ev['is_default'] ? __('Default scheme') : null">
                @if ($canManage && $evaluation === null)
                    <x-slot:actions><x-ui.button size="sm" variant="ghost" icon="pencil" wire:click="editEvaluation">{{ __('Edit') }}</x-ui.button></x-slot:actions>
                @endif
                @if ($evaluation === null)
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-xs text-ink-muted">{{ __('CIE (internal)') }}</dt><dd class="text-lg font-semibold text-ink">{{ $ev['cie'] + 0 }}</dd></div>
                        <div><dt class="text-xs text-ink-muted">{{ __('SEE (exam)') }}</dt><dd class="text-lg font-semibold text-ink">{{ $ev['see'] + 0 }}</dd></div>
                        @if ($ev['see'] > 0)
                            <div class="col-span-2 text-xs text-ink-muted">{{ __('Exam paper of :p marks, :h hours, scaled to :s.', ['p' => $ev['see_paper_marks'] + 0, 'h' => $ev['see_hours'] + 0, 's' => $ev['see'] + 0]) }}</div>
                        @endif
                    </dl>
                    @if ($ev['components'] !== [])
                        <table class="mt-3 w-full text-sm">
                            <thead class="text-left text-xs text-ink-muted"><tr><th class="py-1">{{ __('Part') }}</th><th class="py-1 text-right">CIE</th><th class="py-1 text-right">SEE</th></tr></thead>
                            <tbody>
                                @foreach ($ev['components'] as $c)
                                    <tr wire:key="evc-{{ $loop->index }}" class="border-t border-line"><td class="py-1">{{ \App\Support\Format::label($c['kind']) }}</td><td class="py-1 text-right">{{ $c['cie'] + 0 }}</td><td class="py-1 text-right">{{ $c['see'] + 0 }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @else
                    <form wire:submit="saveEvaluation" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input type="number" step="0.5" min="0" :label="__('CIE (internal)')" wire:model="evaluation.cie" required />
                            <x-ui.input type="number" step="0.5" min="0" :label="__('SEE (exam)')" wire:model="evaluation.see" required />
                            <x-ui.input type="number" step="0.5" min="0" :label="__('Exam paper marks')" wire:model="evaluation.see_paper_marks" :hint="__('Scaled to SEE')" />
                            <x-ui.input type="number" step="0.5" min="0" max="6" :label="__('Exam hours')" wire:model="evaluation.see_hours" />
                        </div>
                        <div>
                            <p class="mb-1 text-xs font-medium text-ink-muted">{{ __('Parts (optional; must add up to CIE and SEE)') }}</p>
                            @foreach ($evaluation['components'] as $i => $c)
                                <div wire:key="evf-{{ $i }}" class="mb-2 flex items-end gap-2">
                                    <x-ui.select class="flex-1" :aria-label="__('Part :n', ['n' => $i + 1])" wire:model="evaluation.components.{{ $i }}.kind" :options="$partKinds" />
                                    <x-ui.input class="w-20" type="number" step="0.5" min="0" :aria-label="__('CIE')" wire:model="evaluation.components.{{ $i }}.cie" />
                                    <x-ui.input class="w-20" type="number" step="0.5" min="0" :aria-label="__('SEE')" wire:model="evaluation.components.{{ $i }}.see" />
                                    <x-ui.button variant="ghost" square icon="x" :label="__('Remove part')" wire:click="removeComponent({{ $i }})" />
                                </div>
                            @endforeach
                            <x-ui.button variant="link" size="sm" icon="plus" wire:click="addComponent">{{ __('Add a part') }}</x-ui.button>
                        </div>
                        @if ($this->errorFrom('saveEvaluation'))<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
                        <div class="flex flex-wrap justify-between gap-2 pt-1">
                            <x-ui.button variant="ghost" size="sm" wire:click="saveEvaluation(true)" wire:confirm="{{ __('Use the default scheme (CIE 50 / SEE 50, 3-hour 100-mark paper)?') }}">{{ __('Use default') }}</x-ui.button>
                            <span class="flex gap-2">
                                <x-ui.button variant="secondary" size="sm" wire:click="$set('evaluation', null)">{{ __('Cancel') }}</x-ui.button>
                                <x-ui.button type="submit" size="sm" icon="check" loading="saveEvaluation">{{ __('Save') }}</x-ui.button>
                            </span>
                        </div>
                    </form>
                @endif
            </x-ui.card>
            @if ($course['description'])
                <x-ui.card :title="__('About')"><p class="whitespace-pre-line text-sm text-ink-muted">{{ $course['description'] }}</p></x-ui.card>
            @endif
            <x-ui.card :title="__('Textbooks & references')">
                @forelse ($course['textbooks'] as $book)
                    <p class="border-b border-line py-2 text-sm text-ink last:border-0">{{ $book }}</p>
                @empty
                    <p class="text-sm text-ink-muted">{{ __('None listed.') }}</p>
                @endforelse
            </x-ui.card>
        </div>
    </div>

    @if ($canManage)
        <x-ui.drawer name="syllabus-form" size="lg" :title="__('Edit syllabus')" :description="__('Write one topic per line. Saving replaces the whole syllabus.')">
            <form wire:submit="saveSyllabus" id="syllabus-form" class="space-y-5">
                @foreach ($units as $index => $unit)
                    <div wire:key="ue-{{ $index }}" class="space-y-3 rounded-lg border border-line p-4">
                        <div class="flex items-end gap-3">
                            <x-ui.input :label="__('Unit :n', ['n' => $index + 1])" wire:model="units.{{ $index }}.title" required class="flex-1" />
                            <x-ui.input :label="__('Hours')" type="number" min="0" wire:model="units.{{ $index }}.hours" class="w-24" />
                            <x-ui.button variant="ghost" icon="trash-2" wire:click="removeUnit({{ $index }})" :aria-label="__('Remove unit')" />
                        </div>
                        <x-ui.textarea :label="__('Topics')" wire:model="units.{{ $index }}.topics" rows="4" :hint="__('One per line')" />
                    </div>
                @endforeach
                <x-ui.button size="sm" variant="secondary" icon="plus" wire:click="addUnit">{{ __('Add unit') }}</x-ui.button>
                <x-ui.textarea :label="__('Description')" wire:model="description" rows="3" optional />
                <x-ui.textarea :label="__('Textbooks & references')" wire:model="textbooks" rows="3" optional :hint="__('One per line')" />
                @if ($this->errorFrom('saveSyllabus'))<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'syllabus-form')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="syllabus-form" loading="saveSyllabus">{{ __('Save syllabus') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.drawer>
    @endif
</div>
