<?php

namespace App\Livewire\QuestionBank;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Paper pattern builder: sections → numbered questions with any marks → parts a/b/c, with choice rules
 * (answer all, any N, either/or pairs, a choice of whole sections). Every change is checked by the API, and an
 * A4 outline of the paper updates alongside.
 */
#[Layout('layouts::app')]
#[Title('Paper pattern')]
class PatternBuilder extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $patternId = '';

    #[Url]
    public string $course = '';

    #[Url(except: '')]
    public string $template = '';

    public string $name = '';

    public int|string $duration = 180;

    public int|string $avoid = 2;

    /** @var array<string, mixed> editable pattern (flat fields for the form; see structure()) */
    public array $p = [];

    public function mount(?string $pattern = null): void
    {
        if ($pattern !== null) {
            $data = (array) $this->api()->get('paper-patterns/'.$pattern)->data();
            $this->patternId = $pattern;
            $this->course = $data['course_id'];
            $this->name = $data['name'];
            $this->duration = $data['duration_minutes'];
            $this->avoid = $data['avoid_recent_papers'];
            $this->load($data['structure']);

            return;
        }

        abort_if($this->course === '', 404);

        if ($this->template !== '') {
            $this->useTemplate($this->template);
        } else {
            $this->load(['exam_kind' => 'ia_test', 'max_marks' => 0, 'sections' => [['title' => 'Part A', 'rule' => ['type' => 'all'], 'slots' => [['marks' => 2]]]]]);
        }
    }

    public function useTemplate(string $key): void
    {
        $template = collect((array) $this->api()->get('qbank/pattern-templates', memoize: true)->data())->firstWhere('key', $key);

        if ($template !== null) {
            $this->template = $key;
            $this->name = $this->name ?: $template['name'];
            $this->duration = $template['duration_minutes'];
            $this->load($template['structure']);
        }
    }

    // ----- editing ----------------------------------------------------------

    public function addSection(): void
    {
        $this->p['sections'][] = ['title' => 'Section '.chr(65 + count($this->p['sections'])), 'note' => '', 'rule_type' => 'all', 'rule_count' => 1, 'slots' => [$this->blankSlot()]];
    }

    public function removeSection(int $s): void
    {
        unset($this->p['sections'][$s]);
        $this->p['sections'] = array_values($this->p['sections']);
    }

    public function addSlot(int $s): void
    {
        $last = end($this->p['sections'][$s]['slots']) ?: null;
        $this->p['sections'][$s]['slots'][] = [...$this->blankSlot(), 'marks' => $last['marks'] ?? 2, 'type' => $last['type'] ?? '', 'unit' => $last['unit'] ?? ''];
    }

    /**
     * Two questions of equal marks that students choose between (Q OR Q).
     */
    /**
     * "Answer one complete set": two sets of the same questions and marks (2 or 3 each).
     */
    public function addSets(int $s, int $perSet = 2): void
    {
        $this->p['sections'][$s]['rule_type'] = 'either_set';
        $this->p['sections'][$s]['slots'] = [];

        foreach ([1, 2] as $set) {
            foreach (range(1, max(2, min(3, $perSet))) as $i) {
                $this->p['sections'][$s]['slots'][] = [...$this->blankSlot(), 'marks' => 10, 'set' => (string) $set];
            }
        }
    }

    public function addPair(int $s): void
    {
        $groups = collect($this->p['sections'][$s]['slots'])->pluck('group')->filter()->unique();
        $group = (string) ($groups->map(fn ($g) => (int) $g)->max() + 1);
        $this->p['sections'][$s]['rule_type'] = 'either_or';
        $this->p['sections'][$s]['slots'][] = [...$this->blankSlot(), 'marks' => 10, 'group' => $group];
        $this->p['sections'][$s]['slots'][] = [...$this->blankSlot(), 'marks' => 10, 'group' => $group];
    }

    public function removeSlot(int $s, int $q): void
    {
        unset($this->p['sections'][$s]['slots'][$q]);
        $this->p['sections'][$s]['slots'] = array_values($this->p['sections'][$s]['slots']);
    }

    public function moveSlot(int $s, int $q, int $by): void
    {
        $slots = $this->p['sections'][$s]['slots'];
        $to = $q + $by;

        if (isset($slots[$to])) {
            [$slots[$q], $slots[$to]] = [$slots[$to], $slots[$q]];
            $this->p['sections'][$s]['slots'] = $slots;
        }
    }

    public function addPart(int $s, int $q): void
    {
        $this->p['sections'][$s]['slots'][$q]['parts'][] = ['marks' => 5, 'unit' => '', 'co' => '', 'bloom' => '', 'difficulty' => '', 'type' => ''];
    }

    public function removePart(int $s, int $q, int $i): void
    {
        unset($this->p['sections'][$s]['slots'][$q]['parts'][$i]);
        $this->p['sections'][$s]['slots'][$q]['parts'] = array_values($this->p['sections'][$s]['slots'][$q]['parts']);
    }

    /**
     * Set max marks to what students answer now.
     */
    public function matchMarks(): void
    {
        $this->p['max_marks'] = $this->check()['answerable_marks'];
    }

    public function save(): void
    {
        $this->validate(['name' => 'required|string|max:150', 'duration' => 'required|integer|min:15|max:600', 'avoid' => 'required|integer|min:0|max:20'], [], ['name' => __('pattern name')]);
        $data = ['name' => $this->name, 'duration_minutes' => (int) $this->duration, 'avoid_recent_papers' => (int) $this->avoid, 'structure' => $this->structure()];

        $this->callApi(fn () => $this->patternId !== '' ? $this->api()->put('paper-patterns/'.$this->patternId, $data) : $this->api()->post('courses/'.$this->course.'/paper-patterns', $data),
            fieldMap: ['name' => 'name', 'duration_minutes' => 'duration'],
            onSuccess: function (): void {
                $this->toast('success', __('Pattern saved'));
                $this->redirectRoute('question-papers.index', ['course' => $this->course], navigate: true);
            });
    }

    // ----- conversion -------------------------------------------------------

    /**
     * @param  array<string, mixed>  $structure
     */
    private function load(array $structure): void
    {
        $leaf = fn (array $c) => [
            'unit' => (string) ($c['units'][0] ?? ''), 'co' => (string) ($c['cos'][0] ?? ''), 'bloom' => (string) ($c['bloom'][0] ?? ''),
            'difficulty' => (string) ($c['difficulty'] ?? ''), 'type' => (string) ($c['type'] ?? ''),
        ];

        $this->p = [
            'exam_kind' => $structure['exam_kind'] ?? 'ia_test',
            'max_marks' => (float) ($structure['max_marks'] ?? 0),
            'columns' => $structure['columns'] ?? ['marks', 'bloom', 'co'],
            'notes' => implode("\n", (array) ($structure['notes'] ?? [])),
            'section_rule_type' => $structure['section_rule']['type'] ?? 'all',
            'section_rule_count' => (int) ($structure['section_rule']['count'] ?? 1),
            'sections' => array_map(fn (array $s) => [
                'title' => $s['title'] ?? '', 'note' => (string) ($s['note'] ?? ''),
                'rule_type' => $s['rule']['type'] ?? 'all', 'rule_count' => (int) ($s['rule']['count'] ?? 1),
                'slots' => array_map(fn (array $q) => [
                    'marks' => (float) ($q['marks'] ?? 0), 'group' => (string) ($q['group'] ?? ''), 'set' => (string) ($q['set'] ?? ''), 'optional' => (bool) ($q['optional'] ?? false),
                    ...$leaf((array) ($q['constraints'] ?? [])),
                    'parts' => array_map(fn (array $part) => ['marks' => (float) ($part['marks'] ?? 0), ...$leaf((array) ($part['constraints'] ?? []))], (array) ($q['parts'] ?? [])),
                ], (array) ($s['slots'] ?? [])),
            ], (array) ($structure['sections'] ?? [])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function structure(): array
    {
        $constraints = fn (array $x) => array_filter([
            'units' => $x['unit'] !== '' ? [(int) $x['unit']] : [], 'cos' => $x['co'] !== '' ? [$x['co']] : [], 'bloom' => $x['bloom'] !== '' ? [$x['bloom']] : [],
            'difficulty' => $x['difficulty'] ?: null, 'type' => $x['type'] ?: null,
        ], fn ($v) => $v !== [] && $v !== null);

        return [
            'exam_kind' => $this->p['exam_kind'],
            'max_marks' => (float) $this->p['max_marks'],
            'columns' => array_values((array) $this->p['columns']),
            'notes' => array_values(array_filter(array_map('trim', explode("\n", (string) $this->p['notes'])))),
            'section_rule' => $this->p['section_rule_type'] === 'any' ? ['type' => 'any', 'count' => (int) $this->p['section_rule_count']] : ['type' => 'all'],
            'sections' => array_map(fn (array $s) => [
                'title' => $s['title'], 'note' => $s['note'] ?: null,
                'rule' => $s['rule_type'] === 'any' ? ['type' => 'any', 'count' => (int) $s['rule_count']] : ['type' => $s['rule_type']],
                'slots' => array_map(fn (array $q) => [
                    'marks' => $q['parts'] === [] ? (float) $q['marks'] : null, 'group' => $q['group'] ?: null, 'set' => $s['rule_type'] === 'either_set' && $q['set'] !== '' ? (int) $q['set'] : null, 'optional' => (bool) $q['optional'],
                    'constraints' => $constraints($q),
                    'parts' => array_map(fn (array $part) => ['marks' => (float) $part['marks'], 'constraints' => $constraints($part)], $q['parts']),
                ], $s['slots']),
            ], $this->p['sections']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function blankSlot(): array
    {
        return ['marks' => 2, 'group' => '', 'set' => '', 'optional' => false, 'unit' => '', 'co' => '', 'bloom' => '', 'difficulty' => '', 'type' => '', 'parts' => []];
    }

    /**
     * @return array<string, mixed>
     */
    private function check(): array
    {
        return (array) $this->api()->post('paper-patterns/check', ['structure' => $this->structure()])->data();
    }

    public function render(): View
    {
        $options = (array) $this->api()->get('qbank/options', memoize: true)->data();
        $map = fn (string $list) => collect($options[$list] ?? [])->mapWithKeys(fn (array $o) => [$o['value'] => $o['label']])->all();
        $form = (array) $this->api()->get('courses/'.$this->course.'/question-form', memoize: true)->data();

        return view('livewire.question-bank.pattern-builder', [
            'check' => $this->check(),
            'courseInfo' => $form['course'] ?? ['code' => '', 'title' => ''],
            'units' => collect($form['units'] ?? [])->mapWithKeys(fn (array $u) => [$u['number'] => 'U'.$u['number'].' · '.$u['title']])->all(),
            'outcomes' => collect($form['outcomes'] ?? [])->mapWithKeys(fn (array $o) => [$o['code'] => $o['code']])->all(),
            'types' => $map('types'),
            'difficulties' => $map('difficulties'),
            'blooms' => $map('bloom_levels'),
            'templates' => $this->patternId === '' ? (array) $this->api()->get('qbank/pattern-templates', memoize: true)->data() : [],
        ])->title($this->patternId !== '' ? __('Edit pattern') : __('New pattern'));
    }
}
