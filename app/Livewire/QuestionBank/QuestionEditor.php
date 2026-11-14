<?php

namespace App\Livewire\QuestionBank;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\AiFeatures;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Full-page question editor: write the question, then pick its unit, course outcome, type, marks, Bloom level
 * and difficulty from the course's own lists. "Save and add another" keeps the tags so a teacher can build up
 * a whole paper's worth of questions quickly, watching coverage by unit as they go.
 */
#[Layout('layouts::app')]
#[Title('Question')]
class QuestionEditor extends Component
{
    use InteractsWithApi;

    /** Common marks per question type, offered as one-click choices. */
    public const MARKS = ['mcq' => [1, 2], 'short' => [2, 3, 4, 5], 'long' => [6, 8, 10, 12, 15], 'numerical' => [4, 5, 6, 8, 10]];

    #[Locked]
    public string $course = '';

    #[Locked]
    public ?string $questionId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public ?string $tagReason = null;

    /** @var list<string> questions added in this sitting */
    public array $added = [];

    public function mount(string $course, ?string $question = null): void
    {
        $this->course = $course;
        $this->questionId = $question;
        $existing = $question !== null ? (array) $this->api()->get('questions/'.$question)->data() : (array) session()->pull('qbank.draft', []);
        abort_if($question !== null && ! ($existing['can_edit'] ?? false), 403);

        $this->form = [
            'unit' => (string) ($existing['unit'] ?? ''), 'type' => $existing['type'] ?? 'short', 'marks' => (string) ($existing['marks'] ?? 2),
            'co_code' => (string) ($existing['co_code'] ?? ''), 'bloom_level' => (string) ($existing['bloom_level'] ?? 'understand'), 'difficulty' => $existing['difficulty'] ?? 'medium',
            'text' => (string) ($existing['text'] ?? ''), 'options' => array_pad(array_map('strval', (array) ($existing['options'] ?? [])), 4, ''), 'answer' => (string) ($existing['answer'] ?? ''),
        ];
    }

    public function updatedFormType(string $type): void
    {
        $choices = self::MARKS[$type] ?? [];

        if ($choices !== [] && ! in_array((float) $this->form['marks'], array_map('floatval', $choices), true)) {
            $this->form['marks'] = (string) $choices[0];
        }
    }

    /**
     * When an outcome is picked, take its Bloom level as the default.
     */
    public function updatedFormCoCode(string $code): void
    {
        $outcome = collect($this->options()['outcomes'])->firstWhere('code', $code);

        if (! empty($outcome['bloom_level'])) {
            $this->form['bloom_level'] = $outcome['bloom_level'];
        }
    }

    public function save(bool $another = false): void
    {
        $this->validate([
            'form.text' => 'required|string|max:10000', 'form.type' => 'required|string', 'form.marks' => 'required|numeric|min:0.5|max:100',
            'form.difficulty' => 'required|string', 'form.unit' => 'nullable|integer|min:1',
        ], [], ['form.text' => __('question'), 'form.marks' => __('marks')]);

        $data = [
            'unit' => $this->form['unit'] !== '' ? (int) $this->form['unit'] : null, 'type' => $this->form['type'], 'marks' => (float) $this->form['marks'],
            'co_code' => $this->form['co_code'] ?: null, 'bloom_level' => $this->form['bloom_level'] ?: null, 'difficulty' => $this->form['difficulty'],
            'text' => $this->form['text'], 'options' => $this->form['type'] === 'mcq' ? array_values(array_filter($this->form['options'], 'filled')) : null, 'answer' => $this->form['answer'] ?: null,
        ];

        $this->callApi(
            fn () => $this->questionId ? $this->api()->patch('questions/'.$this->questionId, $data) : $this->api()->post('courses/'.$this->course.'/questions', $data),
            fieldMap: ['text' => 'form.text', 'marks' => 'form.marks', 'type' => 'form.type', 'unit' => 'form.unit', 'options' => 'form.options', 'co_code' => 'form.co_code'],
            onSuccess: function () use ($another): void {
                $this->toast('success', __('Question saved'));

                if ($another && $this->questionId === null) {
                    $this->added[] = $this->form['text'];
                    // Keep unit, CO, type, marks, level and difficulty: the next question is usually similar.
                    $this->form = [...$this->form, 'text' => '', 'options' => ['', '', '', ''], 'answer' => ''];
                    $this->tagReason = null;
                    $this->resetErrorBag();
                    $this->dispatch('focus-question');

                    return;
                }

                $this->redirectRoute('question-bank.index', ['course' => $this->course], navigate: true);
            },
        );
    }

    public function suggestTags(): void
    {
        $this->callApi(fn () => $this->api()->post('ai/courses/'.$this->course.'/questions/suggest-tags', ['text' => (string) $this->form['text']]), fieldMap: ['text' => 'form.text'],
            onSuccess: function ($response): void {
                $tags = (array) $response->data();
                foreach (['unit', 'co_code', 'bloom_level', 'difficulty', 'type', 'marks'] as $key) {
                    if (($tags[$key] ?? null) !== null) {
                        $this->form[$key] = (string) $tags[$key];
                    }
                }
                $this->tagReason = (string) ($tags['reason'] ?? '');
            });
    }

    /**
     * @return array{course: array<string, string>, units: list<array<string, mixed>>, outcomes: list<array<string, mixed>>}
     */
    private function options(): array
    {
        return (array) $this->api()->get('courses/'.$this->course.'/question-form', memoize: true)->data();
    }

    public function render(): View
    {
        $options = (array) $this->api()->get('qbank/options', memoize: true)->data();
        $map = fn (string $list) => collect($options[$list] ?? [])->mapWithKeys(fn (array $o) => [$o['value'] => $o['label']])->all();
        $form = $this->options();
        $unit = collect($form['units'])->firstWhere('number', (int) $this->form['unit']);

        return view('livewire.question-bank.question-editor', [
            'courseInfo' => $form['course'],
            'units' => collect($form['units'])->mapWithKeys(fn (array $u) => [$u['number'] => __('Unit :n · :t', ['n' => $u['number'], 't' => $u['title']])])->all(),
            'unitTopics' => $unit['topics'] ?? [],
            'outcomes' => collect($form['outcomes'])->mapWithKeys(fn (array $o) => [$o['code'] => $o['code'].' · '.Str::limit($o['description'], 60)])->all(),
            'types' => $map('types'),
            'difficulties' => $map('difficulties'),
            'blooms' => $map('bloom_levels'),
            'marks' => self::MARKS[$this->form['type']] ?? [],
            'coverage' => (array) $this->api()->withoutCache(fn () => $this->api()->get('courses/'.$this->course.'/question-coverage'))->data(),
            'aiOn' => app(AiFeatures::class)->on('questions'),
        ])->title($this->questionId ? __('Edit question') : __('New question'));
    }
}
