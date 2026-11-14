<div>
    <x-ui.page-header :title="__('Ask faculty to set questions')" :description="__('Choose the paper pattern and the exam, pick the setters, and each one is told exactly how many questions of each kind to write.')">
        <x-slot:actions><x-ui.button variant="secondary" icon="arrow-left" :href="route('paper-setting.index')" wire:navigate>{{ __('Back') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <form wire:submit="create" class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="__('1. Course and paper pattern')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select :label="__('Course')" wire:model.live="form.course_id" :options="$courses" :placeholder="__('Choose')" required />
                    <x-ui.select :label="__('Paper pattern')" wire:model.live="form.blueprint_id" :options="$patterns" :placeholder="$form['course_id'] ? __('Choose') : __('Choose a course first')" required />
                </div>
                @if ($form['course_id'] !== '' && $patterns === [])
                    <p class="mt-3 text-sm text-ink-muted">{{ __('This course has no paper pattern yet.') }}
                        <a class="font-medium text-primary hover:underline" href="{{ route('paper-patterns.create', ['course' => $form['course_id']]) }}" wire:navigate>{{ __('Create one') }}</a></p>
                @endif
                @if ($pattern && ($pattern['issues'] ?? []) !== [])
                    <x-ui.alert tone="danger" class="mt-3">{{ __('This pattern has problems: :m', ['m' => $pattern['issues'][0]['message']]) }}</x-ui.alert>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('2. The exam')" :description="__('The sealed paper opens just before this exam starts.')">
                <x-ui.radio-group inline wire:model.live="form.exam_source" :options="['test' => __('Internal test (enter date and time)'), 'schedule' => __('From the exam timetable')]" />
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @if ($form['exam_source'] === 'schedule')
                        <x-ui.select :label="__('Exam')" wire:model="form.exam_schedule_id" :options="$exams" :placeholder="$exams === [] ? __('No upcoming exams for this course') : __('Choose')" required class="sm:col-span-2" />
                    @else
                        <x-ui.input :label="__('Test name')" wire:model="form.exam_title" placeholder="Second Internal Assessment Test" required class="sm:col-span-2" />
                        <x-ui.date-picker :label="__('Date')" wire:model="form.exam_date" required />
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input type="time" :label="__('Starts')" wire:model="form.starts_at" required />
                            <x-ui.input type="time" :label="__('Ends')" wire:model="form.ends_at" required />
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card :title="__('3. Setters')" :description="__('Confidential: setters see only their own questions.')">
                <div class="grid max-h-64 gap-1 overflow-y-auto rounded-lg border border-line p-2 sm:grid-cols-2">
                    @foreach ($teachers as $t)
                        <label wire:key="st-{{ $t['value'] }}" class="flex items-center gap-2 text-sm"><input type="checkbox" value="{{ $t['value'] }}" wire:model.live="form.setter_ids" class="accent-primary">{{ $t['label'] }} <span class="text-xs text-ink-subtle">{{ $t['description'] }}</span></label>
                    @endforeach
                </div>
                @error('form.setter_ids')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-ui.input type="number" min="1" max="10" :label="__('Submissions needed before building')" wire:model="form.min_submissions" required />
                    <x-ui.select :label="__('Questions per place in the paper')" wire:model.live="form.margin" :options="['1' => '1× (exactly the paper)', '1.5' => '1.5×', '2' => '2× (recommended)', '3' => '3×']" :hint="__('More questions give more choice when building the paper.')" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('4. Deadline and instructions')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input :label="__('Request title')" wire:model="form.title" placeholder="IA2 paper · Nov 2026" required />
                    <x-ui.date-picker :label="__('Setters submit by')" wire:model="form.deadline" required />
                    <x-ui.textarea :label="__('Instructions')" wire:model="form.instructions" rows="2" optional class="sm:col-span-2" :placeholder="__('e.g. include two numericals; avoid last year\'s questions')" />
                </div>
            </x-ui.card>
            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
        </div>

        <div class="space-y-4">
            <x-ui.card :title="__('Summary')">
                @if ($pattern)
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('Pattern') }}</dt><dd class="font-medium text-ink">{{ $pattern['name'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('Marks') }}</dt><dd>{{ ($pattern['answerable_marks'] ?? 0) + 0 }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('Places to fill') }}</dt><dd>{{ $pattern['places'] ?? 0 }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('Each setter writes') }}</dt><dd class="font-semibold text-ink">{{ trans_choice(':n question|:n questions', $perSetter, ['n' => $perSetter]) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-muted">{{ __('Setters') }}</dt><dd>{{ $setterCount }}</dd></div>
                    </dl>
                    <p class="mt-3 text-xs text-ink-muted">{{ __('Setters see a checklist by marks, unit and CO taken from the pattern.') }}</p>
                @else
                    <p class="text-sm text-ink-muted">{{ __('Choose a paper pattern to see what setters will be asked for.') }}</p>
                @endif
            </x-ui.card>
            <x-ui.button type="submit" icon="send" loading="create" class="w-full">{{ __('Send to setters') }}</x-ui.button>
        </div>
    </form>
</div>
