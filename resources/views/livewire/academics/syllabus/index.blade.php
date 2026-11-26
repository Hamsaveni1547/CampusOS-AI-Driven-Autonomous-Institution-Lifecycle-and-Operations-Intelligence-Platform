<div>
    <x-ui.page-header :title="__('Syllabus')" :description="__('Official syllabus PDFs of each semester. Upload one and the subjects, modules, outcomes and CO–PO mapping are read for you to check and save.')">
        @if ($canUpload)
            <x-slot:actions><x-ui.button icon="upload" :href="route('syllabus.upload')" wire:navigate>{{ __('Upload syllabus') }}</x-ui.button></x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.table :empty="$documents === []">
        <x-slot:head>
            <x-ui.th>{{ __('Programme') }}</x-ui.th>
            <x-ui.th>{{ __('Semester') }}</x-ui.th>
            <x-ui.th>{{ __('Subjects') }}</x-ui.th>
            <x-ui.th>{{ __('Status') }}</x-ui.th>
        </x-slot:head>
        @foreach ($documents as $d)
            <x-ui.tr wire:key="sd-{{ $d['id'] }}">
                <x-ui.td primary>
                    <a href="{{ route('syllabus.show', $d['id']) }}" wire:navigate class="font-medium text-ink hover:underline">{{ $d['programme']['name'] }}</a>
                    <span class="block text-xs text-ink-muted">{{ $d['regulation'] }} · {{ $d['file']['name'] }}</span>
                </x-ui.td>
                <x-ui.td :label="__('Semester')">{{ __('Semester :n', ['n' => $d['semester']]) }}</x-ui.td>
                <x-ui.td :label="__('Subjects')">{{ $d['subjects'] ?: '—' }}</x-ui.td>
                <x-ui.td :label="__('Status')"><x-ui.status-badge :status="$d['status']" size="sm" /></x-ui.td>
            </x-ui.tr>
        @endforeach
        <x-slot:emptyState><x-ui.empty-state compact icon="file-text" :title="__('No syllabus uploaded yet')" :description="$canUpload ? __('Upload the official syllabus PDF of a semester.') : null" /></x-slot:emptyState>
    </x-ui.table>
</div>
