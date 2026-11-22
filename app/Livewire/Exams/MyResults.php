<?php

namespace App\Livewire\Exams;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The student's published results with grades, SGPA and CGPA, and revaluation requests.
 */
#[Layout('layouts::app')]
#[Title('My results')]
class MyResults extends Component
{
    use InteractsWithApi;

    /** Semester shown (its number, or the term name for results without one); empty = the latest. */
    #[Url(as: 'semester', except: '')]
    public string $semester = '';

    /** @var array<string, string> */
    public array $request = ['registration_id' => '', 'course' => '', 'reason' => ''];

    public function openRevaluation(string $id, string $course): void
    {
        $this->request = ['registration_id' => $id, 'course' => $course, 'reason' => ''];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'revaluation-request');
    }

    public function requestRevaluation(): void
    {
        $this->validate(['request.reason' => 'required|string|max:500']);

        $this->callApi(fn () => $this->api()->post('me/revaluation-requests', ['registration_id' => $this->request['registration_id'], 'reason' => $this->request['reason']]), fieldMap: ['reason' => 'request.reason'], onSuccess: function (): void {
            $this->dispatch('close-dialog', 'revaluation-request');
            $this->toast('success', __('Revaluation requested'));
        });
    }

    public function render(): View
    {
        $data = (array) $this->api()->get('me/results')->data();
        // One entry per semester (regular and supplementary exams of that semester together), oldest first.
        $semesters = collect($data['results'] ?? [])
            ->sortBy(fn (array $r) => sprintf('%02d-%s', $r['semester'] ?? 99, $r['cycle']['published_at'] ?? ''))
            ->groupBy(fn (array $r) => (string) ($r['semester'] ?? $r['term'] ?? ''));
        $key = $semesters->has($this->semester) ? $this->semester : (string) ($semesters->keys()->last() ?? '');

        return view('livewire.exams.my-results', [
            'data' => $data,
            'semesters' => $semesters->map(fn ($results, $k) => is_numeric($k) ? __('Semester :n', ['n' => $k]) : $k)->all(),
            'selected' => $key,
            'results' => $semesters->get($key, collect())->values()->all(),
            'trend' => $semesters->map(fn ($results) => $results->last()['sgpa'] ?? null)->all(),
        ]);
    }
}
