<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The HOD / exam cell board for one request: setter progress, build candidate papers (algorithm, variants or by hand),
 * compare them side by side and choose the final one.
 */
#[Layout('layouts::app')]
#[Title('Paper board')]
class Board extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $requestId = '';

    /** @var array<string, mixed>|null candidate opened for preview */
    public ?array $preview = null;

    /** @var array<int, array<int, string>> manual pick: section index => question ids */
    public array $picked = [];

    /** @var list<array<string, mixed>> pooled questions for the manual pick */
    public array $pool = [];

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

    public function openManual(): void
    {
        $this->pool = (array) $this->api()->withoutCache(fn () => $this->api()->get($this->path('pool')))->data();
        $this->picked = [];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'manual-pick');
    }

    public function buildManual(): void
    {
        $sections = collect($this->data()['blueprint']['sections'])->keys()->map(fn (int $i) => array_values(array_filter($this->picked[$i] ?? [])))->all();

        $this->callApi(fn () => $this->api()->post($this->path('build'), ['mode' => 'manual', 'sections' => $sections]), onSuccess: function (): void {
            $this->dispatch('close-dialog', 'manual-pick');
            $this->toast('success', __('Paper built from your picks'));
        });
    }

    public function remind(): void
    {
        $this->callApi(fn () => $this->api()->post($this->path('remind')), onSuccess: fn ($r) => $this->toast('success', trans_choice(':n setter reminded|:n setters reminded', $r->data()['reminded'], ['n' => $r->data()['reminded']])));
    }

    public function open(string $paperId): void
    {
        $this->preview = (array) $this->api()->get($this->path('papers/'.$paperId))->data();
        $this->dispatch('open-dialog', 'paper-preview');
    }

    public function finalise(string $paperId): void
    {
        $this->callApi(fn () => $this->api()->post($this->path('finalise'), ['paper_id' => $paperId]), onSuccess: function (): void {
            $this->dispatch('close-dialog', 'paper-preview');
            $this->toast('success', __('Final paper chosen'), __('It is now with the exam cell for review and sealing.'));
        });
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
