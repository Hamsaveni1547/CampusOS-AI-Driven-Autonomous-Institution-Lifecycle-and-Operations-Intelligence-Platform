<?php

namespace App\Livewire\Admissions\MyApplications;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\AiFeatures;
use App\Support\Lookups;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The applicant's own application: fill the form, upload documents, submit, accept the offer.
 */
#[Layout('layouts::app')]
class Show extends Component
{
    use InteractsWithApi, WithFileUploads;

    #[Locked]
    public string $applicationId = '';

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<string, TemporaryUploadedFile|null> document type => upload */
    public array $uploads = [];

    /** @var array<string, array<string, mixed>> AI verdict per document type for uploads made on this visit */
    public array $checks = [];

    public string $reason = '';

    /** Payment method on the simulated gateway: upi|card|netbanking */
    public string $payMethod = 'upi';

    public function mount(string $application): void
    {
        $this->applicationId = $application;
        $this->fillForm($this->application());
    }

    /** @return array<string, mixed> */
    private function application(): array
    {
        return $this->api()->get('me/applications/'.$this->applicationId)->data();
    }

    /**
     * @param  array<string, mixed>  $application
     */
    private function fillForm(array $application): void
    {
        $this->form = [
            'category' => (string) $application['category'],
            'personal' => array_merge(['full_name' => $application['applicant']['name'], 'date_of_birth' => '', 'gender' => '', 'address' => ''], $application['personal']),
            'guardian' => array_merge(['name' => '', 'phone' => ''], $application['guardian']),
            'academic' => [
                ...array_merge(['percentage' => (string) $application['qualifying_percentage'], 'board' => '', 'year_of_passing' => ''], $application['academic']),
                // One block per qualification the cycle asks for (SSLC, PUC, degree).
                'education' => collect($application['qualifications'] ?? [])->mapWithKeys(fn (array $q) => [$q['level'] => array_merge(
                    ['board' => '', 'institution' => '', 'register_number' => '', 'year_of_passing' => '', 'score_type' => 'percentage', 'score' => ''],
                    array_map(fn ($v) => (string) $v, (array) ($application['academic']['education'][$q['level']] ?? [])),
                )])->all(),
            ],
            'entrance' => array_merge(['exam' => '', 'rank' => '', 'allotment_no' => ''], $application['entrance']),
        ];
    }

    /**
     * Form for the API: blanks dropped, numbers cast.
     *
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $clean = fn (array $section): array => array_filter($section, fn ($value) => $value !== '' && $value !== null);
        $academic = $clean(Arr::except($this->form['academic'], 'education'));
        $education = collect((array) ($this->form['academic']['education'] ?? []))
            ->map(fn (array $entry) => $clean($entry))
            ->map(fn (array $entry) => isset($entry['year_of_passing']) ? [...$entry, 'year_of_passing' => (int) $entry['year_of_passing']] : $entry)
            // A qualification with only its default score type is not entered yet.
            ->filter(fn (array $entry) => array_keys($entry) !== ['score_type'])
            ->all();

        if ($education !== []) {
            $academic['education'] = $education;
        }
        $entrance = $clean($this->form['entrance']);

        foreach (['percentage' => 'float', 'year_of_passing' => 'int'] as $key => $type) {
            if (isset($academic[$key])) {
                $academic[$key] = $type === 'float' ? (float) $academic[$key] : (int) $academic[$key];
            }
        }

        if (isset($entrance['rank'])) {
            $entrance['rank'] = (int) $entrance['rank'];
        }

        return [
            'category' => $this->form['category'] ?: null,
            'personal' => $clean($this->form['personal']),
            'guardian' => $clean($this->form['guardian']),
            'academic' => $academic,
            'entrance' => $entrance,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function fieldMap(): array
    {
        return collect(['personal', 'guardian', 'academic', 'entrance'])
            ->flatMap(fn (string $section) => collect(array_keys($this->form[$section]))->reject(fn ($key) => $key === 'education')->mapWithKeys(fn ($key) => [$section.'.'.$key => 'form.'.$section.'.'.$key]))
            ->put('category', 'form.category')
            ->all();
    }

    public function save(): bool
    {
        $this->validate([
            'form.personal.full_name' => 'required|string|max:150',
            'form.personal.date_of_birth' => 'nullable|date|before:-14 years',
            'form.academic.percentage' => 'nullable|numeric|min:0|max:100',
            'form.academic.year_of_passing' => 'nullable|integer|min:1980',
            'form.academic.education.*.year_of_passing' => 'nullable|integer|min:1970|max:'.(now()->year + 1),
            'form.academic.education.*.score' => 'nullable|string|max:10',
            'form.guardian.phone' => ['nullable', 'regex:/^\+?[0-9]{10,15}$/'],
            'form.entrance.rank' => 'nullable|integer|min:1',
        ]);

        $response = $this->callApi(fn () => $this->api()->put('me/applications/'.$this->applicationId, $this->payload()), fieldMap: $this->fieldMap());

        if ($response !== null) {
            $this->toast('success', __('Saved'));
        }

        return $response !== null;
    }

    public function updatedUploads(mixed $file, string $type): void
    {
        $this->validate(['uploads.'.$type => 'file|mimes:pdf,jpg,jpeg,png|max:5120']);

        $this->callApi(function () use ($file, $type) {
            $stored = $this->api()->upload($file, 'document');

            return $this->api()->post('me/applications/'.$this->applicationId.'/documents', ['document_type' => $type, 'file_id' => $stored['id']]);
        }, fieldMap: ['file_id' => 'uploads.'.$type, 'document_type' => 'uploads.'.$type], onSuccess: function ($response) use ($type): void {
            $this->toast('success', __('Document uploaded'));
            $this->checkUpload($type, $response);
        });

        $this->uploads[$type] = null;
    }

    /**
     * Ask the AI whether the upload is the document asked for. A wrong document is shown at once; the AI being off
     * or busy never blocks the upload.
     */
    private function checkUpload(string $type, mixed $response): void
    {
        if (! app(AiFeatures::class)->on('documents')) {
            return;
        }

        $document = collect((array) ($response->data('documents') ?? []))->firstWhere('document_type', $type);

        if ($document === null) {
            return;
        }

        $this->callApi(fn () => $this->api()->post('ai/me/applications/'.$this->applicationId.'/documents/'.$document['id'].'/check'), toastErrors: false, inline: false,
            onSuccess: fn ($response) => $this->useCheck($type, (string) $document['id'], (array) $response->data()));
    }

