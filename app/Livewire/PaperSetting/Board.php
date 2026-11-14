<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The HOD / exam cell board for one request: setter progress, generate candidate papers or compose one on the pattern,
 * compare them side by side and choose the final one.
 */
#[Layout('layouts::app')]
#[Title('Paper board')]
class Board extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $requestId = '';

    public function mount(string $request): void
    {
        $this->requestId = $request;
    }

    private function path(string $action = ''): string
    {
        return 'paper-requests/'.$this->requestId.($action !== '' ? '/'.$action : '');
    }

    public function generate(int $count = 3): void
    {
        $this->callApi(fn () => $this->api()->post($this->path('build'), ['mode' => 'generate', 'count' => $count]), onSuccess: fn () => $this->toast('success', __(':n candidate papers built', ['n' => $count])));
    }

    public function variants(string $paperId): void
    {
        $this->callApi(fn () => $this->api()->post($this->path('build'), ['mode' => 'variants', 'base_paper_id' => $paperId, 'count' => 2]), onSuccess: fn () => $this->toast('success', __('Two equivalent samples built')));
    }

    public function remind(): void
    {
        $this->callApi(fn () => $this->api()->post($this->path('remind')), onSuccess: fn ($r) => $this->toast('success', trans_choice(':n setter reminded|:n setters reminded', $r->data()['reminded'], ['n' => $r->data()['reminded']])));
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return (array) $this->api()->withoutCache(fn () => $this->api()->get($this->path()))->data();
    }

    public function render(): View
    {
        $d = $this->data();

        return view('livewire.paper-setting.board', ['d' => $d])->title($d['title']);
    }
}
