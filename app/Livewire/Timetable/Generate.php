<?php

namespace App\Livewire\Timetable;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Timetable generator: build clash-free drafts for a department, set teacher availability, and see utilisation.
 */
#[Layout('layouts::app')]
#[Title('Generate timetables')]
class Generate extends Component
{
    use InteractsWithApi;

    #[Url(except: 'generate')]
    public string $tab = 'generate';

    /** @var array<string, mixed> */
    public array $form = ['term_id' => '', 'department_id' => '', 'overwrite' => true, 'max_per_day' => 5, 'seed' => ''];

    /** @var array<string, mixed>|null last run */
    public ?array $result = null;

    #[Url(except: '')]
    public string $teacher = '';

    /** @var array<string, bool> "day:slotId" => unavailable */
    public array $cells = [];

    public string $usage = 'teacher';

    public function mount(): void
    {
        $this->form['term_id'] = (string) array_key_first(app(Lookups::class)->terms());
    }

    public function generate(): void
    {
        $this->validate(['form.term_id' => 'required|string', 'form.max_per_day' => 'required|integer|min:2|max:8', 'form.seed' => 'nullable|integer|min:1|max:999999']);
        $data = [
            'term_id' => $this->form['term_id'], 'department_id' => $this->form['department_id'] ?: null, 'overwrite' => (bool) $this->form['overwrite'],
            'max_per_day' => (int) $this->form['max_per_day'], 'seed' => $this->form['seed'] !== '' ? (int) $this->form['seed'] : null,
        ];

        $this->callApi(fn () => $this->api()->post('timetable-generations', $data), fieldMap: ['max_per_day' => 'form.max_per_day', 'seed' => 'form.seed'], onSuccess: function ($response): void {
            $this->result = (array) $response->data();
            $this->toast('success', __(':p of :r periods placed', ['p' => $this->result['report']['placed'], 'r' => $this->result['report']['required']]));
        });
    }

    public function show(string $id): void
    {
        $this->result = (array) $this->api()->get('timetable-generations/'.$id)->data();
    }

    public function updatedTeacher(): void
    {
        $this->cells = [];

        if ($this->teacher !== '') {
            foreach ($this->availability()['unavailable'] as $cell) {
                $this->cells[$cell['day'].':'.$cell['slot_id']] = true;
            }
        }
    }

    public function saveAvailability(): void
    {
        $cells = collect($this->cells)->filter()->keys()->map(function (string $key): array {
            [$day, $slot] = explode(':', $key, 2);

            return ['day' => (int) $day, 'slot_id' => $slot];
        })->values()->all();

        $this->callApi(fn () => $this->api()->put('employees/'.$this->teacher.'/availability', ['cells' => $cells]), onSuccess: fn () => $this->toast('success', __('Availability saved'), __('The generator will not place this teacher in the marked periods.')));
    }

    /**
     * @return array<string, mixed>
     */
    private function availability(): array
    {
        return (array) $this->api()->withoutCache(fn () => $this->api()->get('employees/'.$this->teacher.'/availability'))->data();
    }

    public function render(): View
    {
        $lookups = app(Lookups::class);

        return view('livewire.timetable.generate', [
            'terms' => $lookups->terms(),
            'departments' => $lookups->departments(),
            'teachers' => collect($lookups->teachers())->mapWithKeys(fn (array $t) => [$t['value'] => $t['label']])->all(),
            'history' => $this->tab === 'generate' ? (array) $this->api()->withoutCache(fn () => $this->api()->get('timetable-generations'))->data() : [],
            'grid' => $this->tab === 'availability' && $this->teacher !== '' ? $this->availability() : null,
            'usageData' => $this->tab === 'usage' && $this->form['term_id'] !== '' ? (array) $this->api()->withoutCache(fn () => $this->api()->get('timetable-reports/utilisation', array_filter(['term_id' => $this->form['term_id'], 'type' => $this->usage, 'department_id' => $this->form['department_id'] ?: null])))->data() : null,
        ]);
    }
}
