<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * A setter's work on one request: add questions unit-wise with CO, marks and weightage, watch coverage, submit.
 */
#[Layout('layouts::app')]
#[Title('Set questions')]
class Mine extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $requestId = '';

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(string $request): void
    {
        $this->requestId = $request;
    }

    public function open(?string $id = null): void
    {
        $q = $id === null ? null : collect($this->data()['questions'])->firstWhere('id', $id);
        $this->form = [
            'id' => $id, 'unit' => $q['unit'] ?? 1, 'type' => $q['type'] ?? 'short', 'marks' => $q['marks'] ?? 2, 'co_code' => $q['co_code'] ?? '', 'bloom_level' => $q['bloom_level'] ?? 'understand',
            'difficulty' => $q['difficulty'] ?? 'medium', 'weightage' => $q['weightage'] ?? 3, 'text' => $q['text'] ?? '', 'options' => array_pad($q['options'] ?? [], 4, ''), 'answer' => $q['answer'] ?? '',
        ];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'setter-question');
    }

    public function save(): void
    {
        $this->validate(['form.unit' => 'required|integer|min:1', 'form.marks' => 'required|numeric|min:0.5', 'form.text' => 'required|string|max:10000']);
        $data = [
            'unit' => (int) $this->form['unit'], 'type' => $this->form['type'], 'marks' => (float) $this->form['marks'], 'co_code' => $this->form['co_code'] ?: null, 'bloom_level' => $this->form['bloom_level'] ?: null,
            'difficulty' => $this->form['difficulty'], 'weightage' => $this->form['weightage'] !== '' ? (int) $this->form['weightage'] : null, 'text' => $this->form['text'],
            'options' => $this->form['type'] === 'mcq' ? array_values(array_filter($this->form['options'], 'filled')) : null, 'answer' => $this->form['answer'] ?: null,
        ];
        $path = 'paper-requests/'.$this->requestId.'/mine/questions';

        $this->callApi(fn () => $this->form['id'] ? $this->api()->patch($path.'/'.$this->form['id'], $data) : $this->api()->post($path, $data), fieldMap: ['text' => 'form.text', 'marks' => 'form.marks', 'unit' => 'form.unit'], onSuccess: function (): void {
            $this->dispatch('close-dialog', 'setter-question');
            $this->toast('success', __('Question saved'));
        });
    }

    public function remove(string $id): void
    {
        $this->callApi(fn () => $this->api()->delete('paper-requests/'.$this->requestId.'/mine/questions/'.$id), onSuccess: fn () => $this->toast('success', __('Question removed')));
    }

    public function submit(): void
    {
        $this->callApi(fn () => $this->api()->post('paper-requests/'.$this->requestId.'/mine/submit'), onSuccess: fn () => $this->toast('success', __('Submitted'), __('Your questions are locked and sent to the paper board.')));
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
        $options = (array) $this->api()->get('qbank/options', memoize: true)->data();
        $map = fn (string $list) => collect($options[$list] ?? [])->mapWithKeys(fn (array $o) => [$o['value'] => $o['label']])->all();

        return view('livewire.paper-setting.mine', ['d' => $this->data(), 'types' => $map('types'), 'difficulties' => $map('difficulties'), 'blooms' => $map('bloom_levels')]);
    }
}
