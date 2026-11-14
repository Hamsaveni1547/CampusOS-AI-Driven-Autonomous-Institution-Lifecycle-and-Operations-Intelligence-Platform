<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Format;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Two candidate papers side by side as A4 sheets, with their spread of marks by unit and outcome, to choose the final one.
 */
#[Layout('layouts::app')]
#[Title('Compare papers')]
class Compare extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $requestId = '';

    #[Url]
    public string $a = '';

    #[Url]
    public string $b = '';

    public bool $answers = false;

    public function mount(string $request): void
    {
        $this->requestId = $request;
    }

    public function finalise(string $paperId): void
    {
        $this->callApi(fn () => $this->api()->post('paper-requests/'.$this->requestId.'/finalise', ['paper_id' => $paperId]), onSuccess: function (): void {
            $this->toast('success', __('Final paper chosen'), __('It is now with the exam cell for review and sealing.'));
            $this->redirectRoute('paper-setting.show', $this->requestId, navigate: true);
        });
    }

    public function render(): View
    {
        $board = (array) $this->api()->withoutCache(fn () => $this->api()->get('paper-requests/'.$this->requestId))->data();
        $papers = collect($board['papers'])->where('status', 'draft')->values();
        $this->a = $papers->contains('id', $this->a) ? $this->a : (string) ($papers[0]['id'] ?? '');
        $this->b = $papers->contains('id', $this->b) && $this->b !== $this->a ? $this->b : (string) ($papers->firstWhere(fn ($p) => $p['id'] !== $this->a)['id'] ?? '');
        $load = function (string $id): ?array {
            if ($id === '') {
                return null;
            }

            $paper = (array) $this->api()->get('paper-requests/'.$this->requestId.'/papers/'.$id, memoize: true)->data();

            if (! $this->answers) {
                $paper['layout']['answers'] = false;
                $paper['layout']['sections'] = array_map(fn (array $s) => [...$s, 'rows' => array_map(fn (array $r) => [...$r, 'answer' => null], $s['rows'])], $paper['layout']['sections']);
            }

            return $paper;
        };

        return view('livewire.paper-setting.compare', [
            'board' => $board,
            'options' => $papers->mapWithKeys(fn ($p) => [$p['id'] => __('Set :s', ['s' => $p['set_code']]).' · '.Format::label($p['origin'] ?? 'generated')])->all(),
            'left' => $load($this->a), 'right' => $load($this->b),
        ]);
    }
}