    /**
     * Polled every few seconds while an uploaded document is being checked.
     */
    public function pollChecks(): void
    {
        foreach ($this->checks as $type => $check) {
            if (($check['status'] ?? null) === 'reading') {
                $this->callApi(fn () => $this->api()->withoutCache(fn () => $this->api()->get('ai/me/applications/'.$this->applicationId.'/documents/'.$check['document_id'].'/check')), toastErrors: false, inline: false,
                    onSuccess: fn ($response) => $this->useCheck((string) $type, (string) $check['document_id'], (array) $response->data()));
            }
        }
    }

    /**
     * Keep the verdict to show under the document: reading, the AI's verdict when done, nothing when the AI failed.
     *
     * @param  array<string, mixed>  $state
     */
    private function useCheck(string $type, string $documentId, array $state): void
    {
        match ($state['status']) {
            'reading' => $this->checks[$type] = ['status' => 'reading', 'document_id' => $documentId],
            'done' => $this->checks[$type] = [...(array) $state['result'], 'document_id' => $documentId],
            default => $this->checks = array_diff_key($this->checks, [$type => true]),
        };
    }

    public function submit(): void
    {
        if (! $this->save()) {
            return;
        }

        $this->callApi(fn () => $this->api()->post('me/applications/'.$this->applicationId.'/submit'), onSuccess: function (): void {
            $this->dispatch('close-dialog', 'submit-application');
            $this->toast('success', __('Application submitted'), __('We will email you when it moves forward.'));
        });
    }

    public function acceptOffer(): void
    {
        $this->callApi(fn () => $this->api()->post('me/applications/'.$this->applicationId.'/accept-offer'), onSuccess: fn () => $this->toast('success', __('Offer accepted'), __('Pay the admission fee online or at the office to complete admission.')));
    }

    public function openPayment(): void
    {
        $this->formError = null;
        $this->dispatch('open-dialog', 'pay-admission-fee');
    }

    /**
     * Simulated gateway: success confirms the admission (register number, student login); failure changes nothing.
     */
    public function pay(string $outcome): void
    {
        $this->validate(['payMethod' => 'required|in:upi,card,netbanking']);

        $this->callApi(
            fn () => $this->api()->post('me/applications/'.$this->applicationId.'/pay', ['method' => $this->payMethod, 'outcome' => $outcome === 'success' ? 'success' : 'failure']),
            onSuccess: function (): void {
                $this->dispatch('close-dialog', 'pay-admission-fee');
                $this->toast('success', __('Admission confirmed'), __('Your account is now a student account.'));
            },
            toastErrors: false,
        );
    }

    public function withdraw(): void
    {
        $this->callApi(fn () => $this->api()->post('me/applications/'.$this->applicationId.'/withdraw', ['reason' => $this->reason ?: null]), onSuccess: function (): void {
            $this->dispatch('close-dialog', 'withdraw-application');
            $this->toast('success', __('Application withdrawn'));
        });
    }

    public function render(): View
    {
        $application = $this->application();
        $lookups = app(Lookups::class);

        return view('livewire.admissions.my-applications.show', [
            'application' => $application,
            'quotas' => $lookups->admissionOptions('quotas'),
            'categories' => $lookups->admissionOptions('categories'),
            'uploaded' => collect($application['documents'])->keyBy('document_type'),
            'qualifications' => (array) ($application['qualifications'] ?? []),
            'qualificationFields' => $lookups->admissionOptions('qualification_fields'),
            'scoreTypes' => $lookups->admissionOptions('score_types'),
            // What each document is for: the marks card of a qualification, or the admin's own list.
            'documentLabels' => collect($application['qualifications'] ?? [])->mapWithKeys(fn (array $q) => [$q['document'] => ['label' => $q['document_label'], 'for' => $q['label']]])->all(),
        ])->title($application['seat']['programme']['name'] ?? __('Application'));
    }
}
