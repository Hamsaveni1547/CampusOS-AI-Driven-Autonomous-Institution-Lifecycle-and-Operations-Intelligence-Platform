<?php

namespace App\Livewire\Timetable;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Timetable generator: build clash-free drafts for a department, set teacher availability, and see utilisation.
 */
#[Layout('layouts::app')]
#[Title('Generate timetables')]
class Generate extends Component
{
    use InteractsWithApi;

    #[Url(except: 'generate')]
    public string $tab = 'generate';

    /** @var array<string, mixed> */
    public array $form = ['term_id' => '', 'programme_id' => '', 'semester' => '', 'department_id' => '', 'overwrite' => true, 'max_per_day' => 5, 'seed' => ''];

    /** @var array<string, mixed>|null last run */
    public ?array $result = null;

    /** @var array<string, mixed>|null what the next run would work with */
    public ?array $preview = null;

    #[Url(except: '')]
    public string $teacher = '';

    /** @var array<string, bool> "day:slotId" => unavailable */
    public array $cells = [];

    public string $usage = 'teacher';

    /** The academic year whose terms are listed. */
    public string $year = '';

    public function mount(): void
    {
        // Coming from Faculty allocation: the same term, course and semester.
        $this->form['term_id'] = (string) (request()->query('term') ?: array_key_first(app(Lookups::class)->terms()));
        $this->form['programme_id'] = (string) request()->query('programme', '');
        $this->form['semester'] = (string) request()->query('semester', '');
        $this->year = (string) (collect($this->api()->endpoint('terms')->all())->firstWhere('id', $this->form['term_id'])['academic_year']['id'] ?? '');
    }

    public function updatedYear(): void
    {
        $this->form['term_id'] = (string) (collect($this->api()->endpoint('terms')->all())->first(fn (array $t) => ($t['academic_year']['id'] ?? null) === $this->year)['id'] ?? '');
        $this->preview = null;
    }

    public function updatedForm(mixed $value, string $key): void
    {
        if (in_array($key, ['term_id', 'programme_id', 'semester', 'department_id'], true)) {
            $this->preview = null;
        }
    }

    /**
     * Whether the chosen course and semester can be generated (students, sections, subjects, allocations, periods,
     * rooms); null when no single semester is chosen.
     *
     * @return array<string, mixed>|null
     */
    private function readiness(): ?array
    {
        if ($this->form['term_id'] === '' || $this->form['programme_id'] === '' || $this->form['semester'] === '') {
            return null;
        }

        return $this->api()->withoutCache(fn () => $this->api()->get('timetable-generations/readiness', $this->scope()))->data() ?? null;
    }

    /**
     * The sections, classes, teachers, lab batches, rooms and warnings the run would use.
     */
    public function loadPreview(): void
    {
        $this->validateScope();
        $response = $this->callApi(fn () => $this->api()->withoutCache(fn () => $this->api()->get('timetable-generations/preview', $this->scope())), fieldMap: $this->fieldMap());

        if ($response !== null) {
            $this->preview = (array) $response->data();
        }
    }

    public function generate(): void
    {
        $this->validateScope();
        $this->validate(['form.max_per_day' => 'required|integer|min:2|max:8', 'form.seed' => 'nullable|integer|min:1|max:999999']);
        $data = [
            ...$this->scope(),
            'overwrite' => (bool) $this->form['overwrite'], 'max_per_day' => (int) $this->form['max_per_day'], 'seed' => $this->form['seed'] !== '' ? (int) $this->form['seed'] : null,
        ];

        $this->callApi(fn () => $this->api()->post('timetable-generations', $data), fieldMap: $this->fieldMap(), onSuccess: function ($response): void {
            $this->result = (array) $response->data();
            $this->toast('success', __(':p of :r periods placed', ['p' => $this->result['report']['placed'], 'r' => $this->result['report']['required']]));
        });
    }

