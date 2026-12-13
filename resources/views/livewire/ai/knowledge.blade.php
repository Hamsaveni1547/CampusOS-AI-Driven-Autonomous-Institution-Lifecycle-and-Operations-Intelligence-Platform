<div>
    <x-ui.page-header :title="__('Knowledge base')" :description="__('College documents Ask CampusOS answers from: regulations, policies, guidelines and circulars. Only approved documents are used, and only by the people they are meant for.')">
        <x-slot:actions>
            <x-ui.button icon="plus" wire:click="create">{{ __('Add document') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 flex flex-wrap gap-3">
        <x-ui.input wire:model.live.debounce.400ms="filters.search" icon="search" :placeholder="__('Search titles')" class="sm:w-64" :aria-label="__('Search')" />
        <x-ui.select wire:model.live="filters.status" :options="$statuses" :placeholder="__('Any status')" class="sm:w-40" :aria-label="__('Status')" />
        <x-ui.select wire:model.live="filters.category" :options="$categories" :placeholder="__('Any area')" class="sm:w-56" :aria-label="__('Area')" />
    </div>

    <x-ui.table :empty="$documents === []" loading="filters,approve,archive,remove">
        <x-slot:head>
            <x-ui.th>{{ __('Document') }}</x-ui.th>
            <x-ui.th>{{ __('Area') }}</x-ui.th>
            <x-ui.th>{{ __('For') }}</x-ui.th>
            <x-ui.th>{{ __('Status') }}</x-ui.th>
            <x-ui.th>{{ __('Version') }}</x-ui.th>
            <x-ui.th />
        </x-slot:head>
        @foreach ($documents as $d)
            <x-ui.tr wire:key="kd-{{ $d['id'] }}">
                <x-ui.td primary>
                    <a href="{{ route('knowledge.show', $d['id']) }}" wire:navigate class="font-medium text-ink hover:text-primary">{{ $d['title'] }}</a>
                    @if ($d['summary'])<p class="text-xs text-ink-muted">{{ $d['summary'] }}</p>@endif
                    <p class="text-[11px] text-ink-subtle">
                        {{ trans_choice(':n section|:n sections', (int) $d['sections'], ['n' => (int) $d['sections']]) }}
                        @if ($d['has_file']) · PDF @endif
                        @if ($d['approved_by']) · {{ __('approved by :n', ['n' => $d['approved_by']]) }} @endif
                    </p>
                </x-ui.td>
                <x-ui.td :label="__('Area')">{{ $d['category_label'] }}</x-ui.td>
                <x-ui.td :label="__('For')">{{ $audiences[$d['audience']] ?? $d['audience'] }}</x-ui.td>
                <x-ui.td :label="__('Status')"><x-ui.status-badge :status="$d['status']" /></x-ui.td>
                <x-ui.td :label="__('Version')">v{{ $d['version'] }}@if ($d['effective_from'])<span class="block text-[11px] text-ink-subtle">{{ __('from :d', ['d' => \App\Support\Format::date($d['effective_from'])]) }}</span>@endif</x-ui.td>
                <x-ui.td>
                    <div class="flex justify-end gap-2">
                        @if ($d['status'] === 'draft')
                            <x-ui.button size="sm" icon="circle-check" wire:click="approve('{{ $d['id'] }}')" loading="approve">{{ __('Approve') }}</x-ui.button>
                        @endif
                        <x-ui.dropdown>
                            <x-slot:trigger><x-ui.button size="sm" variant="ghost" icon="ellipsis" :aria-label="__('Actions')" /></x-slot:trigger>
                            <x-ui.dropdown-item icon="pencil" wire:click="edit('{{ $d['id'] }}')">{{ __('Edit') }}</x-ui.dropdown-item>
                            @if ($d['status'] === 'approved')
                                <x-ui.dropdown-item icon="archive" wire:click="archive('{{ $d['id'] }}')">{{ __('Archive') }}</x-ui.dropdown-item>
                            @endif
                            <x-ui.dropdown-item icon="trash-2" tone="danger" wire:click="remove('{{ $d['id'] }}')" wire:confirm="{{ __('Delete this document?') }}">{{ __('Delete') }}</x-ui.dropdown-item>
                        </x-ui.dropdown>
                    </div>
                </x-ui.td>
            </x-ui.tr>
        @endforeach
        <x-slot:emptyState><x-ui.empty-state compact icon="book-open" :title="__('No documents yet')" :description="__('Add the college regulations, policies and guidelines so Ask CampusOS can answer from them.')" /></x-slot:emptyState>
    </x-ui.table>
    @if ($total > count($documents))
        <p class="mt-2 text-xs text-ink-muted">{{ __('Showing :n of :t. Narrow the list with the filters.', ['n' => count($documents), 't' => $total]) }}</p>
    @endif

    <x-ui.modal name="knowledge-form" size="lg" :title="$editingId ? __('Edit document') : __('Add document')" :description="__('A new or changed document is a draft until it is approved.')">
        <form wire:submit="save" id="knowledge-form" class="space-y-4">
            <x-ui.input :label="__('Title')" wire:model="form.title" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.select :label="__('Area')" wire:model="form.category" :options="$categories" />
                <x-ui.select :label="__('Who may read it')" wire:model="form.audience" :options="$audiences" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input :label="__('Short summary')" wire:model="form.summary" optional />
                <x-ui.input :label="__('Effective from')" type="date" wire:model="form.effective_from" optional />
            </div>
            <x-ui.textarea :label="__('Text')" wire:model="form.body" rows="10" :hint="__('Start each section with a heading line, e.g. “# Minimum attendance”. Leave empty when uploading a PDF.')" optional />
            <x-ui.file-upload :label="$hasFile ? __('Replace the PDF') : __('Or upload a typed PDF')" wire:model="pdf" accept=".pdf" :max-kb="20480" optional />
            @if ($formError)<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'knowledge-form')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="knowledge-form" loading="save">{{ __('Save draft') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
