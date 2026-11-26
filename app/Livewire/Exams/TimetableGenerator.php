<?php

namespace App\Livewire\Exams;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Format;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Generate an exam cycle's timetable: choose the dates, sessions and free days between a student's exams, review
 * the draft (move any course to another day or session, with clashes shown live), then approve to save it.
 */
#[Layout('layouts::app')]
#[Title('Generate exam timetable')]
class TimetableGenerator extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $cycleId = '';

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var list<array{starts_at: string, ends_at: string}> */
    public array $sessions = [['starts_at' => '10:00', 'ends_at' => '13:00'], ['starts_at' => '14:00', 'ends_at' => '17:00']];

    /** @var array<string, mixed>|null the draft shown for review */
    public ?array $draft = null;

    /** @var list<string> departments whose subjects are scheduled (empty = all) */
    public array $departments = [];

    /** @var list<string> subjects the exam cell leaves out of this timetable */
    public array $excluded = [];

    /** @var list<array{id: string, name: string, code: string}> */
    public array $departmentOptions = [];

    /** Course (programme) whose one semester is planned; empty = the departments' subjects, all semesters. */
    public string $programmeId = '';

    public string $semester = '';

    /** @var list<array{id: string, name: string, code: string, semesters: int}> */
    public array $programmeOptions = [];

    /** @var array{programme_id: string, semester: int}|null what was approved on this page, for the official PDF */
    public ?array $approved = null;

    public function mount(string $cycle): void
    {
        $this->cycleId = $cycle;
        $start = now()->addWeeks(2)->startOfWeek();
        $this->form = ['from' => $start->toDateString(), 'to' => $start->copy()->addDays(20)->toDateString(), 'gap_days' => 1, 'sundays' => false, 'keep_existing' => false, 'max_marks' => 100];

        // Start from what was used last time for this cycle.
        $setup = (array) $this->api()->get($this->path(''))->data();
        $this->departmentOptions = (array) ($setup['departments'] ?? []);
        $this->programmeOptions = (array) ($setup['programmes'] ?? []);
        $saved = $setup['settings'] ?? null;

        if ($saved !== null) {
            $this->form = [...$this->form, 'from' => $saved['from'], 'to' => $saved['to'], 'gap_days' => (int) $saved['gap_days'], 'sundays' => (bool) $saved['sundays'], 'keep_existing' => (bool) $saved['keep_existing']];
            $this->sessions = array_values((array) $saved['sessions']) ?: $this->sessions;
            $this->departments = array_values((array) $saved['departments']);
            $this->excluded = array_values((array) $saved['excluded']);
            $this->programmeId = (string) ($saved['programme_id'] ?? '');
            $this->semester = $this->programmeId !== '' ? (string) ($saved['semester'] ?? '') : '';
        }
    }

    /**
     * A different course or semester is a different set of subjects: start again.
     */
    public function updatedProgrammeId(): void
    {
        $this->semester = '';
        $this->resetScope();
    }

    public function updatedSemester(): void
    {
        $this->resetScope();
    }

    private function resetScope(): void
    {
        $this->draft = null;
        $this->approved = null;
        $this->excluded = [];
    }

    /**
     * Leave a subject out of this timetable (or put it back), then re-check.
     */
    public function toggleExcluded(string $courseId): void
    {
        $this->excluded = in_array($courseId, $this->excluded, true) ? array_values(array_diff($this->excluded, [$courseId])) : [...$this->excluded, $courseId];

        if ($this->draft !== null) {
            $this->draft['rows'] = array_values(array_filter($this->draft['rows'], fn (array $r) => ! in_array($r['course']['id'], $this->excluded, true)));
            $this->recheck();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function scope(): array
    {
        $byProgramme = $this->programmeId !== '' ? ['programme_id' => $this->programmeId, 'semester' => (int) $this->semester] : [];

        return ['sessions' => $this->sessions, 'gap_days' => (int) $this->form['gap_days'], 'departments' => $byProgramme === [] ? $this->departments : [], 'excluded' => $this->excluded, ...$byProgramme];
    }

    private function recheck(): void
    {
        $this->callApi(fn () => $this->api()->post($this->path('check'), [...$this->scope(), 'rows' => $this->rows()]), onSuccess: function ($response): void {
            $this->draft = [...(array) $response->data(), 'days' => $this->draft['days'] ?? []];
        });
    }

    public function addSession(): void
    {
        if (count($this->sessions) < 4) {
            $this->sessions[] = ['starts_at' => '', 'ends_at' => ''];
        }
    }

    public function removeSession(int $index): void
    {
        if (count($this->sessions) > 1) {
            array_splice($this->sessions, $index, 1);
            $this->draft = null;
        }
    }

    public function generate(): void
    {
        $this->validate(['semester' => $this->programmeId !== '' ? 'required|integer|min:1' : 'nullable', 'form.from' => 'required|date', 'form.to' => 'required|date|after_or_equal:form.from', 'form.gap_days' => 'required|integer|min:0|max:3', 'sessions.*.starts_at' => 'required|date_format:H:i', 'sessions.*.ends_at' => 'required|date_format:H:i']);

        $this->callApi(fn () => $this->api()->post($this->path('generate'), [
            ...$this->scope(), 'from' => $this->form['from'], 'to' => $this->form['to'], 'sundays' => (bool) $this->form['sundays'], 'keep_existing' => (bool) $this->form['keep_existing'],
        ]), fieldMap: ['from' => 'form.from', 'to' => 'form.to', 'programme_id' => 'programmeId', 'semester' => 'semester'], onSuccess: function ($response): void {
            $this->draft = (array) $response->data();
            $this->approved = null;
            $this->toast($this->draft['unplaced'] === [] ? 'success' : 'warning', $this->draft['unplaced'] === [] ? __('Timetable drafted. Review it, then approve.') : __('Some subjects did not fit. Widen the dates, allow fewer free days, or leave them out.'));
        });
    }

    /**
     * Move one course to another day or session and re-check clashes.
     */
    public function move(int $index, string $field, string $value): void
    {
        if ($this->draft === null || ! isset($this->draft['rows'][$index]) || ! in_array($field, ['date', 'session'], true)) {
            return;
        }

        $this->draft['rows'][$index][$field] = $field === 'session' ? (int) $value : $value;
        $this->recheck();
    }

    public function approve(): void
    {
        if ($this->draft === null) {
            return;
        }

        $this->callApi(fn () => $this->api()->post($this->path('apply'), [...$this->scope(), 'rows' => $this->rows(), 'max_marks' => (float) $this->form['max_marks']]), onSuccess: function ($response): void {
            $this->toast('success', __(':n exams saved to the timetable', ['n' => $response->data('saved')]));

            if ($this->programmeId === '') {
                $this->redirectRoute('exam-cycles.show', ['cycle' => $this->cycleId, 'tab' => 'timetable'], navigate: true);

                return;
            }

            // Stay here to print or download the official timetable of this course and semester.
            $this->approved = ['programme_id' => $this->programmeId, 'semester' => (int) $this->semester];
        });
    }

    /**
     * @return list<array{course_id: string, date: string, session: int}>
     */
    private function rows(): array
    {
        return array_map(fn (array $r) => ['course_id' => $r['course']['id'], 'date' => $r['date'], 'session' => (int) $r['session']], $this->draft['rows'] ?? []);
    }

    private function path(string $action): string
    {
        return 'exam-cycles/'.$this->cycleId.'/timetable'.($action !== '' ? '/'.$action : '');
    }

    public function render(): View
    {
        $cycle = (array) $this->api()->get('exam-cycles/'.$this->cycleId, memoize: true)->data();
        $rows = collect($this->draft['rows'] ?? []);
        // Same-time clashes block saving; missing free days are a warning only.
        $blocking = $rows->filter(fn (array $r) => ($r['conflicts']['same_session'] ?? 0) > 0 || ($r['other_cycles'] ?? []) !== [])->count();

        $programme = collect($this->programmeOptions)->firstWhere('id', $this->programmeId);
        $pdf = $this->approved === null ? null : fn (bool $print) => route('documents.pdf', ['exam-timetable', $this->cycleId, ...$this->approved, ...($print ? ['print' => 1] : [])]);

        return view('livewire.exams.timetable-generator', [
            'cycle' => $cycle,
            'programmes' => collect($this->programmeOptions)->mapWithKeys(fn (array $p) => [$p['id'] => $p['code'].' · '.$p['name']])->all(),
            'semesterOptions' => $programme === null ? [] : collect(range(1, max(1, (int) $programme['semesters'])))->mapWithKeys(fn (int $n) => [$n => __('Semester :n', ['n' => $n])])->all(),
            'scopeLabel' => $programme === null ? null : $programme['code'].($this->semester !== '' ? ' · '.__('Semester :n', ['n' => $this->semester]) : ''),
            'printUrl' => $pdf ? $pdf(true) : null,
            'downloadUrl' => $pdf ? $pdf(false) : null,
            'blocking' => $blocking,
            'canApprove' => $this->draft !== null && $rows->isNotEmpty() && $blocking === 0 && ($this->draft['unplaced'] ?? []) === [],
            'byDay' => $rows->groupBy('date')->sortKeys(),
            'dayOptions' => collect($this->draft['days'] ?? [])->mapWithKeys(fn (string $d) => [$d => Format::date($d, 'D, d M')])->all(),
            'sessionOptions' => collect($this->sessions)->map(fn (array $s, int $i) => ($i === 0 ? __('Morning') : ($i === 1 ? __('Afternoon') : __('Session :n', ['n' => $i + 1]))).' '.$s['starts_at'].'–'.$s['ends_at'])->all(),
        ])->title(__('Exam timetable · :c', ['c' => $cycle['name'] ?? '']));
    }
}
