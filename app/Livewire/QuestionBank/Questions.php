<?php

namespace App\Livewire\QuestionBank;

use App\Api\Page;
use App\Livewire\Concerns\InteractsWithApi;
use App\Livewire\Concerns\WithTable;
use App\Support\AiFeatures;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A course's question bank: list, retire and restore questions, with coverage counts. Questions are written
 * on their own page (QuestionEditor).
 * AI can draft questions from the syllabus and suggest tags; drafts are saved only when accepted.
 */
#[Layout('layouts::app')]
#[Title('Question bank')]
class Questions extends Component
{
    use InteractsWithApi, WithTable;

    #[Url(except: '')]
    public string $course = '';

    /** @var array<string, mixed> what to ask the AI for */
    public array $brief = ['unit' => '', 'co_code' => '', 'type' => 'short', 'marks' => 2, 'bloom_level' => 'understand', 'difficulty' => 'medium', 'count' => 5, 'focus' => ''];

    /** @var list<array<string, mixed>> AI drafts waiting to be accepted or discarded */
    public array $drafts = [];

    protected function defaultFilters(): array
    {
        return ['type' => '', 'unit' => '', 'difficulty' => '', 'status' => 'active'];
    }

    public function openGenerator(): void
    {
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'question-ai');
    }

    public function generate(): void
    {
        $this->validate(['brief.marks' => 'required|numeric|min:0.5', 'brief.count' => 'required|integer|min:1|max:10', 'brief.unit' => 'nullable|integer|min:1']);
        $data = [
            'unit' => $this->brief['unit'] !== '' ? (int) $this->brief['unit'] : null, 'co_code' => $this->brief['co_code'] ?: null,
            'type' => $this->brief['type'], 'marks' => (float) $this->brief['marks'], 'bloom_level' => $this->brief['bloom_level'],
            'difficulty' => $this->brief['difficulty'], 'count' => (int) $this->brief['count'], 'focus' => $this->brief['focus'] ?: null,
        ];

        $this->callApi(fn () => $this->api()->post('ai/courses/'.$this->course.'/questions/generate', $data), fieldMap: ['marks' => 'brief.marks', 'count' => 'brief.count', 'unit' => 'brief.unit'],
            onSuccess: function ($response): void {
                $this->drafts = array_values((array) ($response->data()['questions'] ?? []));
                $this->dispatch('close-dialog', 'question-ai');
                $this->toast('success', __(':n drafts ready', ['n' => count($this->drafts)]), __('Check each one, then accept or discard it.'));
            });
    }

    public function acceptDraft(int $index): void
    {
        $draft = $this->drafts[$index] ?? null;

        if ($draft === null) {
            return;
        }

        $this->callApi(fn () => $this->api()->post('courses/'.$this->course.'/questions', $draft), onSuccess: function () use ($index): void {
            $this->discardDraft($index);
            $this->toast('success', __('Added to the bank'));
        });
    }

    public function editDraft(int $index): void
    {
        $draft = $this->drafts[$index] ?? null;

        if ($draft !== null) {
            $this->discardDraft($index);
            session()->put('qbank.draft', $draft);
            $this->redirectRoute('question-bank.create', ['course' => $this->course], navigate: true);
        }
    }

    public function discardDraft(int $index): void
    {
        unset($this->drafts[$index]);
        $this->drafts = array_values($this->drafts);
    }

    public function retire(string $id, bool $retired): void
    {
        $this->callApi(fn () => $this->api()->post('questions/'.$id.'/retire', ['retired' => $retired]), onSuccess: fn () => $this->toast('success', $retired ? __('Question retired') : __('Question restored')));
    }

    private function rows(): Page
    {
        return $this->api()->endpoint('courses/'.$this->course.'/questions')->page($this->activeFilters(null), $this->tableQuery());
    }

    /**
     * Unit and outcome choices of the selected course (for the AI draft dialog).
     *
     * @return array{units: array<int, string>, outcomes: array<string, string>}
     */
    private function courseLists(): array
    {
        if ($this->course === '') {
            return ['units' => [], 'outcomes' => []];
        }

        $form = (array) $this->api()->get('courses/'.$this->course.'/question-form', memoize: true)->data();

        return [
            'units' => collect($form['units'] ?? [])->mapWithKeys(fn (array $u) => [$u['number'] => __('Unit :n · :t', ['n' => $u['number'], 't' => $u['title']])])->all(),
            'outcomes' => collect($form['outcomes'] ?? [])->mapWithKeys(fn (array $o) => [$o['code'] => $o['code'].' · '.Str::limit($o['description'], 50)])->all(),
        ];
    }

    public function render(): View
    {
        $options = (array) $this->api()->get('qbank/options', memoize: true)->data();
        $map = fn (string $list) => collect($options[$list])->mapWithKeys(fn (array $o) => [$o['value'] => $o['label']])->all();

        return view('livewire.question-bank.questions', [
            'courses' => collect((array) $this->api()->get('qbank/courses', memoize: true)->data())->mapWithKeys(fn (array $c) => [$c['id'] => $c['code'].' · '.$c['title']])->all(),
            'rows' => $this->course !== '' ? $this->rows() : null,
            'coverage' => $this->course !== '' ? (array) $this->api()->get('courses/'.$this->course.'/question-coverage')->data() : null,
            'types' => $map('types'),
            'difficulties' => $map('difficulties'),
            'blooms' => $map('bloom_levels'),
            'aiOn' => app(AiFeatures::class)->on('questions'),
            ...$this->courseLists(),
        ]);
    }
}
