<?php

namespace Tests\Feature\Timetable;

use App\Livewire\Timetable\Builder;
use App\Livewire\Timetable\Generate;
use App\Livewire\Timetable\MyTimetable;
use App\Livewire\Timetable\Periods;
use App\Livewire\Timetable\Viewer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class TimetableScreensTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
        $this->signIn(['permissions' => ['timetable.view', 'timetable.manage', 'timetable.publish', 'timetable.adjust'], 'roles' => ['hod']]);
    }

    /**
     * @return array<string, mixed>
     */
    private function timetable(string $status = 'draft', array $entries = []): array
    {
        return [
            'id' => 'tt1', 'term' => ['id' => 't1', 'name' => 'Odd 2026'], 'section' => ['id' => 's1', 'name' => 'A', 'batch' => 'BE-CSE 2026'], 'template' => ['id' => 'st1', 'name' => 'Regular day'],
            'status' => $status, 'version' => 1, 'periods_count' => count($entries), 'published_by' => null, 'published_at' => null,
            'slots' => [['id' => 'p1', 'position' => 1, 'label' => 'P1', 'starts_at' => '09:00', 'ends_at' => '10:00', 'is_break' => false], ['id' => 'br', 'position' => 2, 'label' => 'Break', 'starts_at' => '10:00', 'ends_at' => '10:15', 'is_break' => true]],
            'working_days' => [1, 2],
            'entries' => $entries,
            'classes' => [['id' => 'os1', 'course' => ['code' => '21CS51', 'title' => 'DBMS'], 'teachers' => [['id' => 'e1', 'name' => 'Dr. Kavya', 'component' => 'theory']]]],
            'planned_hours' => [['class_id' => 'os1', 'course' => '21CS51 · DBMS', 'planned' => count($entries), 'allocated' => 4]],
            'clashes' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(): array
    {
        return ['id' => 'en1', 'day_of_week' => 1, 'slot_id' => 'p1', 'class_id' => 'os1', 'course' => ['code' => '21CS51', 'title' => 'DBMS'], 'section' => 'BE-CSE 2026 A', 'component' => 'theory', 'teacher' => ['id' => 'e1', 'name' => 'Dr. Kavya'], 'room' => ['id' => 'r1', 'code' => 'B-101'], 'slot' => 'P1', 'starts_at' => '09:00', 'ends_at' => '10:00'];
    }

    public function test_generator_runs_and_reports_then_availability_and_utilisation(): void
    {
        $report = ['placed' => 70, 'required' => 72, 'quality' => 97, 'duration_ms' => 980, 'skipped' => [['section' => 'BE-CS 2023 A', 'reason' => 'Already published: unpublish it to regenerate.']], 'sections' => [
            ['section' => 'BE-AIDS 2025 A', 'timetable_id' => 'tt1', 'placed' => 16, 'required' => 18, 'unplaced' => [['course' => '22AI51 DBMS', 'component' => 'lab', 'teacher' => 'Dr. Rao', 'periods' => 2, 'reason' => 'No free laboratory big enough at the free times.']]],
        ]];
        Http::fake([
            self::API.'terms*' => Http::response(['data' => [['id' => 't1', 'name' => 'Odd 2026', 'is_current' => true, 'starts_on' => '2026-08-01']]]),
            self::API.'departments*' => Http::response(['data' => [['id' => 'd1', 'code' => 'AIDS', 'name' => 'AI & DS']]]),
            self::API.'employees/e1/availability' => fn (Request $r) => Http::response(['data' => ['employee' => ['id' => 'e1', 'name' => 'Dr. Rao'], 'days' => [1, 2], 'slots' => [['id' => 'p1', 'label' => 'P1', 'starts_at' => '09:00', 'ends_at' => '10:00', 'is_break' => false]], 'unavailable' => $r->method() === 'GET' ? [['day' => 1, 'slot_id' => 'p1']] : []]]),
            self::API.'employees*' => Http::response(['data' => [['id' => 'e1', 'name' => 'Dr. Rao', 'employee_code' => 'E1', 'department' => ['name' => 'AI & DS']]], 'meta' => ['total' => 1]]),
            self::API.'timetable-generations' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => ['id' => 'g1', 'term' => 'Odd 2026', 'department' => 'AI & DS', 'seed' => 42, 'options' => [], 'report' => $report, 'created_at' => now()->toIso8601String()]], 201) : Http::response(['data' => []]),
            self::API.'timetable-reports/utilisation*' => Http::response(['data' => ['capacity' => 36, 'rows' => [['id' => 'e1', 'name' => 'Dr. Rao', 'used' => 30, 'percent' => 83]]]]),
        ]);

        Livewire::test(Generate::class)
            ->set('form.department_id', 'd1')->set('form.seed', '42')
            ->call('generate')
            ->assertSee('70 / 72')->assertSee('No free laboratory big enough')->assertSee('Already published')
            ->set('tab', 'availability')->set('teacher', 'e1')
            ->assertSet('cells', ['1:p1' => true])
            ->set('cells.2:p1', true)
            ->call('saveAvailability')
            ->set('tab', 'usage')
            ->assertSee('Dr. Rao')->assertSee('30 · 83%');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'timetable-generations') && $r['department_id'] === 'd1' && $r['seed'] === 42 && $r['overwrite'] === true);
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['cells'] === [['day' => 1, 'slot_id' => 'p1'], ['day' => 2, 'slot_id' => 'p1']]);
    }

    public function test_builder_locks_a_period(): void
    {
        Http::fake([
            self::API.'rooms*' => Http::response(['data' => [], 'meta' => ['total' => 0]]),
            self::API.'timetable-entries/en1/lock' => Http::response(['data' => ['id' => 'en1', 'is_locked' => true]]),
            self::API.'timetables/tt1' => Http::response(['data' => $this->timetable('draft', [[...$this->entry(), 'is_locked' => false, 'generated' => true]])]),
        ]);

        Livewire::test(Builder::class, ['timetable' => 'tt1'])->call('openCell', 1, 'p1')->assertSee('Lock')->call('toggleLock');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'en1/lock') && $r['locked'] === true);
    }

    public function test_period_template_editor_adds_slots_in_sequence(): void
    {
        Http::fake([self::API.'slot-templates' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => []], 201) : Http::response(['data' => []])]);

        Livewire::test(Periods::class)
            ->call('edit')
            ->set('form.name', 'Regular day')
            ->call('addSlot', true)
            ->assertSet('form.slots.1', ['label' => 'Break', 'starts_at' => '10:00', 'ends_at' => '10:15', 'is_break' => true])
            ->call('addSlot', false)
            ->assertSet('form.slots.2.label', 'P2')
            ->assertSet('form.slots.2.starts_at', '10:15')
            ->call('save')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['working_days'] === [1, 2, 3, 4, 5, 6] && count($r['slots']) === 3 && $r['slots'][1]['is_break'] === true);
    }

    public function test_builder_places_a_class_and_shows_clash_errors(): void
    {
        $saved = false;
        Http::fake([
            self::API.'rooms*' => Http::response(['data' => [['id' => 'r1', 'code' => 'B-101', 'name' => null, 'capacity' => 60]], 'meta' => ['total' => 1]]),
            self::API.'timetables/tt1/entries' => Http::sequence()
                ->push($this->apiError('The teacher is already booked then for BE-CSE 2026 B.', 'TEACHER_BUSY'), 409)
                ->push(['data' => []]),
            self::API.'timetables/tt1/publish' => Http::response(['data' => []]),
            self::API.'timetables/tt1' => function () use (&$saved) {
                return Http::response(['data' => $this->timetable('draft', $saved ? [$this->entry()] : [])]);
            },
        ]);

        $component = Livewire::test(Builder::class, ['timetable' => 'tt1'])
            ->assertSee('Break')
            ->assertSee('0 / 4')
            ->call('openCell', 1, 'p1')
            ->set('cell.offering_section_id', 'os1')->set('cell.room_id', 'r1')
            ->call('saveCell')
            ->assertSet('formError', 'The teacher is already booked then for BE-CSE 2026 B.')->assertSet('formErrorFor', 'saveCell');

        $saved = true;
        $component->call('saveCell')->assertHasNoErrors()->assertSee('Dr. Kavya')->assertSee('1 / 4')->call('publish');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'tt1/entries') && $r['day_of_week'] === 1 && $r['time_slot_id'] === 'p1' && $r['room_id'] === 'r1' && ! array_key_exists('employee_id', $r->data()));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'tt1/publish'));
    }

    public function test_viewer_shows_day_changes_and_assigns_a_substitute(): void
    {
        $day = [['entry_id' => 'en1', 'adjustment_id' => null, 'slot' => 'P1', 'starts_at' => '09:00', 'ends_at' => '10:00', 'class_id' => 'os1', 'course' => ['code' => '21CS51', 'title' => 'DBMS'], 'section' => 'BE-CSE 2026 A', 'teacher' => 'Dr. Kavya', 'room' => 'B-101', 'status' => 'scheduled', 'reason' => null],
            ['entry_id' => 'en2', 'adjustment_id' => 'ad1', 'slot' => 'P2', 'starts_at' => '10:15', 'ends_at' => '11:15', 'class_id' => 'os2', 'course' => ['code' => '21CS52', 'title' => 'AI'], 'section' => 'BE-CSE 2026 A', 'teacher' => 'Dr. Ravi', 'room' => null, 'status' => 'cancelled', 'reason' => 'Meeting']];
        Http::fake([
            self::API.'timetable-view/targets' => Http::response(['data' => ['section' => [['id' => 's1', 'label' => 'BE-CSE 2026 · A', 'mine' => false]], 'teacher' => [], 'room' => [], 'limited_to_department' => false]]),
            self::API.'employees*' => Http::response(['data' => [['id' => 'e2', 'name' => 'Dr. Ravi', 'employee_code' => 'E2', 'department' => null]], 'meta' => ['total' => 1]]),
            self::API.'timetable-view/week*' => Http::response(['data' => ['term' => ['id' => 't1', 'name' => 'Odd 2026'], 'entries' => [$this->entry()]]]),
            self::API.'timetable-view/day*' => Http::response(['data' => ['date' => '2026-11-02', 'periods' => $day]]),
            self::API.'timetables/tt1' => Http::response(['data' => $this->timetable('published', [$this->entry()])]),
            self::API.'timetables*' => Http::response(['data' => [$this->timetable('published')]]),
            self::API.'timetable-adjustments/ad1' => Http::response(['message' => 'ok']),
            self::API.'timetable-adjustments' => Http::response(['data' => ['id' => 'ad2', 'message' => 'Substitute assigned.']], 201),
        ]);

        Livewire::test(Viewer::class)
            ->set('target', 's1')->set('date', '2026-11-02')
            ->assertSee('Cancelled')
            ->assertSee('Meeting')
            ->assertSee(now()->startOfWeek()->translatedFormat('l'))
            ->call('openChange', 'en1', 'substituted')
            ->call('saveChange')
            ->assertHasErrors(['change.substitute_employee_id'])
            ->set('change.substitute_employee_id', 'e2')
            ->call('saveChange')
            ->assertHasNoErrors()
            ->call('undo', 'ad1');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'timetable-adjustments') && $r['entry_id'] === 'en1' && $r['type'] === 'substituted' && $r['date'] === '2026-11-02' && $r['substitute_employee_id'] === 'e2');
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), 'timetable-adjustments/ad1'));
    }

    public function test_faculty_open_their_own_class_in_their_department_without_hr_rights(): void
    {
        $this->signIn(['permissions' => ['timetable.view'], 'roles' => ['faculty']]);
        Http::preventStrayRequests();
        Http::fake([
            self::API.'timetable-view/targets' => Http::response(['data' => ['section' => [['id' => 's1', 'label' => 'BE-CSE 2026 · A', 'mine' => false], ['id' => 's2', 'label' => 'BE-CSE 2026 · B', 'mine' => true]], 'teacher' => [], 'room' => [], 'limited_to_department' => true]]),
            self::API.'timetable-view/week*' => Http::response(['data' => ['term' => ['id' => 't1', 'name' => 'Odd 2026'], 'entries' => [$this->entry()]]]),
            self::API.'timetable-view/day*' => Http::response(['data' => ['date' => '2026-11-02', 'periods' => []]]),
        ]);

        Livewire::test(Viewer::class)
            ->assertSet('target', 's2')
            ->assertSee('BE-CSE 2026 · B · my class')->assertSee('Showing your department')->assertSee('21CS51');

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'employees') || str_contains($r->url(), 'batches'));
    }

    public function test_my_timetable_for_a_student(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['student']]);
        Http::fake([self::API.'me/timetable*' => Http::response(['data' => ['as' => 'student', 'date' => '2026-11-02', 'today' => [['entry_id' => 'en1', 'adjustment_id' => null, 'slot' => 'P1', 'starts_at' => '09:00', 'ends_at' => '10:00', 'class_id' => 'os1', 'course' => ['code' => '21CS51', 'title' => 'DBMS'], 'section' => 'BE-CSE 2026 A', 'teacher' => 'Dr. Kavya', 'room' => 'B-101', 'status' => 'scheduled', 'reason' => null]], 'week' => ['term' => ['id' => 't1', 'name' => 'Odd 2026'], 'entries' => [$this->entry()]]]])]);

        Livewire::test(MyTimetable::class)
            ->assertSee('Dr. Kavya')
            ->assertDontSee('Substitute')
            ->call('shiftDay', 1)
            ->assertSet('date', now()->addDay()->toDateString());
    }

    public function test_timetable_pages_need_permission(): void
    {
        $this->fakeShell();

        $this->signIn(['permissions' => ['identity.users.view'], 'roles' => ['student']])->get(route('timetables.index'))->assertForbidden();
    }
}
