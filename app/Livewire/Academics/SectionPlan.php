<?php

namespace App\Livewire\Academics;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The HOD splits a batch's students into sections of a maximum strength, and each section into 1–4 lab batches,
 * then moves students by hand.
 */
#[Layout('layouts::app')]
#[Title('Sections & lab batches')]
class SectionPlan extends Component
{
    use InteractsWithApi;

    #[Url(as: 'batch', except: '')]
    public string $batch = '';

    #[Url(as: 'term', except: '')]
    public string $term = '';

    /** Section whose lab batches are open. */
    #[Url(as: 'section', except: '')]
    public string $section = '';

    public string $maxStrength = '';

    /** @var array<int, string> selected student ids (checkbox arrays can have gaps) */
    public array $selected = [];

    public string $moveTo = '';

    /** @var array{mode: string, batch_count: string, max_per_batch: string} */
    public array $labForm = ['mode' => 'count', 'batch_count' => '2', 'max_per_batch' => ''];

    /** @var array<int, string> selected students in the lab batch panel */
    public array $selectedForBatch = [];

    public string $moveToBatch = '';

    public function updatedBatch(): void
    {
        $this->reset('section', 'selected', 'moveTo', 'selectedForBatch', 'moveToBatch');
    }

    public function updatedTerm(): void
    {
        $this->reset('section', 'selectedForBatch', 'moveToBatch');
    }

    public function distribute(): void
    {
        $this->validate(['maxStrength' => 'required|integer|min:1|max:500'], [], ['maxStrength' => __('maximum students per section')]);

        $this->callApi(
            fn () => $this->api()->post('batches/'.$this->batch.'/section-plan/distribute', ['max_strength' => (int) $this->maxStrength, 'term_id' => $this->termId()]),
            fieldMap: ['max_strength' => 'maxStrength'],
            onSuccess: function ($response): void {
                $this->selected = [];
                $this->toast('success', (string) $response->data('message'));
            },
        );
    }

    public function move(): void
    {
        $this->validate(['moveTo' => 'required|string', 'selected' => 'required|array|min:1'], [], ['moveTo' => __('section'), 'selected' => __('students')]);

        $this->callApi(
            fn () => $this->api()->post('sections/'.$this->moveTo.'/students', ['student_ids' => array_values($this->selected), 'term_id' => $this->termId()]),
            onSuccess: function ($response): void {
                $this->selected = [];
                $this->toast('success', (string) $response->data('message'));
            },
        );
    }

    public function openSection(string $sectionId): void
    {
        $this->section = $sectionId;
        $this->reset('selectedForBatch', 'moveToBatch');
        $this->resetErrorBag();
    }

    public function closeSection(): void
    {
        $this->reset('section', 'selectedForBatch', 'moveToBatch');
    }

    public function distributeLabBatches(): void
    {
        $byCount = $this->labForm['mode'] === 'count';
        $this->validate($byCount
            ? ['labForm.batch_count' => 'required|integer|min:1|max:4']
            : ['labForm.max_per_batch' => 'required|integer|min:1|max:200'], [], ['labForm.batch_count' => __('number of batches'), 'labForm.max_per_batch' => __('students per batch')]);

        $this->callApi(
            fn () => $this->api()->post('sections/'.$this->section.'/lab-batches/distribute', [
                'term_id' => $this->termId(),
                ...($byCount ? ['batch_count' => (int) $this->labForm['batch_count']] : ['max_per_batch' => (int) $this->labForm['max_per_batch']]),
            ]),
            fieldMap: ['batch_count' => 'labForm.batch_count', 'max_per_batch' => 'labForm.max_per_batch'],
            onSuccess: function (): void {
                $this->selectedForBatch = [];
                $this->toast('success', __('Lab batches created'));
            },
        );
    }

    public function moveToLabBatch(): void
    {
        $this->validate(['moveToBatch' => 'required|string', 'selectedForBatch' => 'required|array|min:1'], [], ['moveToBatch' => __('lab batch'), 'selectedForBatch' => __('students')]);

        $this->callApi(
            fn () => $this->api()->post('lab-batches/'.$this->moveToBatch.'/students', ['student_ids' => array_values($this->selectedForBatch)]),
            onSuccess: function ($response): void {
                $this->selectedForBatch = [];
                $this->toast('success', (string) $response->data('message'));
            },
        );
    }

    private function termId(): string
    {
        return $this->term !== '' ? $this->term : (string) array_key_first(app(Lookups::class)->terms());
    }

    public function render(): View
    {
        $lookups = app(Lookups::class);
        $plan = $this->batch !== '' ? (array) $this->api()->withoutCache(fn () => $this->api()->get('batches/'.$this->batch.'/section-plan', ['term_id' => $this->termId()]))->data() : [];
        $labs = $this->section !== '' && $plan !== [] ? (array) $this->api()->withoutCache(fn () => $this->api()->get('sections/'.$this->section.'/lab-batches', ['term_id' => $this->termId()]))->data() : [];

        return view('livewire.academics.section-plan', [
            'batches' => $lookups->batches(),
            'terms' => $lookups->terms(),
            'plan' => $plan,
            'sectionOptions' => collect($plan['sections'] ?? [])->mapWithKeys(fn (array $s): array => [$s['id'] => __('Section :name', ['name' => $s['name']]).' ('.$s['students'].($s['capacity'] ? '/'.$s['capacity'] : '').')'])->all(),
            'labs' => $labs,
            'labOptions' => collect($labs['batches'] ?? [])->mapWithKeys(fn (array $b): array => [$b['id'] => $b['name'].' ('.count($b['students']).($b['capacity'] ? '/'.$b['capacity'] : '').')'])->all(),
            'labStudents' => collect($labs['batches'] ?? [])->flatMap(fn (array $b) => collect($b['students'])->map(fn (array $s): array => [...$s, 'batch' => $b['name']]))
                ->concat(collect($labs['unassigned'] ?? [])->map(fn (array $s): array => [...$s, 'batch' => null]))->sortBy('register_no')->values()->all(),
            'canManage' => $this->can('academics.allocations.manage'),
        ]);
    }
}
