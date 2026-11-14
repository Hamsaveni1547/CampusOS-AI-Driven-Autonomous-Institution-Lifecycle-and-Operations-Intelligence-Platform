<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * A setter's work on one request: a checklist from the paper pattern, questions written on their own page, submit.
 */
#[Layout('layouts::app')]
#[Title('Set questions')]
class Mine extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $requestId = '';

    public function mount(string $request): void
    {
        $this->requestId = $request;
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
