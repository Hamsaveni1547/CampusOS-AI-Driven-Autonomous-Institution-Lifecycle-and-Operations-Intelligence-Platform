<?php

namespace App\Livewire\Academics\Courses;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One course with its syllabus. The syllabus editor lists topics one per line under each unit.
 */
#[Layout('layouts::app')]
class Show extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $courseId = '';

    /** @var list<array{title: string, hours: string, topics: string}> */
    public array $units = [];

    public string $description = '';

    public string $textbooks = '';

    /** @var array<string, mixed>|null scheme of evaluation being edited (null = not editing) */
    public ?array $evaluation = null;

    public function mount(string $course): void
    {
        $this->courseId = $course;
    }

    public function editEvaluation(): void
    {
        $e = (array) $this->api()->endpoint('courses')->find($this->courseId)['evaluation'];
        $this->evaluation = [
            'cie' => $e['cie'] + 0, 'see' => $e['see'] + 0, 'see_paper_marks' => $e['see_paper_marks'] + 0, 'see_hours' => $e['see_hours'] + 0,
            'components' => array_map(fn (array $c) => ['kind' => $c['kind'], 'cie' => $c['cie'] + 0, 'see' => $c['see'] + 0], $e['components']),
        ];
        $this->resetErrorBag();
    }

    public function addComponent(): void
    {
        $this->evaluation['components'][] = ['kind' => count($this->evaluation['components']) === 0 ? 'theory' : 'lab', 'cie' => 0, 'see' => 0];
    }

    public function removeComponent(int $index): void
    {
        array_splice($this->evaluation['components'], $index, 1);
    }

    public function saveEvaluation(bool $default = false): void
    {
        if (! $default) {
            $this->validate(['evaluation.cie' => 'required|numeric|min:0', 'evaluation.see' => 'required|numeric|min:0', 'evaluation.see_paper_marks' => 'required|numeric|min:0', 'evaluation.see_hours' => 'required|numeric|min:0|max:6']);
        }

        $e = $this->evaluation;
        $data = $default ? null : [
            'cie' => (float) $e['cie'], 'see' => (float) $e['see'], 'see_paper_marks' => (float) $e['see_paper_marks'], 'see_hours' => (float) $e['see_hours'],
            'components' => array_map(fn (array $c) => ['kind' => $c['kind'], 'cie' => (float) $c['cie'], 'see' => (float) $c['see']], $e['components']),
        ];

        $this->callApi(fn () => $this->api()->endpoint('courses')->update($this->courseId, ['evaluation' => $data]), fieldMap: ['evaluation' => 'evaluation.cie'], onSuccess: function () use ($default): void {
            $this->evaluation = null;
            $this->toast('success', $default ? __('Back to the default scheme (CIE 50 / SEE 50)') : __('Scheme of evaluation saved'));
        });
    }

    public function editSyllabus(): void
    {
        $course = $this->api()->endpoint('courses')->find($this->courseId);
        $this->units = collect($course['units'])->map(fn (array $unit) => [
            'title' => $unit['title'],
            'hours' => (string) $unit['hours'],
            'topics' => collect($unit['topics'])->pluck('title')->implode("\n"),
        ])->values()->all();

        if ($this->units === []) {
            $this->addUnit();
        }

        $this->description = (string) $course['description'];
        $this->textbooks = implode("\n", $course['textbooks']);
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'syllabus-form');
    }

    public function addUnit(): void
    {
        $this->units[] = ['title' => '', 'hours' => '', 'topics' => ''];
    }

    public function removeUnit(int $index): void
    {
        unset($this->units[$index]);
        $this->units = array_values($this->units);
    }

    public function saveSyllabus(): void
    {
        $this->validate(['units.*.title' => 'required|string|max:200', 'units.*.hours' => 'nullable|integer|min:0|max:200']);

        $lines = fn (string $text): array => collect(preg_split('/\r\n|\r|\n/', $text) ?: [])->map(fn (string $line) => trim($line))->filter()->values()->all();

        $payload = [
            'units' => collect($this->units)->map(fn (array $unit) => [
                'title' => $unit['title'],
                'hours' => $unit['hours'] !== '' ? (int) $unit['hours'] : null,
                'topics' => collect($lines($unit['topics']))->map(fn (string $title) => ['title' => $title])->all(),
            ])->all(),
            'description' => $this->description ?: null,
            'textbooks' => $lines($this->textbooks),
        ];

        $this->callApi(fn () => $this->api()->put('courses/'.$this->courseId.'/syllabus', $payload), onSuccess: function (): void {
            $this->dispatch('close-dialog', 'syllabus-form');
            $this->toast('success', __('Syllabus saved'));
        });
    }

    public function render(): View
    {
        $course = $this->api()->endpoint('courses')->find($this->courseId);

        return view('livewire.academics.courses.show', [
            'course' => $course,
            'canManage' => $this->can('academics.courses.manage'),
            'partKinds' => ['theory' => __('Theory'), 'lab' => __('Lab / practical'), 'project' => __('Project'), 'viva' => __('Viva'), 'seminar' => __('Seminar')],
        ])->title($course['code'].' '.$course['title']);
    }
}
