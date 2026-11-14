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
 * Paper composer: the paper laid out place by place as the pattern says (sections, questions, parts, OR pairs).
 * Pick a place, choose a question that fits it, lock places, auto-fill the rest, make equivalent samples, and choose
 * the final paper. Every change is saved as a draft candidate on the request.
 */
#[Layout('layouts::app')]
#[Title('Compose paper')]
class Composer extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $requestId = '';

    #[Url(except: '')]
    public string $paper = '';

    #[Url(except: 'pool')]
    public string $source = 'pool';

    /** Place being filled. */
    public string $selected = '';

    public string $unitFilter = '';

    public bool $onlyUnused = true;

    public function mount(string $request): void
    {
        $this->requestId = $request;
        $this->source = in_array($this->source, ['pool', 'bank'], true) ? $this->source : 'pool';
    }

    public function select(string $key): void
    {
        $this->selected = $this->selected === $key ? '' : $key;
    }

    public function place(string $questionId): void
    {
        if ($this->selected !== '') {
            $this->send(['placements' => [$this->selected => $questionId]], __('Placed in Q:k', ['k' => $this->selected]));
        }
    }

    public function clear(string $key): void
    {
        $this->send(['placements' => [$key => null]]);
    }

    public function toggleLock(string $key): void
    {
        $places = collect($this->data()['places']);
        $locked = $places->where('locked', true)->pluck('key')->map(fn ($k) => (string) $k);
        $locked = $locked->contains($key) ? $locked->reject(fn ($k) => $k === $key) : $locked->push($key);

        $this->send(['locked' => $locked->values()->all()]);
    }

    public function autoFill(): void
    {
        $this->send(['fill' => true], __('Empty places filled'), function (array $data): void {
            if ($data['short'] !== []) {
                $this->toast('warning', __('Not enough questions for Q:k', ['k' => implode(', Q', $data['short'])]), __('Place one by hand, or compose from the whole bank.'));
            }
        });
    }

    public function samples(): void
    {
        $this->callApi(fn () => $this->api()->post('paper-requests/'.$this->requestId.'/build', ['mode' => 'variants', 'base_paper_id' => $this->paper, 'count' => 2]), onSuccess: fn () => $this->toast('success', __('Two equivalent samples made'), __('Same pattern, same unit and CO per place, different questions. Locked places are kept.')));
    }

    public function finalise(): void
    {
        $this->callApi(fn () => $this->api()->post('paper-requests/'.$this->requestId.'/finalise', ['paper_id' => $this->paper]), onSuccess: function (): void {
            $this->toast('success', __('Final paper chosen'), __('It is now with the exam cell for review and sealing.'));
            $this->redirectRoute('paper-setting.show', $this->requestId, navigate: true);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(array $payload, ?string $done = null, ?callable $after = null): void
    {
        $body = [...$payload, 'source' => $this->source, ...($this->paper !== '' ? ['paper_id' => $this->paper] : [])];

        $this->callApi(fn () => $this->api()->post('paper-requests/'.$this->requestId.'/compose', $body), onSuccess: function ($response) use ($done, $after): void {
            $data = (array) $response->data();
            $this->paper = $data['paper']['id'];

            if ($done !== null) {
                $this->toast('success', $done);
            }

            if ($after !== null) {
                $after($data);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        $query = $this->paper !== '' ? ['paper' => $this->paper] : ['source' => $this->source];

        return (array) $this->api()->withoutCache(fn () => $this->api()->get('paper-requests/'.$this->requestId.'/composer', $query))->data();
    }

    public function render(): View
    {
        $d = $this->data();
        $this->source = $d['source'];
        $questions = collect($d['questions'])->keyBy('id');
        $used = collect($d['places'])->pluck('question')->filter()->all();
        $place = $this->selected !== '' ? collect($d['places'])->first(fn ($p) => (string) $p['key'] === $this->selected) : null;
        $candidates = $place === null ? collect() : $questions
            ->filter(fn ($q) => in_array($place['key'], $q['fits'], false))
            ->reject(fn ($q) => $this->onlyUnused && in_array($q['id'], $used, true) && $q['id'] !== $place['question'])
            ->filter(fn ($q) => $this->unitFilter === '' || (string) $q['unit'] === $this->unitFilter);

        return view('livewire.paper-setting.composer', [
            'd' => $d, 'questions' => $questions, 'place' => $place, 'candidates' => $candidates->values(),
            'sections' => collect($d['places'])->groupBy('section'),
            'filled' => count($used), 'total' => count($d['places']),
        ]);
    }
}
