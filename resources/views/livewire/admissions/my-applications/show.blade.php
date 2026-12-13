@php($status = $application['status'])
<div>
    @if (collect($checks)->contains('status', 'reading'))<div wire:poll.4s="pollChecks" class="hidden"></div>@endif
    <x-ui.page-header :title="$application['seat']['programme']['name'] ?? __('Application')" :description="$application['cycle']['name'].' · '.($quotas[$application['seat']['quota']] ?? $application['seat']['quota'])" :back="route('my-applications.index')" :back-label="__('My applications')">
        <x-slot:meta>
            <x-ui.status-badge :status="$status" :label="$application['status_label']" />
            @if ($application['application_no'])<span class="font-mono text-xs text-ink-muted">{{ $application['application_no'] }}</span>@endif
        </x-slot:meta>
        <x-slot:actions>
            @if ($application['offer_letter'] ?? false)
                <x-ui.button variant="secondary" icon="download" :href="route('documents.pdf', ['offer-letter', $application['id']])">{{ __('Offer letter') }}</x-ui.button>
            @endif
            @if ($status === 'offer_accepted')
                <x-ui.button icon="credit-card" wire:click="openPayment">{{ __('Pay admission fee') }}</x-ui.button>
            @endif
            @if ($status === 'offered')
                <x-ui.button icon="circle-check" wire:click="acceptOffer" wire:confirm="{{ __('Accept this offer of admission?') }}" loading="acceptOffer">{{ __('Accept offer') }}</x-ui.button>
            @endif
            @unless (in_array($status, ['admitted', 'withdrawn', 'rejected', 'ineligible', 'expired'], true))
                <x-ui.button variant="ghost" x-on:click="$dispatch('open-dialog', 'withdraw-application')">{{ $status === 'offered' ? __('Decline') : __('Withdraw') }}</x-ui.button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    @if ($application['remarks'])
        <x-ui.alert class="mb-6" :tone="in_array($status, ['rejected', 'ineligible'], true) ? 'danger' : 'warning'" :title="$status === 'correction_requested' ? __('Please correct your application') : null">{{ $application['remarks'] }}</x-ui.alert>
    @endif
    @if ($status === 'offered')
        <x-ui.alert class="mb-6" tone="success" :title="__('You have been offered a seat')">{{ __('Accept before :date. Admission fee: ₹:fee.', ['date' => \App\Support\Format::date($application['offer_expires_at']), 'fee' => \App\Support\Format::number($application['seat']['admission_fee'])]) }}</x-ui.alert>
    @elseif ($status === 'offer_accepted')
        <x-ui.alert class="mb-6" tone="info">{{ __('Offer accepted. Pay the admission fee of ₹:fee online (or at the office) to complete your admission.', ['fee' => \App\Support\Format::number($application['seat']['admission_fee'])]) }}</x-ui.alert>
    @elseif ($status === 'admitted')
        <x-ui.alert class="mb-6" tone="success" :title="__('Welcome!')">{{ __('You are admitted. Your register number is :no.', ['no' => $application['register_no']]) }}</x-ui.alert>
    @endif

    @if ($application['can_edit'])
        <form wire:submit="save" class="space-y-6">
            <x-ui.card :title="__('Personal details')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input :label="__('Full name (as on marks card)')" wire:model="form.personal.full_name" required class="sm:col-span-2" />
                    <x-ui.date-picker :label="__('Date of birth')" wire:model="form.personal.date_of_birth" />
                    <x-ui.select :label="__('Gender')" wire:model="form.personal.gender" :options="['female' => __('Female'), 'male' => __('Male'), 'other' => __('Other'), 'prefer_not_to_say' => __('Prefer not to say')]" :placeholder="__('Choose')" />
                    <x-ui.select :label="__('Category')" wire:model="form.category" :options="$categories" :placeholder="__('Choose')" :hint="__('Upload the category certificate if you claim a reserved category.')" />
                    <x-ui.textarea :label="__('Address')" wire:model="form.personal.address" rows="2" optional class="sm:col-span-2" />
                    <x-ui.input :label="__('Parent / guardian name')" wire:model="form.guardian.name" optional />
                    <x-ui.input :label="__('Parent / guardian phone')" type="tel" wire:model="form.guardian.phone" optional />
                </div>
            </x-ui.card>

            @if ($qualifications !== [])
                <x-ui.card :title="__('Previous education')" :description="__('Enter each qualification exactly as printed on its marks card, then upload that marks card below. Your details are checked against the uploaded card.')">
                    <div class="space-y-6">
                        @foreach ($qualifications as $q)
                            <section wire:key="edu-{{ $q['level'] }}" class="border-t border-line pt-5 first:border-t-0 first:pt-0">
                                <div class="mb-3 flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-semibold text-ink">{{ $q['label'] }}</h3>
                                    <x-ui.badge size="sm" :tone="$q['required'] ? 'primary' : 'neutral'">{{ $q['required'] ? __('Required') : __('If you have it') }}</x-ui.badge>
                                    <span class="flex items-center gap-1 text-xs text-ink-muted"><x-ui.icon name="paperclip" class="size-3.5" />{{ __('Upload: :d', ['d' => $q['document_label']]) }}</span>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <x-ui.input :label="$qualificationFields['board'] ?? __('Board / university')" wire:model="form.academic.education.{{ $q['level'] }}.board" :optional="! in_array('board', $q['fields'], true)" />
                                    <x-ui.input :label="$qualificationFields['institution'] ?? __('School / college')" wire:model="form.academic.education.{{ $q['level'] }}.institution" :optional="! in_array('institution', $q['fields'], true)" />
                                    <x-ui.input :label="$qualificationFields['register_number'] ?? __('Register number')" wire:model="form.academic.education.{{ $q['level'] }}.register_number" :optional="! in_array('register_number', $q['fields'], true)" />
                                    <x-ui.input type="number" min="1970" :label="$qualificationFields['year_of_passing'] ?? __('Year of passing')" wire:model="form.academic.education.{{ $q['level'] }}.year_of_passing" :optional="! in_array('year_of_passing', $q['fields'], true)" />
                                    <x-ui.select :label="__('Marks given as')" wire:model="form.academic.education.{{ $q['level'] }}.score_type" :options="$scoreTypes" />
                                    <x-ui.input :label="__('Marks')" wire:model="form.academic.education.{{ $q['level'] }}.score" :optional="! in_array('score', $q['fields'], true)" :hint="__('e.g. 86.4 for a percentage, 8.2 for CGPA, A+ for a grade')" />
                                </div>
                            </section>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Academic record')">
                <div class="grid gap-4 sm:grid-cols-3">
                    @if ($qualifications !== [])
                        <x-ui.input :label="__('Qualifying exam %')" type="number" min="0" max="100" step="0.01" wire:model="form.academic.percentage" optional :hint="__('Leave empty to use the percentage of your highest qualification above.').($application['seat']['min_percentage'] ? ' '.__('Minimum :p%', ['p' => $application['seat']['min_percentage']]) : '')" />
                    @else
                        <x-ui.input :label="__('Qualifying exam %')" type="number" min="0" max="100" step="0.01" wire:model="form.academic.percentage" required :hint="$application['seat']['min_percentage'] ? __('Minimum :p%', ['p' => $application['seat']['min_percentage']]) : null" />
                        <x-ui.input :label="__('Board / university')" wire:model="form.academic.board" />
                        <x-ui.input :label="__('Year of passing')" type="number" wire:model="form.academic.year_of_passing" />
                    @endif
                    <x-ui.input :label="__('Entrance exam')" wire:model="form.entrance.exam" optional :hint="__('e.g. KCET, COMEDK')" />
                    <x-ui.input :label="__('Rank')" type="number" min="1" wire:model="form.entrance.rank" optional />
                    <x-ui.input :label="__('Allotment number')" wire:model="form.entrance.allotment_no" optional />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Documents')" :description="__('PDF, JPG or PNG up to 5 MB each.')" :padding="false">
                @forelse ($application['required_documents'] as $type)
                    @php($document = $uploaded->get($type))
                    <div wire:key="up-{{ $type }}" class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3 last:border-0">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-ink">{{ $documentLabels[$type]['label'] ?? \App\Support\Format::label($type) }}</p>
                            @isset($documentLabels[$type])<p class="text-xs text-ink-muted">{{ __('For your :q details above', ['q' => $documentLabels[$type]['for']]) }}</p>@endisset
                            @if ($document)
                                <a href="{{ route('files.download', $document['file_id']) }}" target="_blank" rel="noopener" class="text-xs text-primary-ink hover:underline">{{ $document['file_name'] }}</a>
                                @if ($document['remarks'])<p class="text-xs text-danger">{{ $document['remarks'] }}</p>@endif
                            @endif
                            @error('uploads.'.$type)<p class="text-xs text-danger">{{ $message }}</p>@enderror
                            @if (($checks[$type]['status'] ?? null) === 'reading')
                                <p class="mt-1 flex items-center gap-1 text-xs text-ink-muted" role="status"><x-ui.spinner class="size-3" />{{ __('Checking your document…') }}</p>
                            @elseif (($checks[$type]['status'] ?? null) === 'wrong_document' || ($checks[$type]['status'] ?? null) === 'unreadable')
                                <p class="mt-1 flex items-start gap-1 text-xs text-danger" role="alert"><x-ui.icon name="triangle-alert" class="mt-px size-3.5 shrink-0" />{{ $checks[$type]['message'] }}</p>
                            @elseif (($checks[$type]['status'] ?? null) === 'checked')
                                <p class="mt-1 flex items-center gap-1 text-xs text-success"><x-ui.icon name="circle-check" class="size-3.5" />{{ $checks[$type]['mismatches'] > 0 ? __('Looks like the right document; :n detail(s) differ from your form. Please check them.', ['n' => $checks[$type]['mismatches']]) : __('Looks like the right document.') }}</p>
                            @endif
                        </div>
                        @if ($document)<x-ui.status-badge :status="$document['status']" size="sm" />@endif
                        <label class="cursor-pointer">
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-line px-3 py-1.5 text-sm font-medium text-ink hover:bg-surface-muted">
                                <x-ui.icon name="upload" />
                                <span wire:loading.remove wire:target="uploads.{{ $type }}">{{ $document ? __('Replace') : __('Upload') }}</span>
                                <span wire:loading wire:target="uploads.{{ $type }}">{{ __('Uploading…') }}</span>
                            </span>
                            <input type="file" class="sr-only" accept=".pdf,image/jpeg,image/png" wire:model="uploads.{{ $type }}">
                        </label>
                    </div>
                @empty
                    <p class="px-5 py-4 text-sm text-ink-muted">{{ __('No documents are needed for this cycle.') }}</p>
                @endforelse
            </x-ui.card>

            @if ($this->errorFrom('save'))<x-ui.alert tone="danger">{{ $formError }}</x-ui.alert>@endif

            <div class="flex flex-wrap justify-end gap-2">
                <x-ui.button type="submit" variant="secondary" loading="save">{{ __('Save draft') }}</x-ui.button>
                <x-ui.button x-on:click="$dispatch('open-dialog', 'submit-application')">{{ __('Submit application') }}</x-ui.button>
            </div>
        </form>

        <x-ui.confirm-dialog name="submit-application" tone="primary" :title="__('Submit your application?')" :confirm-label="__('Submit')" action="submit">
            {{ __('You cannot change it after submitting, unless the admissions office asks for corrections.') }}
        </x-ui.confirm-dialog>
    @else
        <x-admissions.application-details :application="$application" :quotas="$quotas" :categories="$categories" />
    @endif

    <x-ui.confirm-dialog name="withdraw-application" :title="$status === 'offered' ? __('Decline this offer?') : __('Withdraw your application?')" :confirm-label="$status === 'offered' ? __('Decline') : __('Withdraw')" action="withdraw">
        {{ __('This cannot be undone. Any seat held for you is released.') }}
        <x-slot:fields><div class="mt-4"><x-ui.input :label="__('Reason')" wire:model="reason" optional /></div></x-slot:fields>
    </x-ui.confirm-dialog>
    @if ($status === 'offer_accepted')
    <x-ui.modal name="pay-admission-fee" :title="__('Pay admission fee')" size="md">
        <div class="mb-4 flex items-center justify-between border-b border-line pb-3">
            <p class="text-xs uppercase tracking-wide text-ink-subtle">{{ __('CampusPay (demo gateway)') }}</p>
            <p class="text-2xl font-semibold text-ink">₹{{ \App\Support\Format::number($application['seat']['admission_fee']) }}</p>
        </div>
        <div class="mb-4 grid grid-cols-3 gap-2">
            @foreach (['upi' => ['UPI', 'smartphone'], 'card' => [__('Card'), 'credit-card'], 'netbanking' => [__('Net banking'), 'landmark']] as $value => [$label, $icon])
                <button type="button" wire:key="apm-{{ $value }}" wire:click="$set('payMethod', '{{ $value }}')" @class(['flex flex-col items-center gap-1 rounded-lg border px-3 py-3 text-sm transition', 'border-primary bg-primary-soft text-primary-ink' => $payMethod === $value, 'border-line hover:border-primary/50' => $payMethod !== $value])>
                    <x-ui.icon :name="$icon" class="size-5" />{{ $label }}
                </button>
            @endforeach
        </div>
        <x-ui.alert tone="info" class="mb-4">{{ __('Simulated gateway for the demo: no money moves. Choose the result you want to see. Success confirms your admission and gives you your register number.') }}</x-ui.alert>
        @if ($this->errorFrom('pay'))<x-ui.alert tone="danger" class="mb-4">{{ $formError }}</x-ui.alert>@endif
        <div class="grid grid-cols-2 gap-3">
            <x-ui.button variant="secondary" icon="x" wire:click="pay('failure')" loading="pay">{{ __('Simulate failure') }}</x-ui.button>
            <x-ui.button icon="check" wire:click="pay('success')" loading="pay">{{ __('Simulate success') }}</x-ui.button>
        </div>
    </x-ui.modal>
    @endif
</div>
