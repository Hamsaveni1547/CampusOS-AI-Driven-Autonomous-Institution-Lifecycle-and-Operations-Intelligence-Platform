<?php

namespace App\Livewire\Timetable;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Day × period grid for one section. Clicking a cell places or edits a class; clashes are refused by the API.
 */
#[Layout('layouts::app')]
class Builder extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $timetableId = '';

    public ?string $entryId = null;

    /** @var array<string, mixed> day and period can be changed to move the class; lab_batch_id empty = whole section */
    public array $cell = ['day_of_week' => 1, 'time_slot_id' => '', 'offering_section_id' => '', 'employee_id' => '', 'room_id' => '', 'component' => 'theory', 'lab_batch_id' => ''];

    public function mount(string $timetable): void
    {
        $this->timetableId = $timetable;
    }

    /** @return array<string, mixed> */
    private function timetable(): array
    {
        return (array) $this->api()->get('timetables/'.$this->timetableId)->data();
    }

    /**
     * Open a period: an existing class (`$entryId`, or the only class there), or a new one. `$batch` = start a lab
     * for one lab batch in a period where other batches already have theirs.
     */
    public function openCell(int $day, string $slotId, ?string $entryId = null, bool $batch = false): void
    {
        $entries = collect($this->timetable()['entries'])->filter(fn (array $entry) => $entry['day_of_week'] === $day && $entry['slot_id'] === $slotId);
        $existing = $batch ? null : ($entryId !== null ? $entries->firstWhere('id', $entryId) : ($entries->count() === 1 ? $entries->first() : null));
        $this->entryId = $existing['id'] ?? null;
        $this->cell = [
            'day_of_week' => $day,
            'time_slot_id' => $slotId,
            'offering_section_id' => (string) ($existing['class_id'] ?? ''),
            'employee_id' => (string) ($existing['teacher']['id'] ?? ''),
            'room_id' => (string) ($existing['room']['id'] ?? ''),
            'component' => (string) ($existing['component'] ?? ($batch ? 'lab' : 'theory')),
            'lab_batch_id' => (string) ($existing['lab_batch']['id'] ?? ''),
        ];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'cell-form');
    }

    /**
     * Only labs can belong to one lab batch.
     */
    public function updatedCellComponent(): void
    {
        if ($this->cell['component'] !== 'lab') {
            $this->cell['lab_batch_id'] = '';
        }
    }

    public function updatedCellOfferingSectionId(): void
    {
        $this->cell['employee_id'] = '';
    }

    public function saveCell(): void
    {
        $this->validate([
            'cell.offering_section_id' => 'required|string',
            'cell.component' => 'required|in:theory,lab,tutorial',
            'cell.day_of_week' => 'required|integer|between:1,7',
            'cell.time_slot_id' => 'required|string',
        ]);

        $data = [
            'day_of_week' => (int) $this->cell['day_of_week'],
            'time_slot_id' => $this->cell['time_slot_id'],
            'offering_section_id' => $this->cell['offering_section_id'],
            'room_id' => $this->cell['room_id'] ?: null,
            'component' => $this->cell['component'],
            'lab_batch_id' => $this->cell['lab_batch_id'] ?: null,
        ];

        if ($this->cell['employee_id'] !== '') {
            $data['employee_id'] = $this->cell['employee_id'];
        }

        $this->callApi(
            fn () => $this->entryId ? $this->api()->patch('timetable-entries/'.$this->entryId, $data) : $this->api()->post('timetables/'.$this->timetableId.'/entries', $data),
            fieldMap: ['offering_section_id' => 'cell.offering_section_id', 'employee_id' => 'cell.employee_id', 'room_id' => 'cell.room_id', 'lab_batch_id' => 'cell.lab_batch_id', 'day_of_week' => 'cell.day_of_week', 'time_slot_id' => 'cell.time_slot_id'],
            onSuccess: function ($response): void {
                $this->dispatch('close-dialog', 'cell-form');
                $warnings = (array) $response->data('warnings', []);

                if ($warnings !== []) {
                    $this->toast('warning', __('Saved, with a warning'), implode(' ', $warnings));
                }
            },
        );
    }

    public function clearCell(): void
    {
        if ($this->entryId === null) {
            return;
        }

        $this->callApi(fn () => $this->api()->delete('timetable-entries/'.$this->entryId), onSuccess: fn () => $this->dispatch('close-dialog', 'cell-form'));
    }

    public function toggleLock(): void
    {
        $entry = collect($this->timetable()['entries'])->firstWhere('id', $this->entryId);

        if ($entry === null) {
            return;
        }

        $this->callApi(fn () => $this->api()->post('timetable-entries/'.$this->entryId.'/lock', ['locked' => ! ($entry['is_locked'] ?? false)]), onSuccess: function (): void {
            $this->dispatch('close-dialog', 'cell-form');
            $this->toast('success', __('Saved'), __('Locked periods stay when the timetable is generated again.'));
        });
    }

    public function publish(): void
    {
        $this->callApi(fn () => $this->api()->post('timetables/'.$this->timetableId.'/publish'), onSuccess: fn () => $this->toast('success', __('Timetable published'), __('Students and teachers can see it now.')));
    }

    public function unpublish(): void
    {
        $this->callApi(fn () => $this->api()->post('timetables/'.$this->timetableId.'/unpublish'), onSuccess: fn () => $this->toast('success', __('Back to draft')));
    }

    public function render(): View
    {
        $timetable = $this->timetable();
        $class = collect($timetable['classes'])->firstWhere('id', $this->cell['offering_section_id']);

        return view('livewire.timetable.builder', [
            'timetable' => $timetable,
            // A period holds one class for the whole section, or one lab per lab batch.
            'grid' => collect($timetable['entries'])->groupBy(fn (array $entry) => $entry['day_of_week'].'-'.$entry['slot_id']),
            'batchOptions' => collect($timetable['lab_batches'] ?? [])->mapWithKeys(fn (array $b) => [$b['id'] => $b['name'].' ('.$b['students'].')'])->all(),
            'slotOptions' => collect($timetable['slots'])->where('is_break', false)->mapWithKeys(fn (array $s) => [$s['id'] => $s['label'].' · '.$s['starts_at']])->all(),
            'clashIds' => collect($timetable['clashes'])->pluck('entry_id')->all(),
            'days' => collect($timetable['working_days'])->mapWithKeys(fn (int $day) => [$day => now()->startOfWeek()->addDays($day - 1)->translatedFormat('D')])->all(),
            'classOptions' => collect($timetable['classes'])->mapWithKeys(fn (array $c) => [$c['id'] => $c['course']['code'].' · '.$c['course']['title']])->all(),
            'teacherOptions' => collect($class['teachers'] ?? [])->mapWithKeys(fn (array $t) => [$t['id'] => $t['name'].' ('.$t['component'].')'])->all(),
            'rooms' => collect($this->api()->endpoint('rooms')->page(['status' => 'active'], ['per_page' => 200])->items)->mapWithKeys(fn (array $r) => [$r['id'] => $r['code'].($r['name'] ? ' · '.$r['name'] : '').' ('.$r['capacity'].')'])->all(),
            'can' => ['manage' => $this->can('timetable.manage') && $timetable['status'] === 'draft', 'publish' => $this->can('timetable.publish')],
        ])->title($timetable['section']['batch'].' '.$timetable['section']['name']);
    }
}
