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

    public function mount(string $cycle): void
    {
        $this->cycleId = $cycle;
        $start = now()->addWeeks(2)->startOfWeek();
        $this->form = ['from' => $start->toDateString(), 'to' => $start->copy()->addDays(20)->toDateString(), 'gap_days' => 1, 'sundays' => false, 'keep_existing' => false, 'max_marks' => 100];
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
        $this->validate(['form.from' => 'required|date', 'form.to' => 'required|date|after_or_equal:form.from', 'form.gap_days' => 'required|integer|min:0|max:3', 'sessions.*.starts_at' => 'required|date_format:H:i', 'sessions.*.ends_at' => 'required|date_format:H:i']);

        $this->callApi(fn () => $this->api()->post($this->path('generate'), [
            'from' => $this->form['from'], 'to' => $this->form['to'], 'gap_days' => (int) $this->form['gap_days'], 'sundays' => (bool) $this->form['sundays'],
            'keep_existing' => (bool) $this->form['keep_existing'], 'sessions' => $this->sessions,
        ]), fieldMap: ['from' => 'form.from', 'to' => 'form.to'], onSuccess: function ($response): void {
            $this->draft = (array) $response->data();
            $this->toast($this->draft['unplaced'] === [] ? 'success' : 'warning', $this->draft['unplaced'] === [] ? __('Timetable drafted. Review it, then approve.') : __('Some courses did not fit. Widen the dates or allow fewer free days.'));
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

        $this->callApi(fn () => $this->api()->post($this->path('check'), ['rows' => $this->rows(), 'sessions' => $this->sessions, 'gap_days' => (int) $this->form['gap_days']]), onSuccess: function ($response): void {
            $checked = (array) $response->data();
            $this->draft = [...$checked, 'days' => $this->draft['days']];
        });
    }

    public function approve(): void
    {
        if ($this->draft === null) {
            return;
        }

        $this->callApi(fn () => $this->api()->post($this->path('apply'), ['rows' => $this->rows(), 'sessions' => $this->sessions, 'gap_days' => (int) $this->form['gap_days'], 'max_marks' => (float) $this->form['max_marks']]), onSuccess: function ($response): void {
            $this->toast('success', __(':n exams saved to the timetable', ['n' => $response->data('saved')]));
            $this->redirectRoute('exam-cycles.show', ['cycle' => $this->cycleId, 'tab' => 'timetable'], navigate: true);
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
        return 'exam-cycles/'.$this->cycleId.'/timetable/'.$action;
    }

    public function render(): View
    {
        $cycle = (array) $this->api()->get('exam-cycles/'.$this->cycleId, memoize: true)->data();
        $rows = collect($this->draft['rows'] ?? []);

        return view('livewire.exams.timetable-generator', [
            'cycle' => $cycle,
            'byDay' => $rows->groupBy('date')->sortKeys(),
            'dayOptions' => collect($this->draft['days'] ?? [])->mapWithKeys(fn (string $d) => [$d => Format::date($d, 'D, d M')])->all(),
            'sessionOptions' => collect($this->sessions)->map(fn (array $s, int $i) => ($i === 0 ? __('Morning') : ($i === 1 ? __('Afternoon') : __('Session :n', ['n' => $i + 1]))).' '.$s['starts_at'].'–'.$s['ends_at'])->all(),
        ])->title(__('Exam timetable · :c', ['c' => $cycle['name'] ?? '']));
    }
}
