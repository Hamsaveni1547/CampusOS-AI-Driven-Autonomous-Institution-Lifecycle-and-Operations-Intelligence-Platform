<div>
    <x-ui.page-header :title="__('Sections & lab batches')" :description="__('Split a batch’s students into sections, and each section into lab batches. Students are ordered by register number.')" :back="route('course-offerings.index')" :back-label="__('Course offerings')" />

    <div class="mb-4 flex flex-wrap gap-3">
        <x-ui.select wire:model.live="batch" :options="$batches" :placeholder="__('Choose a batch…')" class="sm:w-64" :aria-label="__('Batch')" />
        <x-ui.select wire:model.live="term" :options="$terms" :placeholder="__('Current term')" class="sm:w-64" :aria-label="__('Term')" />
    </div>

    @if ($plan === [])
        <x-ui.empty-state icon="layers" :title="__('Choose a batch')" :description="__('Its sections, students and lab batches appear here.')" />
    @else
        <div class="grid gap-4 lg:grid-cols-3">
            <x-ui.card class="lg:col-span-2" :title="__('Sections')" :description="$plan['batch']['name'].' · '.$plan['term']['name']" :padding="false">
                <x-ui.table :empty="$plan['sections'] === []">
                    <x-slot:head>
                        <x-ui.th>{{ __('Section') }}</x-ui.th>
                        <x-ui.th>{{ __('Students') }}</x-ui.th>
                        <x-ui.th>{{ __('Lab batches') }}</x-ui.th>
                        <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                    </x-slot:head>
                    @foreach ($plan['sections'] as $row)
                        <x-ui.tr wire:key="sp-{{ $row['id'] }}">
                            <x-ui.td primary><span class="font-medium text-ink">{{ __('Section :name', ['name' => $row['name']]) }}</span></x-ui.td>
                            <x-ui.td :label="__('Students')">
                                {{ $row['students'] }}@if ($row['capacity']) <span class="text-ink-muted">/ {{ $row['capacity'] }}</span>@endif
                                @if ($row['capacity'])
                                    <x-ui.progress class="mt-1 max-w-32" :value="$row['students'] * 100 / $row['capacity']" :tone="$row['students'] > $row['capacity'] ? 'danger' : 'success'" />
                                @endif
                            </x-ui.td>
                            <x-ui.td :label="__('Lab batches')">{{ $row['lab_batches'] ?: '—' }}</x-ui.td>
                            <x-ui.td class="text-right">
                                <x-ui.button size="sm" variant="ghost" icon="download" :href="route('documents.list-pdf', ['student-list', 'by' => 'section', 'section_id' => $row['id']])">{{ __('Student list') }}</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" icon="flask-conical" wire:click="openSection('{{ $row['id'] }}')">{{ __('Lab batches') }}</x-ui.button>
                            </x-ui.td>
                        </x-ui.tr>
                    @endforeach
                    <x-slot:emptyState><x-ui.empty-state compact icon="layers" :title="__('No sections yet')" /></x-slot:emptyState>
                </x-ui.table>
            </x-ui.card>

            @if ($canManage)
                <x-ui.card :title="__('Split into sections')" :description="__(':n active students · :u without a section', ['n' => count($plan['students']), 'u' => $plan['unassigned']])">
                    <form wire:submit="distribute" class="space-y-3">
                        <x-ui.input :label="__('Maximum students per section')" type="number" min="1" max="500" wire:model="maxStrength" required />
                        <p class="text-xs text-ink-muted">{{ __('Sections get near-equal numbers in register-number order. Missing sections (B, C…) are created and offered the batch’s courses. Roll numbers are cleared for students who change section.') }}</p>
                        <x-ui.button type="submit" icon="split" block loading="distribute" wire:confirm="{{ __('Re-split every student of this batch into sections?') }}">{{ __('Split students') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        </div>

        @if ($section !== '' && $labs !== [])
            <x-ui.card class="mt-4" :title="__('Lab batches · :section', ['section' => $labs['section']['name']])" :description="__('All batches of a section have their labs at the same time, each with its own teacher and lab.')">
                <x-slot:actions>
                    @foreach ($labs['batches'] ?? [] as $labBatch)
                        <x-ui.button size="sm" variant="ghost" icon="download" :href="route('documents.list-pdf', ['student-list', 'by' => 'lab_batch', 'lab_batch_id' => $labBatch['id']])">{{ __(':batch list', ['batch' => $labBatch['name']]) }}</x-ui.button>
                    @endforeach
                    <x-ui.button size="sm" variant="ghost" icon="x" wire:click="closeSection">{{ __('Close') }}</x-ui.button>
                </x-slot:actions>
                <div class="grid gap-4 lg:grid-cols-3">
                    @if ($canManage)
                        <form wire:submit="distributeLabBatches" class="space-y-3">
                            <x-ui.radio-group :label="__('Split by')" wire:model.live="labForm.mode" :options="['count' => __('Number of batches'), 'size' => __('Students per batch')]" inline />
                            @if ($labForm['mode'] === 'count')
                                <x-ui.select :label="__('Number of batches')" wire:model="labForm.batch_count" :options="['1' => '1', '2' => '2', '3' => '3', '4' => '4']" required />
                            @else
                                <x-ui.input :label="__('Maximum students per batch')" type="number" min="1" max="200" wire:model="labForm.max_per_batch" required />
                            @endif
                            <x-ui.button type="submit" icon="split" block loading="distributeLabBatches" wire:confirm="{{ __('Replace this section’s lab batches?') }}">{{ __('Create lab batches') }}</x-ui.button>
                        </form>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-2 lg:col-span-2">
                        @forelse ($labs['batches'] as $labBatch)
                            <div wire:key="lb-{{ $labBatch['id'] }}" class="rounded-lg border border-line p-3">
                                <p class="font-medium text-ink">{{ $labBatch['name'] }} <span class="text-sm font-normal text-ink-muted">· {{ count($labBatch['students']) }}@if ($labBatch['capacity']) / {{ $labBatch['capacity'] }}@endif</span></p>
                                <p class="mt-1 text-xs text-ink-muted">{{ collect($labBatch['students'])->pluck('register_no')->implode(', ') ?: __('No students') }}</p>
                            </div>
                        @empty
                            <x-ui.empty-state compact icon="flask-conical" :title="__('No lab batches yet')" />
                        @endforelse
                    </div>
                </div>

                @if ($canManage && $labs['batches'] !== [])
                    <div class="mt-4 flex flex-wrap items-end gap-3">
                        <x-ui.select :label="__('Move selected students to')" wire:model="moveToBatch" :options="$labOptions" :placeholder="__('Choose a batch…')" class="sm:w-56" />
                        <x-ui.button variant="secondary" icon="arrow-right-left" wire:click="moveToLabBatch" loading="moveToLabBatch">{{ __('Move :n', ['n' => count($selectedForBatch)]) }}</x-ui.button>
                    </div>
                    @error('selectedForBatch')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                    <x-ui.table class="mt-3" :empty="$labStudents === []">
                        <x-slot:head>
                            <x-ui.th><span class="sr-only">{{ __('Select') }}</span></x-ui.th>
                            <x-ui.th>{{ __('Student') }}</x-ui.th>
                            <x-ui.th>{{ __('Lab batch') }}</x-ui.th>
                        </x-slot:head>
                        @foreach ($labStudents as $student)
                            <x-ui.tr wire:key="lbs-{{ $student['id'] }}">
                                <x-ui.td><input type="checkbox" value="{{ $student['id'] }}" wire:model.live="selectedForBatch" class="size-4 rounded border-line-strong text-primary focus:ring-primary" aria-label="{{ __('Select') }}"></x-ui.td>
                                <x-ui.td primary><span class="font-medium text-ink">{{ $student['name'] }}</span><p class="font-mono text-xs text-ink-muted">{{ $student['register_no'] }}</p></x-ui.td>
                                <x-ui.td :label="__('Lab batch')">{{ $student['batch'] ?? __('Not in a batch') }}</x-ui.td>
                            </x-ui.tr>
                        @endforeach
                        <x-slot:emptyState><x-ui.empty-state compact icon="users" :title="__('No students in this section')" /></x-slot:emptyState>
                    </x-ui.table>
                @endif
            </x-ui.card>
        @endif

        <x-ui.card class="mt-4" :title="__('Students')" :padding="false">
            @if ($canManage)
                <x-slot:actions>
                    <div class="flex flex-wrap items-end gap-2">
                        <x-ui.select wire:model="moveTo" :options="$sectionOptions" :placeholder="__('Move selected to…')" class="sm:w-56" :aria-label="__('Section')" />
                        <x-ui.button size="sm" variant="secondary" icon="arrow-right-left" wire:click="move" loading="move">{{ __('Move :n', ['n' => count($selected)]) }}</x-ui.button>
                    </div>
                </x-slot:actions>
            @endif
            @error('selected')<p class="px-5 pt-3 text-sm text-danger">{{ $message }}</p>@enderror
            @error('moveTo')<p class="px-5 pt-3 text-sm text-danger">{{ $message }}</p>@enderror
            <x-ui.table :empty="$plan['students'] === []">
                <x-slot:head>
                    <x-ui.th><span class="sr-only">{{ __('Select') }}</span></x-ui.th>
                    <x-ui.th>{{ __('Student') }}</x-ui.th>
                    <x-ui.th>{{ __('Section') }}</x-ui.th>
                    <x-ui.th>{{ __('Lab batch') }}</x-ui.th>
                    <x-ui.th>{{ __('Registration') }}</x-ui.th>
                </x-slot:head>
                @foreach ($plan['students'] as $student)
                    <x-ui.tr wire:key="st-{{ $student['id'] }}">
                        <x-ui.td>
                            @if ($canManage)
                                <input type="checkbox" value="{{ $student['id'] }}" wire:model.live="selected" class="size-4 rounded border-line-strong text-primary focus:ring-primary" aria-label="{{ __('Select') }}">
                            @endif
                        </x-ui.td>
                        <x-ui.td primary><span class="font-medium text-ink">{{ $student['name'] }}</span><p class="font-mono text-xs text-ink-muted">{{ $student['register_no'] }}</p></x-ui.td>
                        <x-ui.td :label="__('Section')">{{ $student['section'] ?? __('None') }}</x-ui.td>
                        <x-ui.td :label="__('Lab batch')">{{ $student['lab_batch'] ?? '—' }}</x-ui.td>
                        <x-ui.td :label="__('Registration')">
                            @if ($student['registration'])
                                <x-ui.status-badge :status="$student['registration']" size="sm" />
                            @else
                                <span class="text-xs text-ink-muted">{{ __('Not registered') }}</span>
                            @endif
                        </x-ui.td>
                    </x-ui.tr>
                @endforeach
                <x-slot:emptyState><x-ui.empty-state compact icon="users" :title="__('No active students in this batch')" /></x-slot:emptyState>
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
