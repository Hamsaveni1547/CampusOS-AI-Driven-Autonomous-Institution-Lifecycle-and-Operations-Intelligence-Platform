<?php

namespace App\Livewire\Timetable;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Published week and one day by section, teacher or room; staff make day-to-day changes here.
 */
#[Layout('layouts::app')]
#[Title('Timetable')]
class Viewer extends Component
{
    use InteractsWithApi;

    #[Url(as: 'by', except: 'section')]
    public string $by = 'section';

    #[Url(as: 'id', except: '')]
    public string $target = '';

    #[Url(as: 'date', except: '')]
    public string $date = '';

    /** @var array<string, string> */
    public array $change = ['entry_id' => '', 'type' => 'cancelled', 'substitute_employee_id' => '', 'reason' => ''];

    /** @var array<string, string> */
    public array $extra = ['time_slot_id' => '', 'offering_section_id' => '', 'employee_id' => '', 'room_id' => '', 'reason' => ''];

    public function updatedBy(): void
    {
        $this->target = '';
    }

    private function day(): string
    {
        return $this->date !== '' ? $this->date : now()->toDateString();
    }

    public function openChange(string $entryId, string $type): void
    {
        $this->change = ['entry_id' => $entryId, 'type' => $type === 'substituted' ? 'substituted' : 'cancelled', 'substitute_employee_id' => '', 'reason' => ''];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'change-form');
    }

    public function saveChange(): void
    {
        $this->validate(['change.substitute_employee_id' => $this->change['type'] === 'substituted' ? 'required|string' : 'nullable']);

        $this->callApi(fn () => $this->api()->post('timetable-adjustments', [
            'entry_id' => $this->change['entry_id'],
            'date' => $this->day(),
            'type' => $this->change['type'],
            'substitute_employee_id' => $this->change['substitute_employee_id'] ?: null,
            'reason' => $this->change['reason'] ?: null,
        ]), fieldMap: ['substitute_employee_id' => 'change.substitute_employee_id', 'date' => 'change.reason'], onSuccess: function (): void {
            $this->dispatch('close-dialog', 'change-form');
            $this->toast('success', $this->change['type'] === 'cancelled' ? __('Class cancelled for the day') : __('Substitute assigned'));
        });
    }

    public function openExtra(): void
    {
        $this->extra = ['time_slot_id' => '', 'offering_section_id' => '', 'employee_id' => '', 'room_id' => '', 'reason' => ''];
        $this->resetErrorBag();
        $this->dispatch('open-dialog', 'extra-form');
    }

    public function saveExtra(): void
    {
        $this->validate(['extra.time_slot_id' => 'required|string', 'extra.offering_section_id' => 'required|string']);
        $timetable = collect($this->api()->endpoint('timetables')->all())->firstWhere('section.id', $this->target);

        $this->callApi(fn () => $this->api()->post('timetable-adjustments/extra', array_map(fn ($v) => $v === '' ? null : $v, $this->extra) + ['timetable_id' => $timetable['id'] ?? '', 'date' => $this->day()]),
            fieldMap: ['time_slot_id' => 'extra.time_slot_id', 'offering_section_id' => 'extra.offering_section_id', 'employee_id' => 'extra.employee_id'],
            onSuccess: function (): void {
                $this->dispatch('close-dialog', 'extra-form');
                $this->toast('success', __('Extra class added'));
            });
    }

    public function undo(string $adjustmentId): void
    {
        $this->callApi(fn () => $this->api()->delete('timetable-adjustments/'.$adjustmentId), onSuccess: fn () => $this->toast('success', __('Regular class restored')));
    }

    public function render(): View
    {
        $lookups = app(Lookups::class);
        // Sections, teachers and rooms this user may open (their department for HOD and faculty); own ones first.
        $all = (array) $this->api()->get('timetable-view/targets', memoize: true)->data();
        $list = collect($all[$this->by] ?? [])->sortByDesc('mine');
        $targets = $list->mapWithKeys(fn (array $t) => [$t['id'] => $t['label'].($t['mine'] ? ' · '.($this->by === 'teacher' ? __('me') : __('my class')) : '')])->all();

        if ($this->target === '' && ($mine = $list->firstWhere('mine', true)) !== null) {
            $this->target = $mine['id'];
        }

        $data = $this->target !== '' ? $this->api()->getMany([
            'week' => ['timetable-view/week', ['filter' => [$this->by => $this->target]]],
            'day' => ['timetable-view/day', ['filter' => [$this->by => $this->target], 'date' => $this->day()]],
        ]) : [];
        $canAdjust = $this->can('timetable.adjust');
        $timetable = $canAdjust && $this->by === 'section' && $this->target !== '' ? collect($this->api()->endpoint('timetables')->all())->firstWhere('section.id', $this->target) : null;
        $builder = $timetable !== null ? (array) $this->api()->get('timetables/'.$timetable['id'], memoize: true)->data() : null;

        // Published section, lab batch and teacher timetables print as A4 PDFs.
        $pdfQuery = match ($this->by) {
            'section' => ['by' => 'section', 'section_id' => $this->target],
            'lab_batch' => ['by' => 'lab_batch', 'lab_batch_id' => $this->target],
            'teacher' => ['by' => 'faculty', 'employee_id' => $this->target],
            default => null,
        };
        $week = isset($data['week']) ? (array) $data['week']->data() : null;
        $pdf = $pdfQuery === null || ($week['entries'] ?? []) === [] ? null
            : fn (bool $print) => route('documents.list-pdf', ['timetable', ...$pdfQuery, ...($print ? ['print' => 1] : [])]);

        return view('livewire.timetable.viewer', [
            'printUrl' => $pdf ? $pdf(true) : null,
            'downloadUrl' => $pdf ? $pdf(false) : null,
            // Rooms cover classrooms and laboratories (laboratories are marked in the list).
            'views' => ['section' => __('Section'), 'lab_batch' => __('Lab batch'), 'teacher' => __('Teacher'), 'room' => __('Room or lab')],
            'targets' => $targets,
            'limited' => (bool) ($all['limited_to_department'] ?? false),
            'week' => $week,
            'periods' => isset($data['day']) ? (array) $data['day']->data('periods', []) : [],
            'dayLabel' => Carbon::parse($this->day())->translatedFormat('l, d M Y'),
            'canAdjust' => $canAdjust,
            'teachers' => $canAdjust ? collect($lookups->teachers())->mapWithKeys(fn (array $t) => [$t['value'] => $t['label']])->all() : [],
            'extraSlots' => $builder === null ? [] : collect($builder['slots'])->where('is_break', false)->mapWithKeys(fn (array $s) => [$s['id'] => $s['label'].' · '.$s['starts_at']])->all(),
            'extraClasses' => $builder === null ? [] : collect($builder['classes'])->mapWithKeys(fn (array $c) => [$c['id'] => $c['course']['code'].' · '.$c['course']['title']])->all(),
        ]);
    }
}
