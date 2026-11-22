@php($ai = app(\App\Support\AiFeatures::class)->on('writing'))
<div>
    <x-ui.page-header :title="$editingId ? __('Edit draft') : __('New announcement')" :description="__('Save it as a draft, check it, then publish from the list. Publishing notifies everyone in the audience.')" :back="route('announcements.manage')" :back-label="__('Post announcements')" />

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="__('Message')">
                @if ($ai)
                    <div class="mb-5 rounded-lg border border-violet-200 bg-violet-50/60 p-3 dark:border-violet-800 dark:bg-violet-950/30">
                        <p class="mb-2 flex items-center gap-1.5 text-sm font-medium text-violet-800 dark:text-violet-300"><x-ui.icon name="wand-sparkles" class="size-4" />{{ __('Write with AI') }}</p>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
                            <div class="min-w-0 flex-1"><x-ui.input wire:model="aiIdea" :placeholder="__('e.g. Lab exams postponed to next Monday because of the power cut')" :aria-label="__('What is it about?')" /></div>
                            <div class="sm:w-32"><x-ui.select wire:model="aiTone" :options="['friendly' => __('Friendly'), 'formal' => __('Formal'), 'urgent' => __('Urgent')]" :aria-label="__('Tone')" /></div>
                            <x-ai.button size="md" wire:click="aiDraft" loading="aiDraft">{{ __('Write') }}</x-ai.button>
                        </div>
                        @error('aiIdea')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="space-y-4">
                    <x-ui.input :label="__('Title')" wire:model="form.title" required />
                    <x-ui.textarea :label="__('Message')" wire:model="form.body" rows="10" required />
                    @if ($ai)
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs text-ink-muted">{{ __('Rewrite:') }}</span>
                            <x-ai.button wire:click="aiRewrite('improve')" loading="aiRewrite">{{ __('Improve') }}</x-ai.button>
                            <x-ai.button wire:click="aiRewrite('shorten')" loading="aiRewrite">{{ __('Shorten') }}</x-ai.button>
                            <x-ai.button wire:click="aiRewrite('formal')" loading="aiRewrite">{{ __('Formal') }}</x-ai.button>
                            <x-ai.button wire:click="aiRewrite('kannada')" loading="aiRewrite">{{ __('ಕನ್ನಡ') }}</x-ai.button>
                            <x-ai.button wire:click="aiRewrite('english')" loading="aiRewrite">{{ __('English') }}</x-ai.button>
                            @if ($aiUndo !== null)<button type="button" wire:click="aiUndoChange" class="text-xs text-ink-muted underline">{{ __('Undo AI change') }}</button>@endif
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Audience')" :description="__('Only the people you may reach are listed.')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select :label="__('Send to')" wire:model.live="form.audience_type" :options="$types" :placeholder="__('Choose…')" required />
                    @if ($form['audience_type'] === 'sections')
                        <x-ui.select :label="__('Batch')" wire:model.live="sectionBatch" :options="$batches" :placeholder="__('Choose batch…')" />
                    @endif
                </div>
                @if ($targets !== [])
                    <div class="mt-4 grid gap-2 rounded-lg border border-line p-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($targets as $value => $label)
                            <x-ui.checkbox wire:key="tg-{{ $form['audience_type'] }}-{{ $value }}" wire:model="form.audience_ids" value="{{ $value }}" :label="$label" />
                        @endforeach
                    </div>
                @endif
                @error('form.audience_ids')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
            </x-ui.card>

            <x-ui.card :title="__('Attachments')" :description="__('Circular, poster or photos: up to 5 files.')">
                <x-file-picker model="files" :files="$files" />
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card :title="__('Details')">
                <div class="space-y-4">
                    <x-ui.select :label="__('Category')" wire:model="form.category" :options="$categories" required />
                    <x-ui.select :label="__('Priority')" wire:model="form.priority" :options="['normal' => __('Normal'), 'important' => __('Important')]" required />
                    <x-ui.date-picker :label="__('Show until')" wire:model="form.expires_on" optional :hint="__('Hidden from the feed after this day.')" />
                    <x-ui.input type="datetime-local" :label="__('Send later at')" wire:model="form.publish_at" :min="now()->format('Y-m-d\TH:i')" optional :hint="__('Leave empty to send when you publish.')" />
                </div>
            </x-ui.card>
            <x-ui.card :title="__('Options')">
                <div class="space-y-4">
                    <x-ui.switch wire:model="form.is_pinned" :label="__('Pin to the top')" />
                    <x-ui.switch wire:model="form.requires_ack" :label="__('Ask people to acknowledge')" />
                </div>
            </x-ui.card>
            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
            <x-ui.button type="submit" icon="check" loading="save" class="w-full">{{ __('Save draft') }}</x-ui.button>
        </div>
    </form>
</div>
