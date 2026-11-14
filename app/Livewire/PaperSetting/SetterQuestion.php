<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A setter writes one question for a paper-setting request. Opened from a row of the "What to write" checklist,
 * the form starts with that row's marks, type, unit, CO, Bloom level and difficulty, and warns when the question
 * no longer fits the row.
 */
#[Layout('layouts::app')]
#[Title('Set a question')]
class SetterQuestion extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $requestId = '';

    #[Locked]
    public ?string $questionId = null;

    #[Url(except: '')]
    public string $row = '';

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(string $request, ?string $question = null): void
    {
        $this->requestId = $request;
        $this->questionId = $question;
        $d = $this->data();
        abort_if($d['status'] !== 'open' || $d['my_status'] === 'submitted', 403);

        $q = $question === null ? null : collect($d['questions'])->firstWhere('id', $question);
        abort_if($question !== null && $q === null, 404);
        $r = $this->limits($d);

        $this->form = [
            'unit' => $q['unit'] ?? ($r['units'][0] ?? 1), 'type' => $q['type'] ?? ($r['type'] ?? 'short'), 'marks' => $q['marks'] ?? ($r['marks'] ?? 2),
            'co_code' => $q['co_code'] ?? ($r['cos'][0] ?? ''), 'bloom_level' => $q['bloom_level'] ?? ($r['bloom'][0] ?? 'understand'),
            'difficulty' => $q['difficulty'] ?? ($r['difficulty'] ?? 'medium'), 'weightage' => $q['weightage'] ?? 3, 'text' => $q['text'] ?? '',
            'options' => array_pad($q['options'] ?? [], 4, ''), 'answer' => $q['answer'] ?? '',
        ];
    }

    /**
     * The checklist row this question is written for, if any.
     *
     * @param  array<string, mixed>  $d
     * @return array<string, mixed>|null
     */
    private function limits(array $d): ?array
    {
        return $this->row !== '' ? ($d['demand']['rows'][(int) $this->row] ?? null) : null;
    }

    /**
     * What about the form does not fit the row.
     *
     * @param  array<string, mixed>|null  $r
     * @return list<string>
     */
    private function misfits(?array $r): array
    {
        if ($r === null) {
            return [];
        }
        $f = $this->form;

        return array_values(array_filter([
            abs((float) $f['marks'] - (float) $r['marks']) > 0.001 ? __('marks should be :m', ['m' => $r['marks'] + 0]) : null,
            $r['type'] && $f['type'] !== $r['type'] ? __('type should be :t', ['t' => $r['type']]) : null,
            $r['units'] && ! in_array((int) $f['unit'], $r['units'], true) ? __('unit should be :u', ['u' => implode(' or ', $r['units'])]) : null,
            $r['cos'] && ! in_array($f['co_code'], $r['cos'], true) ? __('CO should be :c', ['c' => implode(' or ', $r['cos'])]) : null,
            $r['bloom'] && ! in_array($f['bloom_level'], $r['bloom'], true) ? __('Bloom level should be :b', ['b' => implode(' or ', $r['bloom'])]) : null,
            $r['difficulty'] && $f['difficulty'] !== $r['difficulty'] ? __('difficulty should be :d', ['d' => $r['difficulty']]) : null,
        ]));
    }

    public function save(bool $another = false): void
    {
        $this->validate(['form.unit' => 'required|integer|min:1', 'form.marks' => 'required|numeric|min:0.5', 'form.text' => 'required|string|max:10000']);
        $f = $this->form;
        $data = [
            'unit' => (int) $f['unit'], 'type' => $f['type'], 'marks' => (float) $f['marks'], 'co_code' => $f['co_code'] ?: null, 'bloom_level' => $f['bloom_level'] ?: null,
            'difficulty' => $f['difficulty'], 'weightage' => $f['weightage'] !== '' ? (int) $f['weightage'] : null, 'text' => $f['text'],
            'options' => $f['type'] === 'mcq' ? array_values(array_filter($f['options'], 'filled')) : null, 'answer' => $f['answer'] ?: null,
        ];
        $path = 'paper-requests/'.$this->requestId.'/mine/questions';

        $this->callApi(
            fn () => $this->questionId ? $this->api()->patch($path.'/'.$this->questionId, $data) : $this->api()->post($path, $data),
            fieldMap: ['text' => 'form.text', 'marks' => 'form.marks', 'unit' => 'form.unit', 'co_code' => 'form.co_code'],
            onSuccess: function () use ($another): void {
                $this->toast('success', __('Question saved'));

                if ($another && $this->questionId === null) {
                    $this->form = [...$this->form, 'text' => '', 'options' => array_fill(0, 4, ''), 'answer' => ''];
                    $this->resetErrorBag();

                    return;
                }

                $this->redirectRoute('paper-setting.mine', $this->requestId, navigate: true);
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return (array) $this->api()->withoutCache(fn () => $this->api()->get('paper-requests/'.$this->requestId.'/mine'))->data();
    }

    public function render(): View
    {
        $d = $this->data();
        $options = (array) $this->api()->get('qbank/options', memoize: true)->data();
        $map = fn (string $list) => collect($options[$list] ?? [])->mapWithKeys(fn (array $o) => [$o['value'] => $o['label']])->all();
        $r = $this->limits($d);

        return view('livewire.paper-setting.setter-question', [
            'd' => $d, 'r' => $r, 'misfits' => $this->misfits($r),
            'types' => $map('types'), 'difficulties' => $map('difficulties'), 'blooms' => $map('bloom_levels'),
        ]);
    }
}
