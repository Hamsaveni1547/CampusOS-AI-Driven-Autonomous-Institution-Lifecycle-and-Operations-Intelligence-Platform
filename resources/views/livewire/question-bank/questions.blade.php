<div>
    <x-ui.page-header :title="__('Question bank')" :description="__('Questions are stored encrypted. Tag them well so papers can be generated from blueprints.')">
        @if ($course !== '')
            @canapi('qbank.questions.contribute')
                <x-slot:actions>
                    @if ($aiOn)<x-ai.button size="md" wire:click="openGenerator">{{ __('Draft with AI') }}</x-ai.button>@endif
                    <x-ui.button icon="plus" wire:click="open">{{ __('Add question') }}</x-ui.button>
                </x-slot:actions>
            @endcanapi
        @endif
    </x-ui.page-header>

    <div class="mb-4 flex flex-wrap gap-3">
        <div class="w-72"><x-ui.select wire:model.live="course" :options="$courses" :placeholder="__('Choose a course…')" /></div>
        @if ($course !== '')
            <div class="w-40"><x-ui.select wire:model.live="filters.type" :options="$types" :placeholder="__('Any type')" /></div>
            <div class="w-28"><x-ui.input type="number" min="1" wire:model.live.debounce.400ms="filters.unit" :placeholder="__('Unit')" /></div>
            <div class="w-36"><x-ui.select wire:model.live="filters.difficulty" :options="$difficulties" :placeholder="__('Any difficulty')" /></div>
            <div class="w-36"><x-ui.select wire:model.live="filters.status" :options="['active' => __('Active'), 'retired' => __('Retired')]" /></div>
        @endif
    </div>

    @if ($course === '')
        <x-ui.empty-state icon="library" :title="__('Choose a course')" :description="__('Pick a course to see and add its questions.')" />
    @else
        <div class="mb-4 flex flex-wrap gap-2 text-sm">
            <x-ui.badge>{{ __(':n active questions', ['n' => $coverage['total']]) }}</x-ui.badge>
            @foreach ($coverage['by_unit'] as $unit => $count)<x-ui.badge wire:key="cu-{{ $unit }}" size="sm">{{ __('Unit :u: :n', ['u' => $unit, 'n' => $count]) }}</x-ui.badge>@endforeach
            @foreach ($coverage['by_type'] as $type => $count)<x-ui.badge wire:key="ct-{{ $type }}" size="sm" tone="info">{{ $type }}: {{ $count }}</x-ui.badge>@endforeach
        </div>

        @if ($drafts)
            <x-ui.card class="mb-6 border-violet-300 dark:border-violet-700" :title="__('AI drafts (:n)', ['n' => count($drafts)])" :description="__('Not in the bank yet. Read each one carefully: accept it, edit it first, or discard it.')">
                <x-slot:actions><x-ui.button size="sm" variant="ghost" wire:click="$set('drafts', [])">{{ __('Discard all') }}</x-ui.button></x-slot:actions>
                <ol class="space-y-3">
                    @foreach ($drafts as $i => $draft)
                        <li wire:key="draft-{{ $i }}-{{ md5($draft['text']) }}" class="rounded-lg border border-line p-3">
                            <p class="whitespace-pre-line text-sm text-ink">{{ $draft['text'] }}</p>
                            @if ($draft['options'])
                                <ol class="mt-2 grid gap-1 text-xs text-ink-muted sm:grid-cols-2">
                                    @foreach ($draft['options'] as $o => $option)<li wire:key="draft-{{ $i }}-o{{ $o }}">{{ chr(65 + $o) }}. {{ $option }}</li>@endforeach
                                </ol>
                            @endif
                            @if ($draft['answer'])<p class="mt-2 whitespace-pre-line text-xs text-success"><span class="font-medium">{{ __('Answer:') }}</span> {{ $draft['answer'] }}</p>@endif
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs text-ink-muted">{{ $types[$draft['type']] ?? $draft['type'] }} · {{ __(':m marks', ['m' => $draft['marks'] + 0]) }}@if ($draft['unit']) · {{ __('Unit :u', ['u' => $draft['unit']]) }}@endif · {{ $blooms[$draft['bloom_level']] ?? $draft['bloom_level'] }}@if ($draft['co_code']) · {{ $draft['co_code'] }}@endif</span>
                                <span class="flex gap-1">
                                    <x-ui.button size="sm" variant="ghost" wire:click="discardDraft({{ $i }})">{{ __('Discard') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="secondary" icon="pencil" wire:click="editDraft({{ $i }})">{{ __('Edit') }}</x-ui.button>
                                    <x-ui.button size="sm" icon="check" wire:click="acceptDraft({{ $i }})" loading="acceptDraft({{ $i }})">{{ __('Accept') }}</x-ui.button>
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>
        @endif

        <x-ui.table loading="filters,gotoPage" :empty="$rows->isEmpty()">
            <x-slot:head>
                <x-ui.th>{{ __('Question') }}</x-ui.th>
                <x-ui.th>{{ __('Type') }}</x-ui.th>
                <x-ui.th>{{ __('Tags') }}</x-ui.th>
                <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
            </x-slot:head>
            @foreach ($rows->items as $row)
                <x-ui.tr wire:key="q-{{ $row['id'] }}">
                    <x-ui.td primary>
                        <span class="whitespace-pre-line text-ink">{{ $row['text'] }}</span>
                        @if ($row['options'])<span class="mt-1 block text-xs text-ink-muted">{{ implode(' · ', $row['options']) }}</span>@endif
                    </x-ui.td>
                    <x-ui.td :label="__('Type')">{{ $types[$row['type']] ?? $row['type'] }}<span class="block text-xs text-ink-muted">{{ __(':m marks', ['m' => $row['marks'] + 0]) }}</span></x-ui.td>
                    <x-ui.td :label="__('Tags')">
                        <span class="text-xs text-ink-muted">@if ($row['unit']){{ __('Unit :u', ['u' => $row['unit']]) }} · @endif{{ $difficulties[$row['difficulty']] ?? $row['difficulty'] }}@if ($row['bloom_level']) · {{ $blooms[$row['bloom_level']] ?? $row['bloom_level'] }}@endif @if ($row['co_code']) · {{ $row['co_code'] }}@endif</span>
                    </x-ui.td>
                    <x-ui.td class="text-right">
                        @if ($row['can_edit'])
                            <x-ui.button size="sm" variant="ghost" icon="pencil" wire:click="edit('{{ $row['id'] }}')"><span class="sr-only">{{ __('Edit') }}</span></x-ui.button>
                            <x-ui.button size="sm" variant="ghost" wire:click="retire('{{ $row['id'] }}', {{ $row['status'] === 'active' ? 'true' : 'false' }})">{{ $row['status'] === 'active' ? __('Retire') : __('Restore') }}</x-ui.button>
                        @endif
                    </x-ui.td>
                </x-ui.tr>
            @endforeach
            <x-slot:emptyState><x-ui.empty-state compact icon="file-question" :title="__('No questions')" /></x-slot:emptyState>
            <x-slot:footer><x-ui.pagination :page="$rows" /></x-slot:footer>
        </x-ui.table>
    @endif

    <x-ui.modal name="question-form" :title="($form['id'] ?? null) ? __('Edit question') : __('Add question')" size="lg">
        <form wire:submit="save" id="question-form-el" class="grid gap-4 sm:grid-cols-3">
            <x-ui.textarea :label="__('Question')" wire:model="form.text" rows="4" required class="sm:col-span-3" />
            @if ($aiOn)
                <div class="flex flex-wrap items-center gap-2 sm:col-span-3">
                    <x-ai.button wire:click="suggestTags" loading="suggestTags">{{ __('Suggest tags') }}</x-ai.button>
                    @if ($tagReason)<span class="text-xs text-ink-muted">{{ __('Suggested: :r Check before saving.', ['r' => $tagReason]) }}</span>@endif
                </div>
            @endif
            <x-ui.select :label="__('Type')" wire:model.live="form.type" :options="$types" required />
            <x-ui.input type="number" step="0.5" min="0.5" :label="__('Marks')" wire:model="form.marks" required />
            <x-ui.select :label="__('Difficulty')" wire:model="form.difficulty" :options="$difficulties" required />
            <x-ui.input type="number" min="1" :label="__('Unit')" wire:model="form.unit" optional />
            <x-ui.select :label="__('Bloom level')" wire:model="form.bloom_level" :options="$blooms" :placeholder="__('Not set')" optional />
            <x-ui.input :label="__('Course outcome')" wire:model="form.co_code" placeholder="CO1" optional />
            @if (($form['type'] ?? '') === 'mcq')
                <div class="grid gap-2 sm:col-span-3 sm:grid-cols-2">
                    @foreach (range(0, 3) as $i)
                        <x-ui.input wire:key="opt-{{ $i }}" :label="__('Option :n', ['n' => $i + 1])" wire:model="form.options.{{ $i }}" />
                    @endforeach
                </div>
            @endif
            <x-ui.textarea :label="__('Answer / scheme')" wire:model="form.answer" rows="2" optional class="sm:col-span-3" :hint="__('Hidden when a sealed paper is released.')" />
            @if ($formError)<x-ui.alert tone="danger" class="sm:col-span-3">{{ $formError }}</x-ui.alert>@endif
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'question-form')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="question-form-el" loading="save">{{ __('Save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    @if ($aiOn)
        <x-ui.modal name="question-ai" :title="__('Draft questions with AI')" :description="__('Uses the course syllabus and outcomes. Nothing is saved until you accept a draft.')" size="lg">
            <form wire:submit="generate" id="question-ai-el" class="grid gap-4 sm:grid-cols-3">
                <x-ui.input type="number" min="1" :label="__('Unit')" wire:model="brief.unit" optional />
                <x-ui.input :label="__('Course outcome')" wire:model="brief.co_code" placeholder="CO1" optional />
                <x-ui.select :label="__('Type')" wire:model="brief.type" :options="$types" required />
                <x-ui.input type="number" step="0.5" min="0.5" :label="__('Marks each')" wire:model="brief.marks" required />
                <x-ui.select :label="__('Bloom level')" wire:model="brief.bloom_level" :options="$blooms" required />
                <x-ui.select :label="__('Difficulty')" wire:model="brief.difficulty" :options="$difficulties" required />
                <x-ui.select :label="__('How many')" wire:model="brief.count" :options="[3 => '3', 5 => '5', 10 => '10']" required />
                <x-ui.input :label="__('Focus (optional)')" wire:model="brief.focus" :placeholder="__('e.g. real-life examples, numericals on 3NF')" class="sm:col-span-2" />
                @if ($formError)<x-ui.alert tone="danger" class="sm:col-span-3">{{ $formError }}</x-ui.alert>@endif
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'question-ai')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="question-ai-el" icon="sparkles" loading="generate">{{ __('Draft questions') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
