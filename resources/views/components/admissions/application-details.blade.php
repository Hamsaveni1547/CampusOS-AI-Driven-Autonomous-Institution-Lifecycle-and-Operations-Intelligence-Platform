{{--
    Read-only application details shared by the admissions desk and the applicant.
    <x-admissions.application-details :application="$application" :quotas="$quotas" :categories="$categories" />
    Slot "documentActions" receives nothing; use the $document variable inside with @scope-like loops in the caller instead.
--}}
@props(['application', 'quotas' => [], 'categories' => [], 'reviewable' => false, 'aiRead' => false, 'aiStates' => []])
@php
    $personal = $application['personal'] ?? [];
    $guardian = $application['guardian'] ?? [];
    $academic = $application['academic'] ?? [];
    $entrance = $application['entrance'] ?? [];
    $uploaded = collect($application['documents'] ?? [])->keyBy('document_type');
    $education = (array) ($academic['education'] ?? []);
    $qualifications = (array) ($application['qualifications'] ?? []);
    $documentLabels = collect($qualifications)->pluck('document_label', 'document')->all();
    $scoreLabels = ['percentage' => '%', 'cgpa' => ' CGPA', 'grade' => ''];
@endphp
<div class="space-y-6">
    <x-ui.card :title="__('Programme')">
        <x-ui.description-list :items="[
            __('Programme') => $application['seat']['programme']['name'] ?? null,
            __('Quota') => $quotas[$application['seat']['quota']] ?? \App\Support\Format::label($application['seat']['quota']),
            __('Category') => $application['category'] ? ($categories[$application['category']] ?? $application['category']) : null,
            __('Cycle') => $application['cycle']['name'],
        ]" />
    </x-ui.card>

    <x-ui.card :title="__('Applicant')">
        <x-ui.description-list :items="[
            __('Name') => $personal['full_name'] ?? $application['applicant']['name'],
            __('Email') => $application['applicant']['email'],
            __('Mobile') => $application['applicant']['mobile'],
            __('Date of birth') => isset($personal['date_of_birth']) ? \App\Support\Format::date($personal['date_of_birth']) : null,
            __('Gender') => isset($personal['gender']) ? \App\Support\Format::label($personal['gender']) : null,
            __('Address') => $personal['address'] ?? null,
            __('Parent / guardian') => trim(($guardian['name'] ?? '').' '.($guardian['phone'] ?? '')) ?: null,
        ]" />
    </x-ui.card>

    @if ($qualifications !== [])
        <x-ui.card :title="__('Previous education')" :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-surface-muted text-left text-xs text-ink-muted">
                        <tr><th class="px-4 py-2">{{ __('Qualification') }}</th><th class="px-4 py-2">{{ __('Board / university') }}</th><th class="px-4 py-2">{{ __('School / college') }}</th><th class="px-4 py-2">{{ __('Register number') }}</th><th class="px-4 py-2">{{ __('Year') }}</th><th class="px-4 py-2">{{ __('Marks') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($qualifications as $q)
                            @php($e = (array) ($education[$q['level']] ?? []))
                            <tr wire:key="ed-{{ $q['level'] }}" class="border-t border-line">
                                <td class="px-4 py-2 font-medium text-ink">{{ $q['label'] }}@unless ($q['required'])<span class="block text-xs font-normal text-ink-muted">{{ __('optional') }}</span>@endunless</td>
                                <td class="px-4 py-2">{{ $e['board'] ?? '—' }}</td>
                                <td class="px-4 py-2">{{ $e['institution'] ?? '—' }}</td>
                                <td class="px-4 py-2 tabular">{{ $e['register_number'] ?? '—' }}</td>
                                <td class="px-4 py-2 tabular">{{ $e['year_of_passing'] ?? '—' }}</td>
                                <td class="px-4 py-2 tabular">{{ isset($e['score']) ? $e['score'].($scoreLabels[$e['score_type'] ?? 'percentage'] ?? '') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    <x-ui.card :title="__('Academic record')">
        <x-ui.description-list :items="[
            __('Qualifying exam %') => $application['qualifying_percentage'],
            __('Board / university') => $academic['board'] ?? null,
            __('Year of passing') => $academic['year_of_passing'] ?? null,
            __('Entrance exam') => $entrance['exam'] ?? null,
            __('Rank') => $entrance['rank'] ?? null,
            __('Allotment number') => $entrance['allotment_no'] ?? null,
        ]" />
    </x-ui.card>

    <x-ui.card :title="__('Documents')" :padding="false">
        @forelse (collect($application['required_documents'] ?? [])->merge($uploaded->keys())->unique() as $type)
            @php($document = $uploaded->get($type))
            <div wire:key="doc-{{ $type }}" class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3 last:border-0">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">{{ $documentLabels[$type] ?? \App\Support\Format::label($type) }}</p>
                    @if ($document)
                        <a href="{{ route('files.download', $document['file_id']) }}" target="_blank" rel="noopener" class="text-xs text-primary-ink hover:underline">{{ $document['file_name'] }}</a>
                        @if ($document['remarks'])<p class="text-xs text-danger">{{ $document['remarks'] }}</p>@endif
                    @else
                        <p class="text-xs text-ink-muted">{{ __('Not uploaded') }}</p>
                    @endif
                </div>
                @if ($document)<x-ui.status-badge :status="$document['status']" size="sm" />@endif
                @if ($reviewable && $aiRead && $document)
                    @php($ai = $aiStates[$document['id']] ?? ['status' => 'none'])
                    @if ($ai['status'] === 'reading')
                        <x-ai.button icon="loader-circle" disabled>{{ __('Reading…') }}</x-ai.button>
                    @elseif ($ai['status'] === 'failed' && ($ai['retry_after'] ?? 0) > 0)
                        <span class="max-w-56 text-xs text-warning" role="status">{{ $ai['message'] }}</span>
                    @else
                        <x-ai.button wire:click="readDocument('{{ $document['id'] }}')" loading="readDocument('{{ $document['id'] }}')">{{ $ai['status'] === 'done' ? __('View AI reading') : __('Read with AI') }}</x-ai.button>
                    @endif
                @endif
                @if ($reviewable && $document && $document['status'] !== 'verified')
                    <x-ui.button size="sm" variant="secondary" icon="check" wire:click="reviewDocument('{{ $document['id'] }}', true)">{{ __('Verify') }}</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" icon="x" wire:click="askRejectDocument('{{ $document['id'] }}')">{{ __('Reject') }}</x-ui.button>
                @endif
                {{ $slot }}
            </div>
        @empty
            <x-ui.empty-state compact icon="file-text" :title="__('No documents required')" />
        @endforelse
    </x-ui.card>

    <x-ui.card :title="__('History')">
        <x-ui.timeline :items="collect($application['history'] ?? [])->reverse()->map(fn ($entry) => [
            'title' => \App\Support\Format::label($entry['to']),
            'description' => trim(($entry['remarks'] ?? '').(isset($entry['by']) ? ' · '.__('by :name', ['name' => $entry['by']]) : ''), ' ·'),
            'time' => $entry['at'],
            'icon' => 'circle-check',
            'tone' => in_array($entry['to'], ['rejected', 'ineligible', 'expired', 'withdrawn'], true) ? 'danger' : 'neutral',
        ])->values()->all()" />
    </x-ui.card>
</div>
