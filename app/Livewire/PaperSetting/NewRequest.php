<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Format;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Ask faculty to set questions: course → paper pattern → the exam it is for → setters → deadline, with a live
 * summary of what each setter will be asked to write.
 */
#[Layout('layouts::app')]
#[Title('Ask setters')]
class NewRequest extends Component
{
    use InteractsWithApi;

    /** @var array<string, mixed> */
    public array $form = [];

    #[Url(as: 'course', except: '')]
    public string $course = '';

    public function mount(): void
    {
        $this->form = [
            'course_id' => $this->course, 'blueprint_id' => '', 'exam_source' => 'test', 'exam_schedule_id' => '',
            'exam_title' => '', 'exam_date' => now()->addWeeks(3)->toDateString(), 'starts_at' => '10:00', 'ends_at' => '11:30',
            'title' => '', 'deadline' => now()->addWeeks(2)->toDateString(), 'instructions' => '', 'min_submissions' => 2, 'margin' => '2', 'setter_ids' => [],
        ];
    }

    public function updatedFormCourseId(string $value): void
    {
        $this->course = $value;
        $this->form['blueprint_id'] = '';
        $this->form['exam_schedule_id'] = '';
    }

    public function create(): void
    {
        $scheduled = $this->form['exam_source'] === 'schedule';
        $this->validate([
            'form.course_id' => 'required', 'form.blueprint_id' => 'required', 'form.title' => 'required|max:150',
            'form.deadline' => 'required|date', 'form.min_submissions' => 'required|integer|min:1|max:10', 'form.margin' => 'required|numeric|min:1|max:3',
            'form.setter_ids' => 'required|array|min:1',
            'form.exam_schedule_id' => $scheduled ? 'required' : 'nullable',
            'form.exam_title' => $scheduled ? 'nullable' : 'required|max:150', 'form.exam_date' => $scheduled ? 'nullable' : 'required|date',
            'form.starts_at' => $scheduled ? 'nullable' : 'required|date_format:H:i', 'form.ends_at' => $scheduled ? 'nullable' : 'required|date_format:H:i|after:form.starts_at',
        ], attributes: ['form.exam_schedule_id' => __('exam'), 'form.exam_title' => __('test name'), 'form.setter_ids' => __('setters')]);

        $f = $this->form;
        $data = [
            'course_id' => $f['course_id'], 'blueprint_id' => $f['blueprint_id'], 'title' => $f['title'], 'deadline' => $f['deadline'],
            'instructions' => $f['instructions'] ?: null, 'min_submissions' => (int) $f['min_submissions'], 'margin' => (float) $f['margin'],
            'setter_ids' => array_values($f['setter_ids']),
            ...($scheduled ? ['exam_schedule_id' => $f['exam_schedule_id']] : ['exam_title' => $f['exam_title'], 'exam_date' => $f['exam_date'], 'starts_at' => $f['starts_at'], 'ends_at' => $f['ends_at']]),
        ];

        $this->callApi(fn () => $this->api()->post('paper-requests', $data), fieldMap: [
            'title' => 'form.title', 'deadline' => 'form.deadline', 'min_submissions' => 'form.min_submissions', 'setter_ids' => 'form.setter_ids', 'margin' => 'form.margin',
            'exam_title' => 'form.exam_title', 'exam_date' => 'form.exam_date', 'starts_at' => 'form.starts_at', 'ends_at' => 'form.ends_at',
        ], onSuccess: function ($response): void {
            $this->toast('success', __('Setters notified'));
            $this->redirectRoute('paper-setting.show', $response->data()['id'], navigate: true);
        });
    }

    public function render(): View
    {
        $course = $this->form['course_id'];
        $patterns = $course !== '' ? collect((array) $this->api()->get('courses/'.$course.'/paper-blueprints')->data()) : collect();
        $pattern = $this->form['blueprint_id'] !== '' ? (array) $this->api()->get('paper-patterns/'.$this->form['blueprint_id'], memoize: true)->data() : null;
        $places = (int) ($pattern['places'] ?? 0);

        return view('livewire.paper-setting.new-request', [
            'courses' => collect((array) $this->api()->get('qbank/courses', memoize: true)->data())->mapWithKeys(fn (array $c) => [$c['id'] => $c['code'].' · '.$c['title']])->all(),
            'patterns' => $patterns->mapWithKeys(fn (array $b) => [$b['id'] => $b['name'].' ('.($b['total_marks'] + 0).' marks)'])->all(),
            'exams' => $course !== '' ? collect((array) $this->api()->get('courses/'.$course.'/upcoming-exams')->data())->mapWithKeys(fn (array $e) => [$e['id'] => $e['cycle'].' · '.Format::date($e['date']).' '.$e['starts_at'].'–'.($e['ends_at'] ?? '')])->all() : [],
            'pattern' => $pattern,
            'perSetter' => (int) ceil($places * max(1, (float) $this->form['margin'])),
            'setterCount' => count($this->form['setter_ids']),
            'teachers' => app(Lookups::class)->teachers(),
        ]);
    }
}
