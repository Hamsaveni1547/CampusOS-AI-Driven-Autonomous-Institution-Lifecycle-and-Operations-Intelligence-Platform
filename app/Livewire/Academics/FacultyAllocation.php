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
 * Semester-wise faculty allocation: choose the academic year, term, course and semester; every subject of that
 * semester is listed with its sections (and lab batches) and the HOD allocates or replaces one teacher for each.
 */
#[Layout('layouts::app')]
#[Title('Faculty allocation')]
class FacultyAllocation extends Component
{
    use InteractsWithApi;

    #[Url(as: 'year', except: '')]
    public string $year = '';

    #[Url(as: 'term', except: '')]
    public string $term = '';

    #[Url(as: 'programme', except: '')]
    public string $programme = '';

    #[Url(as: 'semester', except: '')]
    public string $semester = '';

    /** @var array{class_id: string, lab_batch_id: string|null, allocation_id: string|null, component: string, subject: string, where: string, current: string|null} */
    public array $target = ['class_id' => '', 'lab_batch_id' => null, 'allocation_id' => null, 'component' => 'theory', 'subject' => '', 'where' => '', 'current' => null];

    /** @var array{employee_id: string, weekly_hours: int|string, override_reason: string} */
    public array $form = ['employee_id' => '', 'weekly_hours' => '', 'override_reason' => ''];

    /** @var array<string, mixed> */
    public array $workload = [];

    public function updatedYear(): void
    {
        $this->term = '';
    }

    /**
     * Allocate (no allocation yet) or replace (allocation_id given) the teacher of a section or lab batch.
     */
    public function open(string $classId, string $labBatchId = ''): void
    {
        $subject = collect($this->plan()['subjects'] ?? [])->first(fn (array $s) => collect($s['classes'])->contains('id', $classId));
        $class = $subject === null ? null : collect($subject['classes'])->firstWhere('id', $classId);

        if ($subject === null || $class === null) {
            return;
        }

        $lab = $subject['type'] === 'lab';
        $batch = $lab ? collect($class['lab_batches'])->first(fn (array $b) => (string) $b['id'] === $labBatchId) : null;
        $teacher = $lab ? ($batch['teacher'] ?? null) : ($class['teachers'][0] ?? null);
        $where = __('Section :s', ['s' => $class['section']['name']]).(($batch['name'] ?? null) ? ' · '.__('Batch :b', ['b' => $batch['name']]) : '');

        $this->target = [
            'class_id' => $classId, 'lab_batch_id' => $batch['id'] ?? null, 'allocation_id' => $teacher['allocation_id'] ?? null, 'component' => $lab ? 'lab' : 'theory',
            'subject' => $subject['code'].' · '.$subject['title'], 'where' => $where, 'current' => $teacher['employee']['name'] ?? null,
        ];
        $this->form = ['employee_id' => '', 'weekly_hours' => $teacher['weekly_hours'] ?? max($lab ? 2 : 1, (int) $subject['weekly_hours']), 'override_reason' => ''];
        $this->workload = [];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'allocation-form');
    }

    /**
     * Show the teacher's current load and what it becomes before confirming.
     */
    public function updatedForm(mixed $value, string $key): void
    {
        if (! in_array($key, ['employee_id', 'weekly_hours'], true)) {
            return;
        }

        $teacher = $this->form['employee_id'];
        $hours = max(0, min(30, (int) $this->form['weekly_hours']));
        $this->workload = $teacher === '' ? [] : (array) $this->api()->withoutCache(fn () => $this->api()->get('employees/'.$teacher.'/workload', ['term_id' => $this->term, 'add_hours' => $hours]))->data();
    }

    public function save(): void
    {
        $this->validate(['form.employee_id' => 'required|string', 'form.weekly_hours' => 'required|integer|min:1|max:30', 'form.override_reason' => 'nullable|string|max:500']);
        $reason = trim($this->form['override_reason']) ?: null;

        $response = $this->callApi(
            fn () => $this->target['allocation_id'] !== null
                ? $this->api()->put('faculty-allocations/'.$this->target['allocation_id'], array_filter(['employee_id' => $this->form['employee_id'], 'override_reason' => $reason]))
                : $this->api()->post('offering-sections/'.$this->target['class_id'].'/allocations', array_filter([
                    'employee_id' => $this->form['employee_id'], 'component' => $this->target['component'], 'weekly_hours' => (int) $this->form['weekly_hours'],
                    'lab_batch_id' => $this->target['lab_batch_id'], 'override_reason' => $reason,
                ], fn ($v) => $v !== null)),
            fieldMap: ['employee_id' => 'form.employee_id', 'weekly_hours' => 'form.weekly_hours', 'override_reason' => 'form.override_reason', 'lab_batch_id' => 'form.employee_id'],
        );

        if ($response !== null) {
            $this->dispatch('close-dialog', 'allocation-form');
            $warning = $response->data('warning');
            $title = $this->target['allocation_id'] !== null ? __('Teacher replaced') : __('Teacher allocated');
            $warning ? $this->toast('warning', $title, (string) $warning) : $this->toast('success', $title);
        }
    }

    public function remove(string $allocationId): void
    {
        $this->callApi(fn () => $this->api()->delete('faculty-allocations/'.$allocationId), onSuccess: fn () => $this->toast('success', __('Teacher removed')));
    }

    /**
     * @return array<string, mixed>|null the semester's subjects, sections and teachers (null until all four are chosen)
     */
    private function plan(): ?array
    {
        if ($this->term === '' || $this->programme === '' || $this->semester === '') {
            return null;
        }

        return (array) $this->api()->withoutCache(fn () => $this->api()->get('semester-allocations', ['term_id' => $this->term, 'programme_id' => $this->programme, 'semester' => (int) $this->semester]))->data();
    }

    public function render(): View
    {
        $lookups = app(Lookups::class);
        $terms = collect($this->api()->endpoint('terms')->all(memoize: true));

        if ($this->year === '') {
            $this->year = (string) ($terms->firstWhere('is_current', true)['academic_year']['id'] ?? '');
        }

        $yearTerms = $terms->filter(fn (array $t) => ($t['academic_year']['id'] ?? null) === $this->year);

        if ($this->term === '' && ($current = $yearTerms->firstWhere('is_current', true) ?? $yearTerms->first()) !== null) {
            $this->term = $current['id'];
        }

        $plan = $this->plan();

        return view('livewire.academics.faculty-allocation', [
            'years' => $lookups->academicYears(),
            'terms' => $yearTerms->mapWithKeys(fn (array $t) => [$t['id'] => $t['name'].($t['is_current'] ? ' · '.__('current') : '')])->all(),
            'programmes' => $lookups->programmes(),
            'semesters' => collect(range(1, 12))->mapWithKeys(fn (int $n): array => [(string) $n => __('Semester :n', ['n' => $n])])->all(),
            'plan' => $plan,
            'teachers' => $this->target['class_id'] !== '' ? $lookups->teachers() : [],
            'workloadClasses' => collect($this->workload['classes'] ?? [])->map(fn (array $c): string => $c['course'].' '.$c['section'].' ('.$c['weekly_hours'].' h)')->implode(' · '),
        ]);
    }
}