    private function validateScope(): void
    {
        $this->validate([
            'form.term_id' => 'required|string',
            'form.programme_id' => 'required_with:form.semester|nullable|string',
            'form.semester' => 'nullable|integer|min:1|max:21',
        ], [], ['form.programme_id' => __('programme'), 'form.semester' => __('semester')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function scope(): array
    {
        $programme = $this->form['programme_id'] ?: null;

        return array_filter([
            'term_id' => $this->form['term_id'],
            'programme_id' => $programme,
            'semester' => $programme !== null && $this->form['semester'] !== '' ? (int) $this->form['semester'] : null,
            'department_id' => $programme === null ? ($this->form['department_id'] ?: null) : null,
        ], fn ($v) => $v !== null);
    }

    /**
     * @return array<string, string>
     */
    private function fieldMap(): array
    {
        return ['max_per_day' => 'form.max_per_day', 'seed' => 'form.seed', 'programme_id' => 'form.programme_id', 'semester' => 'form.semester', 'term_id' => 'form.term_id'];
    }

    public function show(string $id): void
    {
        $this->result = (array) $this->api()->get('timetable-generations/'.$id)->data();
    }

    public function updatedTeacher(): void
    {
        $this->cells = [];

        if ($this->teacher !== '') {
            foreach ($this->availability()['unavailable'] as $cell) {
                $this->cells[$cell['day'].':'.$cell['slot_id']] = true;
            }
        }
    }

    public function saveAvailability(): void
    {
        $cells = collect($this->cells)->filter()->keys()->map(function (string $key): array {
            [$day, $slot] = explode(':', $key, 2);

            return ['day' => (int) $day, 'slot_id' => $slot];
        })->values()->all();

        $this->callApi(fn () => $this->api()->put('employees/'.$this->teacher.'/availability', ['cells' => $cells]), onSuccess: fn () => $this->toast('success', __('Availability saved'), __('The generator will not place this teacher in the marked periods.')));
    }

    /**
     * @return array<string, mixed>
     */
    private function availability(): array
    {
        return (array) $this->api()->withoutCache(fn () => $this->api()->get('employees/'.$this->teacher.'/availability'))->data();
    }

    public function render(): View
    {
        $lookups = app(Lookups::class);

        $allTerms = collect($this->api()->endpoint('terms')->all());

        return view('livewire.timetable.generate', [
            'years' => $lookups->academicYears(),
            // Terms of the chosen academic year (all terms until a year is chosen).
            'terms' => $allTerms->filter(fn (array $t) => $this->year === '' || ($t['academic_year']['id'] ?? null) === $this->year)
                ->mapWithKeys(fn (array $t) => [$t['id'] => $t['name'].($t['is_current'] ? ' · '.__('current') : '')])->all(),
            'readiness' => $this->tab === 'generate' ? $this->readiness() : null,
            // The published timetables of the chosen programme's semester, one section per page.
            'semesterPdfUrl' => $this->form['programme_id'] !== '' && $this->form['semester'] !== '' ? route('documents.list-pdf', ['timetable', 'by' => 'semester', 'programme_id' => $this->form['programme_id'], 'semester' => $this->form['semester'], 'term_id' => $this->form['term_id'] ?: null]) : null,
            'departments' => $lookups->departments(),
            'programmes' => $this->tab === 'generate' ? $lookups->programmes() : [],
            'semesters' => collect(range(1, 12))->mapWithKeys(fn (int $n): array => [(string) $n => __('Semester :n', ['n' => $n])])->all(),
            'teachers' => collect($lookups->teachers())->mapWithKeys(fn (array $t) => [$t['value'] => $t['label']])->all(),
            'history' => $this->tab === 'generate' ? (array) $this->api()->withoutCache(fn () => $this->api()->get('timetable-generations'))->data() : [],
            'grid' => $this->tab === 'availability' && $this->teacher !== '' ? $this->availability() : null,
            'usageData' => $this->tab === 'usage' && $this->form['term_id'] !== '' ? (array) $this->api()->withoutCache(fn () => $this->api()->get('timetable-reports/utilisation', array_filter(['term_id' => $this->form['term_id'], 'type' => $this->usage, 'department_id' => $this->form['department_id'] ?: null])))->data() : null,
        ]);
    }
}
