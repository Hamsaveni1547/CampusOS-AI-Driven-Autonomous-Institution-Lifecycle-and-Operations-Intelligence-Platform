<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paper setting: requests I manage (HOD / exam cell) and requests where I am a setter.
 */
#[Layout('layouts::app')]
#[Title('Paper setting')]
class Index extends Component
{
    use InteractsWithApi;

    /** @var array<string, mixed> */
    public array $form = ['course_id' => '', 'blueprint_id' => '', 'title' => '', 'deadline' => '', 'instructions' => '', 'min_submissions' => 3, 'setter_ids' => []];

    public function open(): void
    {
        $this->form = ['course_id' => '', 'blueprint_id' => '', 'title' => '', 'deadline' => now()->addWeeks(2)->toDateString(), 'instructions' => '', 'min_submissions' => 3, 'setter_ids' => []];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'paper-request');
    }

    public function updatedFormCourseId(): void
    {
        $this->form['blueprint_id'] = '';
    }

    public function create(): void
    {
        $this->validate(['form.course_id' => 'required', 'form.blueprint_id' => 'required', 'form.title' => 'required|max:150', 'form.deadline' => 'required|date', 'form.min_submissions' => 'required|integer|min:1|max:10', 'form.setter_ids' => 'required|array|min:1']);
        $data = [...$this->form, 'min_submissions' => (int) $this->form['min_submissions'], 'instructions' => $this->form['instructions'] ?: null, 'setter_ids' => array_values($this->form['setter_ids'])];

        $this->callApi(fn () => $this->api()->post('paper-requests', $data), fieldMap: ['title' => 'form.title', 'deadline' => 'form.deadline', 'min_submissions' => 'form.min_submissions', 'setter_ids' => 'form.setter_ids'], onSuccess: function ($response): void {
            $this->dispatch('close-dialog', 'paper-request');
            $this->toast('success', __('Setters notified'));
            $this->redirectRoute('paper-setting.show', $response->data()['id'], navigate: true);
        });
    }

    public function render(): View
    {
        $canManage = $this->can('qbank.requests.manage');

        return view('livewire.paper-setting.index', [
            'd' => (array) $this->api()->withoutCache(fn () => $this->api()->get('paper-requests'))->data(),
            'canManage' => $canManage,
            'courses' => $canManage ? collect((array) $this->api()->get('qbank/courses', memoize: true)->data())->mapWithKeys(fn (array $c) => [$c['id'] => $c['code'].' · '.$c['title']])->all() : [],
            'blueprints' => $canManage && $this->form['course_id'] !== '' ? collect((array) $this->api()->get('courses/'.$this->form['course_id'].'/paper-blueprints')->data())->mapWithKeys(fn (array $b) => [$b['id'] => $b['name'].' ('.($b['total_marks'] + 0).' marks)'])->all() : [],
            'teachers' => $canManage ? app(Lookups::class)->teachers() : [],
        ]);
    }
}
