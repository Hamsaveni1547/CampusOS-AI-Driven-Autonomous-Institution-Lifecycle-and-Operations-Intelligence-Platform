<?php

namespace App\Livewire\Admissions\Cycles;

use App\Livewire\Concerns\InteractsWithApi;
use App\Livewire\Concerns\ManagesRecords;
use App\Livewire\Concerns\WithTable;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admission cycles: dates, fees, previous education asked for and required documents. Seats are set on the cycle page.
 */
#[Layout('layouts::app')]
#[Title('Admission cycles')]
class Index extends Component
{
    use InteractsWithApi, ManagesRecords, WithTable;

    protected function defaultFilters(): array
    {
        return ['status' => ''];
    }

    protected function recordsPath(): string
    {
        return 'admission-cycles';
    }

    protected function recordLabel(): string
    {
        return __('Admission cycle');
    }

    protected function emptyForm(): array
    {
        return ['academic_year_id' => '', 'name' => '', 'opens_on' => '', 'closes_on' => '', 'application_fee' => '0', 'offer_valid_days' => '7', 'required_documents' => '', 'instructions' => '', 'qualifications' => $this->qualificationForm([])];
    }

    /**
     * One row per qualification the college can ask for: asked or not, required or optional, and its mandatory fields.
     *
     * @param  list<array{level: string, required: bool, fields: list<string>}>  $saved
     * @return array<string, array{asked: bool, required: bool, fields: list<string>}>
     */
    private function qualificationForm(array $saved): array
    {
        $byLevel = collect($saved)->keyBy('level');
        $allFields = array_keys(app(Lookups::class)->admissionOptions('qualification_fields'));

        return collect(app(Lookups::class)->admissionOptions('qualification_levels'))
            ->map(fn (string $label, string $level) => [
                'asked' => $byLevel->has($level),
                'required' => (bool) ($byLevel[$level]['required'] ?? true),
                'fields' => array_values((array) ($byLevel[$level]['fields'] ?? $allFields)),
            ])->all();
    }

    protected function toForm(array $record): array
    {
        return [
            'academic_year_id' => (string) ($record['academic_year']['id'] ?? ''),
            'name' => $record['name'],
            'opens_on' => $record['opens_on'],
            'closes_on' => $record['closes_on'],
            'application_fee' => (string) $record['application_fee'],
            'offer_valid_days' => (string) $record['offer_valid_days'],
            // Only the extra documents: each qualification's marks card is added by the qualification itself.
            'required_documents' => implode(', ', $record['other_documents'] ?? $record['required_documents']),
            'instructions' => (string) $record['instructions'],
            'qualifications' => $this->qualificationForm((array) ($record['qualifications'] ?? [])),
        ];
    }

    protected function toPayload(): array
    {
        $data = $this->nullBlanks($this->form);
        $data['application_fee'] = (float) ($data['application_fee'] ?? 0);
        $data['offer_valid_days'] = (int) ($data['offer_valid_days'] ?? 7);
        $data['required_documents'] = collect(explode(',', (string) $this->form['required_documents']))
            ->map(fn (string $type) => str((string) $type)->trim()->snake()->value())
            ->filter()->unique()->values()->all();
        $data['qualifications'] = collect((array) $this->form['qualifications'])
            ->filter(fn (array $q) => (bool) $q['asked'])
            ->map(fn (array $q, string $level) => ['level' => $level, 'required' => (bool) $q['required'], 'fields' => array_values((array) $q['fields'])])
            ->values()->all();

        return $data;
    }

    protected function formRules(): array
    {
        return [
            'form.academic_year_id' => 'required|string',
            'form.name' => 'required|string|max:150',
            'form.opens_on' => 'required|date',
            'form.closes_on' => 'required|date|after_or_equal:form.opens_on',
            'form.application_fee' => 'nullable|numeric|min:0',
            'form.offer_valid_days' => 'nullable|integer|min:1|max:60',
        ];
    }

    public function render(): View
    {
        return view('livewire.admissions.cycles.index', [
            'cycles' => $this->api()->endpoint('admission-cycles')->all($this->activeFilters(null), memoize: false),
            'years' => $this->form !== [] ? app(Lookups::class)->academicYears() : [],
            'levels' => $this->form !== [] ? app(Lookups::class)->admissionOptions('qualification_levels') : [],
            'qualificationFields' => $this->form !== [] ? app(Lookups::class)->admissionOptions('qualification_fields') : [],
            'chips' => $this->filterChips(['status' => ['_name' => __('Status'), 'draft' => __('Draft'), 'open' => __('Open'), 'closed' => __('Closed')]]),
        ]);
    }
}
