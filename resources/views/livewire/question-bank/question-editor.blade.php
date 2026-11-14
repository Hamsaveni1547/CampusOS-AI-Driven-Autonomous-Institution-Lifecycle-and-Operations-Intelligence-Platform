<div>
    <x-ui.page-header :title="$questionId ? __('Edit question') : __('New question')" :description="$courseInfo['code'].' · '.$courseInfo['title']" :back="route('question-bank.index', ['course' => $course])" :back-label="__('Question bank')" />

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="__('Question')">
                <div class="space-y-4">
                    <x-ui.textarea :label="__('Question text')" wire:model="form.text" rows="5" required x-on:focus-question.window="$el.focus()" autofocus />
                    @if ($form['type'] === 'mcq')
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach (range(0, 3) as $i)
                                <x-ui.input wire:key="opt-{{ $i }}" :label="__('Option :l', ['l' => chr(65 + $i)])" wire:model="form.options.{{ $i }}" :optional="$i > 1" />
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Where it fits')" :description="__('Pick from the course syllabus and outcomes. These tags are what paper patterns and coverage use.')">
                <div class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select :label="__('Unit')" wire:model.live="form.unit" :options="$units" :placeholder="$units === [] ? __('No units in the syllabus yet') : __('Choose a unit')" optional />
                        <x-ui.select :label="__('Course outcome')" wire:model.live="form.co_code" :options="$outcomes" :placeholder="$outcomes === [] ? __('No outcomes set for this course') : __('Choose an outcome')" optional />
                    </div>

                    <x-ui.radio-group :label="__('Type')" wire:model.live="form.type" :options="$types" inline />

                    <div>
                        <p class="mb-1.5 text-sm font-medium text-ink">{{ __('Marks') }}</p>
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($marks as $m)
                                <button type="button" wire:key="mk-{{ $m }}" wire:click="$set('form.marks', '{{ $m }}')"
                                    @class(['h-9 min-w-10 rounded-md border px-3 text-sm font-medium transition', 'border-primary bg-primary-soft text-primary-ink' => (float) $form['marks'] === (float) $m, 'border-line text-ink hover:border-primary/50' => (float) $form['marks'] !== (float) $m])>{{ $m }}</button>
                            @endforeach
                            <div class="w-24"><x-ui.input type="number" step="0.5" min="0.5" wire:model.live.debounce.400ms="form.marks" :aria-label="__('Other marks')" /></div>
                        </div>
                        @error('form.marks')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select :label="__('Bloom level')" wire:model="form.bloom_level" :options="$blooms" optional />
                        <x-ui.radio-group :label="__('Difficulty')" wire:model="form.difficulty" :options="$difficulties" inline />
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Answer')" :description="__('Expected answer or marking scheme. Hidden when a sealed paper is released.')">
                <x-ui.textarea :label="__('Expected answer / scheme')" wire:model="form.answer" rows="4" optional />
            </x-ui.card>

            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif

            <div class="sticky bottom-0 z-10 -mx-1 flex flex-wrap items-center justify-end gap-2 border-t border-line bg-canvas/95 px-1 py-3 backdrop-blur">
                <x-ui.button variant="ghost" :href="route('question-bank.index', ['course' => $course])">{{ __('Cancel') }}</x-ui.button>
                @unless ($questionId)
                    <x-ui.button variant="secondary" icon="plus" wire:click="save(true)" loading="save">{{ __('Save and add another') }}</x-ui.button>
                @endunless
                <x-ui.button type="submit" icon="check" loading="save">{{ __('Save') }}</x-ui.button>
            </div>
        </div>

        <aside class="space-y-6">
            @if ($aiOn)
                <x-ai.result :title="__('AI help')" :note="$tagReason ? __('Suggested: :r Check before saving.', ['r' => $tagReason]) : false">
                    <p class="text-ink-muted">{{ __('Write the question, then let AI suggest its unit, outcome, Bloom level, difficulty and marks.') }}</p>
                    <x-slot:actions><x-ai.button wire:click="suggestTags" loading="suggestTags">{{ __('Suggest tags') }}</x-ai.button></x-slot:actions>
                </x-ai.result>
            @endif

            @if ($unitTopics !== [])
                <x-ui.card :title="__('Topics in this unit')">
                    <ul class="space-y-1 text-sm text-ink-muted">
                        @foreach ($unitTopics as $topic)<li wire:key="tp-{{ $loop->index }}">• {{ $topic }}</li>@endforeach
                    </ul>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Bank coverage')" :description="__(':n active questions in this course', ['n' => $coverage['total'] ?? 0])">
                <div class="space-y-3 text-sm">
                    @php($maxUnit = max(1, max($coverage['by_unit'] ?: [0])))
                    @foreach ($coverage['by_unit'] ?? [] as $u => $n)
                        <div wire:key="cu-{{ $u }}">
                            <div class="mb-0.5 flex justify-between text-xs"><span class="text-ink">{{ __('Unit :u', ['u' => $u]) }}</span><span class="text-ink-muted">{{ $n }}</span></div>
                            <div class="h-1.5 rounded-full bg-surface-muted"><div @class(['h-1.5 rounded-full', 'bg-primary' => (string) $u === (string) $form['unit'], 'bg-slate-400' => (string) $u !== (string) $form['unit']]) style="width: {{ $n * 100 / $maxUnit }}%"></div></div>
                        </div>
                    @endforeach
                    <p class="text-xs text-ink-muted">@foreach ($coverage['by_type'] ?? [] as $t => $n){{ $t }}: {{ $n }}@if (! $loop->last) · @endif @endforeach</p>
                </div>
            </x-ui.card>

            @if ($added !== [])
                <x-ui.card :title="__('Added just now (:n)', ['n' => count($added)])">
                    <ol class="list-decimal space-y-1 pl-4 text-sm text-ink-muted">
                        @foreach ($added as $text)<li wire:key="ad-{{ $loop->index }}">{{ \Illuminate\Support\Str::limit($text, 80) }}</li>@endforeach
                    </ol>
                </x-ui.card>
            @endif
        </aside>
    </form>
</div>
