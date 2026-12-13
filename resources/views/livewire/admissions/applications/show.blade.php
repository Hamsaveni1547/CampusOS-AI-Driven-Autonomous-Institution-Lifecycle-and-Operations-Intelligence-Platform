@php($decisions = [
    'request-correction' => ['title' => __('Ask for corrections'), 'label' => __('Send to applicant'), 'hint' => __('Tell the applicant what to fix. They can edit and resubmit.'), 'required' => true],
    'reject' => ['title' => __('Reject application'), 'label' => __('Reject'), 'hint' => __('The applicant sees this reason.'), 'required' => true],
    'approve' => ['title' => __('Approve for management quota'), 'label' => __('Approve'), 'hint' => __('An offer can be made after approval.'), 'required' => false],
])
<div>
    <x-ui.page-header :title="$application['applicant']['name']" :description="($application['application_no'] ?? __('Draft')).' · '.($application['seat']['programme']['name'] ?? '')" :back="route('applications.index')" :back-label="__('Applications')">
        <x-slot:meta>
            <x-ui.status-badge :status="$application['status']" :label="$application['status_label']" />
            @if ($application['register_no'])<x-ui.badge tone="success">{{ $application['register_no'] }}</x-ui.badge>@endif
        </x-slot:meta>
        <x-slot:actions>
            @if ($application['offer_letter'] ?? false)
                <x-ui.button variant="secondary" icon="download" :href="route('documents.pdf', ['offer-letter', $application['id']])">{{ __('Offer letter') }}</x-ui.button>
            @endif
            @if ($can['complete'])<x-ui.button icon="circle-check" wire:click="completeVerification" loading="completeVerification">{{ __('Complete verification') }}</x-ui.button>@endif
            @if ($can['approve'])<x-ui.button icon="shield-check" wire:click="openDecision('approve')">{{ __('Approve') }}</x-ui.button>@endif
            @if ($can['offer'])<x-ui.button icon="send" wire:click="offer" wire:confirm="{{ __('Offer a seat to this applicant?') }}" loading="offer">{{ __('Offer seat') }}</x-ui.button>@endif
            @if ($can['confirm'])<x-ui.button icon="graduation-cap" wire:click="openConfirm">{{ __('Confirm admission') }}</x-ui.button>@endif
            @if ($can['correction'] || $can['reject'])
                <x-ui.dropdown>
                    <x-slot:trigger><x-ui.button variant="secondary" icon-right="chevron-down">{{ __('More') }}</x-ui.button></x-slot:trigger>
                    @if ($can['correction'])<x-ui.dropdown-item icon="pencil" wire:click="openDecision('request-correction')">{{ __('Ask for corrections') }}</x-ui.dropdown-item>@endif
                    @if ($can['reject'])<x-ui.dropdown-item icon="ban" tone="danger" wire:click="openDecision('reject')">{{ __('Reject') }}</x-ui.dropdown-item>@endif
                </x-ui.dropdown>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($application['remarks'])
        <x-ui.alert class="mb-6" :tone="in_array($application['status'], ['rejected', 'ineligible'], true) ? 'danger' : 'info'">{{ $application['remarks'] }}</x-ui.alert>
    @endif
    @if ($application['status'] === 'offered' && $application['offer_expires_at'])
        <x-ui.alert class="mb-6" tone="info">{{ __('Waiting for the applicant to accept. The offer expires :date.', ['date' => \App\Support\Format::date($application['offer_expires_at'])]) }}</x-ui.alert>
    @endif
    @if ($application['status'] === 'admitted')
        <x-ui.alert class="mb-6" tone="success">{{ __('Admitted on :date. Fee ₹:amount, receipt :ref.', ['date' => \App\Support\Format::date($application['admitted_at']), 'amount' => \App\Support\Format::number($application['fee_amount']), 'ref' => $application['fee_reference']]) }}</x-ui.alert>
    @endif

    <x-admissions.application-details :application="$application" :quotas="$quotas" :categories="$categories" :reviewable="$can['verify']" :ai-read="$aiRead" :ai-states="$ai" />
    @if (collect($ai)->contains('status', 'reading'))<div wire:poll.4s="pollAi" class="hidden"></div>@endif

    <x-ui.modal name="ai-document" :title="__('AI reading')" :description="__('What the document says compared with the form. Always look at the document before deciding.')" size="lg">
        @if ($aiCheck)
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <x-ui.badge>{{ __('Looks like: :k', ['k' => $aiCheck['kind_label'] ?? \App\Support\Format::label($aiCheck['kind'])]) }}@isset($aiCheck['confidence']) · {{ (int) round($aiCheck['confidence'] * 100) }}%@endisset</x-ui.badge>
                @if ($aiCheck['qualification'] ?? null)<x-ui.badge tone="info">{{ __('Compared with the :q details', ['q' => $aiCheck['qualification']]) }}</x-ui.badge>@endif
                @if (! $aiCheck['legible'])<x-ui.badge tone="warning">{{ __('Hard to read') }}</x-ui.badge>@endif
                @if (($aiCheck['status'] ?? null) === 'wrong_document')
                    <x-ui.badge tone="danger">{{ __('Wrong document') }}</x-ui.badge>
                @elseif ($aiCheck['mismatches'] > 0)
                    <x-ui.badge tone="danger">{{ trans_choice(':n mismatch|:n mismatches', $aiCheck['mismatches'], ['n' => $aiCheck['mismatches']]) }}</x-ui.badge>
                @else
                    <x-ui.badge tone="success">{{ __('Matches the form') }}</x-ui.badge>
                @endif
            </div>
            @if ($aiCheck['message'] ?? null)
                <x-ui.alert class="mb-3" :tone="($aiCheck['status'] ?? '') === 'wrong_document' ? 'danger' : 'warning'">{{ $aiCheck['message'] }}</x-ui.alert>
            @endif
            @if ($aiCheck['fields'] !== [])
            @php($matched = collect($aiCheck['fields'])->where('match', true)->count())
            <p class="mb-2 text-xs text-ink-muted">{{ __(':m of :n checked fields match; :d differ.', ['m' => $matched, 'n' => collect($aiCheck['fields'])->whereNotNull('match')->count(), 'd' => $aiCheck['mismatches']]) }}</p>
            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-sm">
                    <thead class="bg-surface-muted text-left text-xs text-ink-muted">
                        <tr><th class="px-3 py-2">{{ __('Field') }}</th><th class="px-3 py-2">{{ ($aiCheck['qualification'] ?? null) ? __('Entered for :q', ['q' => $aiCheck['qualification']]) : __('Typed in form') }}</th><th class="px-3 py-2">{{ __('Read from document') }}</th><th class="px-3 py-2"><span class="sr-only">{{ __('Result') }}</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($aiCheck['fields'] as $row)
                            <tr wire:key="ai-f-{{ $row['field'] }}" @class(['border-t border-line', 'bg-rose-50 dark:bg-rose-950/30' => $row['match'] === false])>
                                <td class="px-3 py-2 font-medium text-ink">{{ __($row['label']) }}</td>
                                <td class="px-3 py-2 text-ink-muted">{{ $row['typed'] ?? '—' }}</td>
                                <td class="px-3 py-2 text-ink">{{ $row['read'] ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    @if ($row['match'] === true)<span class="inline-flex items-center gap-1 text-xs font-medium text-success"><x-ui.icon name="circle-check" class="size-3.5" />{{ __('Matches') }}</span>
                                    @elseif ($row['match'] === false)<span class="inline-flex items-center gap-1 text-xs font-medium text-danger"><x-ui.icon name="circle-x" class="size-3.5" />{{ __('Differs') }}</span>
                                    @else<span class="text-xs text-ink-subtle">{{ $row['typed'] === null ? __('Not entered') : __('Not on document') }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
            @if ($aiCheck['notes'])<p class="mt-3 text-sm text-ink-muted">{{ $aiCheck['notes'] }}</p>@endif
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'ai-document')">{{ __('Close') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    @foreach ($decisions as $action => $decision)
        <x-ui.modal wire:key="lp2-{{ $loop->index }}" :name="'decision-'.$action" :title="$decision['title']" size="sm">
            <form wire:submit="decide('{{ $action }}')" id="decision-{{ $action }}-form">
                <x-ui.textarea :label="__('Remarks')" wire:model="remarks" :hint="$decision['hint']" :required="$decision['required']" :optional="! $decision['required']" />
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'decision-{{ $action }}')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="decision-{{ $action }}-form" loading="decide" :variant="$action === 'reject' ? 'danger' : 'primary'">{{ $decision['label'] }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endforeach

    <x-ui.modal name="reject-document" :title="__('Reject document')" size="sm">
        <form wire:submit="rejectDocument" id="reject-document-form">
            <x-ui.input :label="__('Reason')" wire:model="remarks" required :hint="__('e.g. Blurred scan, wrong document')" />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'reject-document')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="reject-document-form" variant="danger" loading="rejectDocument">{{ __('Reject') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="confirm-admission" :title="__('Confirm admission')" :description="__('Record the admission fee. The applicant becomes a student with a register number.')">
        <form wire:submit="confirm" id="confirm-admission-form" class="grid gap-4 sm:grid-cols-2">
            <x-ui.input :label="__('Fee received')" type="number" min="0" step="0.01" wire:model="fee.amount" prefix="₹" required />
            <x-ui.input :label="__('Receipt / reference')" wire:model="fee.reference" required />
        </form>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('close-dialog', 'confirm-admission')">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="confirm-admission-form" loading="confirm">{{ __('Confirm admission') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
