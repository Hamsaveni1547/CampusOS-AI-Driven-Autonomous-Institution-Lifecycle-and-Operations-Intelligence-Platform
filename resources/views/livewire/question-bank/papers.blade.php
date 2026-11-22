<div>
    <x-ui.page-header :title="__('Question papers')" :description="__('Blueprints, generated sets and the review → seal → release flow.')" />

    <div class="mb-6 w-72"><x-ui.select wire:model.live="course" :options="$courses" :placeholder="__('All courses')" /></div>

    @if ($course !== '' && ($canSet || $blueprints !== []))
        <x-ui.card class="mb-6" :title="__('Paper patterns')" :padding="false">
            @if ($canSet)
                <x-slot:actions><x-ui.button size="sm" icon="plus" :href="route('paper-patterns.create', ['course' => $course])">{{ __('New pattern') }}</x-ui.button></x-slot:actions>
            @endif
            @forelse ($blueprints as $bp)
                <div wire:key="bp-{{ $bp['id'] }}" class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3 text-sm last:border-0">
                    <span class="min-w-0 flex-1">
                        <span class="font-medium text-ink">{{ $bp['name'] }}</span>
                        <span class="block text-xs text-ink-muted">{{ __(':m marks · :d min', ['m' => $bp['total_marks'] + 0, 'd' => $bp['duration_minutes']]) }} · @foreach ($bp['sections'] as $s){{ $s['name'] }} ({{ $s['attempt'] ? $s['attempt'].'/' : '' }}{{ $s['count'] }} × {{ $s['marks'] + 0 }})@if (! $loop->last), @endif @endforeach</span>
                    </span>
                    @if ($canSet)
                        <x-ui.button size="sm" icon="sparkles" wire:click="openGenerate('{{ $bp['id'] }}')">{{ __('Generate') }}</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" icon="pencil" :href="route('paper-patterns.edit', $bp['id'])"><span class="sr-only">{{ __('Edit') }}</span></x-ui.button>
                        <x-ui.button size="sm" variant="ghost" icon="trash-2" wire:click="deleteBlueprint('{{ $bp['id'] }}')" wire:confirm="{{ __('Delete this pattern?') }}"><span class="sr-only">{{ __('Delete') }}</span></x-ui.button>
                    @endif
                    @if ($generation['blueprint_id'] === $bp['id'])
                        <form wire:submit="generate" class="flex w-full flex-wrap items-end gap-3 rounded-lg bg-surface-muted p-3">
                            <x-ui.select class="w-24" :label="__('Sets')" wire:model="generation.sets" :options="[1 => '1', 2 => '2', 3 => '3', 4 => '4']" required />
                            <x-ui.select class="min-w-56 flex-1" :label="__('For exam')" wire:model="generation.exam_schedule_id" :options="$exams" :placeholder="__('Not linked yet')" optional :hint="__('A sealed paper opens only before its exam.')" />
                            <span class="flex gap-2 pb-0.5">
                                <x-ui.button type="button" variant="secondary" wire:click="openGenerate('{{ $bp['id'] }}')">{{ __('Cancel') }}</x-ui.button>
                                <x-ui.button type="submit" icon="sparkles" loading="generate">{{ __('Generate from the bank') }}</x-ui.button>
                            </span>
                            @if ($formError)<x-ui.alert class="w-full" tone="danger">{{ $formError }}</x-ui.alert>@endif
                        </form>
                    @endif
                </div>
            @empty
                <p class="px-5 py-3 text-sm text-ink-muted">{{ __('No patterns yet. A pattern sets the sections, questions, marks and choices of a paper.') }}</p>
            @endforelse
        </x-ui.card>
    @endif

    <div class="mb-4 w-48"><x-ui.select wire:model.live="filters.status" :options="$statuses" :placeholder="__('Any status')" /></div>
    <x-ui.table loading="filters,gotoPage,course" :empty="$rows->isEmpty()">
        <x-slot:head>
            <x-ui.th>{{ __('Paper') }}</x-ui.th>
            <x-ui.th>{{ __('Exam') }}</x-ui.th>
            <x-ui.th>{{ __('Set by') }}</x-ui.th>
            <x-ui.th>{{ __('Status') }}</x-ui.th>
        </x-slot:head>
        @foreach ($rows->items as $row)
            <x-ui.tr wire:key="qp-{{ $row['id'] }}">
                <x-ui.td primary>
                    <a href="{{ route('question-papers.show', $row['id']) }}" wire:navigate class="font-medium text-ink hover:underline">{{ $row['course']['code'] }} · {{ __('Set :s', ['s' => $row['set_code']]) }}</a>
                    <span class="block text-xs text-ink-muted">{{ $row['blueprint']['name'] }}</span>
                </x-ui.td>
                <x-ui.td :label="__('Exam')">@if ($row['exam']){{ $row['exam']['cycle'] }}<span class="block text-xs text-ink-muted">{{ \App\Support\Format::date($row['exam']['date']) }} {{ $row['exam']['starts_at'] }}</span>@else<span class="text-ink-muted">{{ __('Not linked') }}</span>@endif</x-ui.td>
                <x-ui.td :label="__('Set by')">{{ $row['set_by'] ?? '—' }}</x-ui.td>
                <x-ui.td :label="__('Status')"><x-ui.status-badge :status="$row['status']" :label="$statuses[$row['status']] ?? null" /></x-ui.td>
            </x-ui.tr>
        @endforeach
        <x-slot:emptyState><x-ui.empty-state compact icon="file-lock" :title="__('No question papers')" /></x-slot:emptyState>
        <x-slot:footer><x-ui.pagination :page="$rows" /></x-slot:footer>
    </x-ui.table>

</div>
