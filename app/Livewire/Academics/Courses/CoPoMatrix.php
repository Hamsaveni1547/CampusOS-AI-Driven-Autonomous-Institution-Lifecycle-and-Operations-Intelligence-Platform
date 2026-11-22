<?php

namespace App\Livewire\Academics\Courses;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * CO–PO mapping of a course: how strongly each course outcome supports each programme outcome (– none, 1 low,
 * 2 medium, 3 high), with the average per PO. Programme outcomes start from the NBA PO1–PO12 plus PSOs.
 */
#[Layout('layouts::app')]
#[Title('CO–PO mapping')]
class CoPoMatrix extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $courseId = '';

    #[Url(except: '')]
    public string $programme = '';

    /** @var array<string, array<string, int>> co id => po id => level */
    public array $levels = [];

    /** @var list<array{code: string, title: string}> programme-specific outcomes being renamed */
    public array $psos = [];

    public function mount(string $course): void
    {
        $this->courseId = $course;
        $this->useMatrix($this->data());
    }

    public function updatedProgramme(): void
    {
        $this->useMatrix($this->data());
    }

    public function loadDefaults(): void
    {
        $this->callApi(fn () => $this->api()->post('programmes/'.$this->data()['programme']['id'].'/outcomes/defaults'), onSuccess: function (): void {
            $this->useMatrix($this->data());
            $this->toast('success', __('PO1–PO12 and two PSOs added. Rename the PSOs for this programme.'));
        });
    }

    public function savePsos(): void
    {
        $d = $this->data();
        $outcomes = [
            ...collect($d['pos'])->where('is_specific', false)->map(fn (array $p) => ['code' => $p['code'], 'title' => $p['title'], 'description' => $p['description']])->values()->all(),
            ...array_map(fn (array $p) => ['code' => $p['code'], 'title' => $p['title'], 'is_specific' => true], array_values(array_filter($this->psos, fn (array $p) => trim($p['title']) !== ''))),
        ];

        $this->callApi(fn () => $this->api()->put('programmes/'.$d['programme']['id'].'/outcomes', ['outcomes' => $outcomes]), onSuccess: function (): void {
            $this->useMatrix($this->data());
            $this->toast('success', __('Programme outcomes saved'));
        });
    }

    public function addPso(): void
    {
        $this->psos[] = ['code' => 'PSO'.(count($this->psos) + 1), 'title' => ''];
    }

    public function save(): void
    {
        $cells = [];

        foreach ($this->levels as $co => $row) {
            foreach ($row as $po => $level) {
                $cells[] = ['co' => $co, 'po' => $po, 'level' => (int) $level];
            }
        }

        $this->callApi(fn () => $this->api()->put('courses/'.$this->courseId.'/co-po', ['programme_id' => $this->data()['programme']['id'], 'cells' => $cells]), onSuccess: function ($response): void {
            $this->useMatrix((array) $response->data());
            $this->toast('success', __('CO–PO mapping saved'));
        });
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private function useMatrix(array $d): void
    {
        $this->programme = (string) ($d['programme']['id'] ?? '');
        $this->levels = [];

        foreach ($d['cos'] as $co) {
            foreach ($d['pos'] as $po) {
                $this->levels[$co['id']][$po['id']] = 0;
            }
        }

        foreach ($d['cells'] as $cell) {
            $this->levels[$cell['co']][$cell['po']] = (int) $cell['level'];
        }

        $this->psos = collect($d['pos'])->where('is_specific', true)->map(fn (array $p) => ['code' => $p['code'], 'title' => $p['title']])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return (array) $this->api()->withoutCache(fn () => $this->api()->get('courses/'.$this->courseId.'/co-po', array_filter(['programme' => $this->programme])))->data();
    }

    public function render(): View
    {
        $d = $this->data();
        // Live average per PO from what is ticked now (before saving).
        $averages = collect($d['pos'])->mapWithKeys(function (array $po) {
            $set = collect($this->levels)->map(fn (array $row) => (int) ($row[$po['id']] ?? 0))->filter();

            return [$po['id'] => $set->isEmpty() ? null : round($set->avg(), 2)];
        })->all();

        return view('livewire.academics.courses.co-po-matrix', [
            'd' => $d, 'averages' => $averages, 'programmeOptions' => collect($d['programmes'])->mapWithKeys(fn (array $p) => [$p['id'] => $p['name']])->all(), 'canManage' => $this->can('assessment.schemes.manage'),
        ])->title(__('CO–PO mapping · :c', ['c' => $d['course']['code']]));
    }
}
