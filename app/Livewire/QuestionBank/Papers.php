<?php

namespace App\Livewire\QuestionBank;

use App\Livewire\Concerns\InteractsWithApi;
use App\Livewire\Concerns\WithTable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Blueprints of a course, generating question paper sets, and the list of papers.
 */
#[Layout('layouts::app')]
#[Title('Question papers')]
class Papers extends Component
{
    use InteractsWithApi, WithTable;

    #[Url(except: '')]
    public string $course = '';

    /** @var array<string, mixed> */
    public array $generation = ['blueprint_id' => '', 'sets' => 1, 'exam_schedule_id' => ''];

    protected function defaultFilters(): array
    {
        return ['status' => ''];
    }

    public function deleteBlueprint(string $id): void
    {
        $this->callApi(fn () => $this->api()->delete('paper-blueprints/'.$id), onSuccess: fn () => $this->toast('success', __('Blueprint deleted')));
    }

    public function openGenerate(string $blueprintId): void
    {
        // Opens the inline panel under that pattern (clicking again closes it).
        $this->generation = $this->generation['blueprint_id'] === $blueprintId ? ['blueprint_id' => '', 'sets' => 1, 'exam_schedule_id' => ''] : ['blueprint_id' => $blueprintId, 'sets' => 1, 'exam_schedule_id' => ''];
        $this->resetErrorBag();
    }

    public function generate(): void
    {
        $this->validate(['generation.sets' => 'required|integer|min:1|max:4']);

        $this->callApi(fn () => $this->api()->post('paper-blueprints/'.$this->generation['blueprint_id'].'/generate', ['sets' => (int) $this->generation['sets'], 'exam_schedule_id' => $this->generation['exam_schedule_id'] ?: null]), onSuccess: function ($response): void {
            $this->generation = ['blueprint_id' => '', 'sets' => 1, 'exam_schedule_id' => ''];
            $this->toast('success', __(':n paper(s) generated', ['n' => count((array) $response->data())]));
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function blueprints(): array
    {
        return (array) $this->api()->get('courses/'.$this->course.'/paper-blueprints')->data();
    }

    public function render(): View
    {
        $options = (array) $this->api()->get('qbank/options', memoize: true)->data();
        $canSet = $this->can('qbank.papers.set');

        return view('livewire.question-bank.papers', [
            'courses' => collect((array) $this->api()->get('qbank/courses', memoize: true)->data())->mapWithKeys(fn (array $c) => [$c['id'] => $c['code'].' · '.$c['title']])->all(),
            'blueprints' => $this->course !== '' && ($canSet || $this->can('qbank.papers.review')) ? $this->blueprints() : [],
            'rows' => $this->api()->endpoint('question-papers')->page([...$this->activeFilters(null), ...($this->course !== '' ? ['course' => $this->course] : [])], $this->tableQuery()),
            'exams' => $this->course !== '' && $canSet ? collect((array) $this->api()->get('courses/'.$this->course.'/upcoming-exams')->data())->mapWithKeys(fn (array $e) => [$e['id'] => $e['cycle'].' · '.$e['date'].' '.$e['starts_at']])->all() : [],
            'types' => collect($options['types'])->mapWithKeys(fn (array $o) => [$o['value'] => $o['label']])->all(),
            'statuses' => collect($options['paper_statuses'])->mapWithKeys(fn (array $o) => [$o['value'] => $o['label']])->all(),
            'canSet' => $canSet,
        ]);
    }
}
