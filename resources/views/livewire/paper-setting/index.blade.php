@php($tones = ['open' => 'info', 'finalised' => 'success', 'cancelled' => 'neutral', 'invited' => 'warning', 'in_progress' => 'info', 'submitted' => 'success'])
<div>
    <x-ui.page-header :title="__('Paper setting')" :description="__('Selected faculty submit questions unit-wise; the HOD or exam cell builds candidate papers from them, compares, and sends one for review and sealing.')">
        @if ($canManage)
            <x-slot:actions><x-ui.button icon="send" wire:click="open">{{ __('Ask setters') }}</x-ui.button></x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        @if ($canManage)
            <x-ui.card :title="__('Requests')" :padding="false">
                @forelse ($d['requests'] as $r)
                    <a wire:key="pr-{{ $r['id'] }}" href="{{ route('paper-setting.show', $r['id']) }}" wire:navigate class="flex items-center justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-0 hover:bg-surface-muted">
                        <span><span class="font-medium text-ink">{{ $r['title'] }}</span><span class="block text-xs text-ink-muted">{{ $r['course']['code'] }} · {{ __('due :d', ['d' => \App\Support\Format::date($r['deadline'])]) }}</span></span>
                        <span class="flex items-center gap-2"><span class="text-xs text-ink-muted">{{ __(':s/:t submitted', ['s' => $r['setters']['submitted'], 't' => $r['setters']['total']]) }}</span><x-ui.badge size="sm" :tone="$r['overdue'] ? 'danger' : ($tones[$r['status']] ?? 'neutral')">{{ $r['overdue'] ? __('Overdue') : \App\Support\Format::label($r['status']) }}</x-ui.badge></span>
                    </a>
                @empty
                    <p class="px-5 py-3 text-sm text-ink-muted">{{ __('No requests yet.') }}</p>
                @endforelse
            </x-ui.card>
        @endif

        <x-ui.card :title="__('Asked of me')" :description="__('Confidential: do not share these questions.')" :padding="false">
            @forelse ($d['invitations'] as $r)
                <a wire:key="pi-{{ $r['id'] }}" href="{{ route('paper-setting.mine', $r['id']) }}" wire:navigate class="flex items-center justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-0 hover:bg-surface-muted">
                    <span><span class="font-medium text-ink">{{ $r['title'] }}</span><span class="block text-xs text-ink-muted">{{ $r['course']['code'] }} {{ $r['course']['title'] }} · {{ __('due :d', ['d' => \App\Support\Format::date($r['deadline'])]) }}</span></span>
                    <x-ui.badge size="sm" :tone="$tones[$r['my_status']] ?? 'neutral'">{{ \App\Support\Format::label($r['my_status']) }}</x-ui.badge>
                </a>
            @empty
                <p class="px-5 py-3 text-sm text-ink-muted">{{ __('You have not been asked to set any paper.') }}</p>
            @endforelse
        </x-ui.card>
    </div>

    @if ($canManage)
        <x-ui.modal name="paper-request" :title="__('Ask faculty to set questions')" size="lg">
            <form wire:submit="create" id="paper-request-form" class="grid gap-4 sm:grid-cols-2">
                <x-ui.select :label="__('Course')" wire:model.live="form.course_id" :options="$courses" :placeholder="__('Choose')" required />
                <x-ui.select :label="__('Blueprint (paper pattern)')" wire:model="form.blueprint_id" :options="$blueprints" :placeholder="$form['course_id'] ? __('Choose') : __('Choose a course first')" required />
                <x-ui.input :label="__('Title')" wire:model="form.title" placeholder="IA2 paper · Nov 2026" required class="sm:col-span-2" />
                <x-ui.date-picker :label="__('Deadline')" wire:model="form.deadline" required />
                <x-ui.input type="number" min="1" max="10" :label="__('Submissions needed before building')" wire:model="form.min_submissions" required />
                <div class="sm:col-span-2">
                    <p class="mb-1 text-sm font-medium text-ink">{{ __('Setters (examination council)') }}</p>
                    <div class="grid max-h-48 gap-1 overflow-y-auto rounded-lg border border-line p-2 sm:grid-cols-2">
                        @foreach ($teachers as $t)
                            <label wire:key="st-{{ $t['value'] }}" class="flex items-center gap-2 text-sm"><input type="checkbox" value="{{ $t['value'] }}" wire:model="form.setter_ids" class="accent-primary">{{ $t['label'] }} <span class="text-xs text-ink-subtle">{{ $t['description'] }}</span></label>
                        @endforeach
                    </div>
                    @error('form.setter_ids')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <x-ui.textarea :label="__('Instructions')" wire:model="form.instructions" rows="2" optional class="sm:col-span-2" :placeholder="__('e.g. cover all five units; include two numericals')" />
                @if ($formError)<x-ui.alert tone="danger" class="sm:col-span-2">{{ $formError }}</x-ui.alert>@endif
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'paper-request')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="paper-request-form" icon="send" loading="create">{{ __('Send to setters') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
