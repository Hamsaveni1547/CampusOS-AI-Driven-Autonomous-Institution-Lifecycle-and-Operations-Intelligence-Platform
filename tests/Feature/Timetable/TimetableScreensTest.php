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
            self::API.'programmes*' => Http::response(['data' => [['id' => 'pr1', 'code' => 'BE-AIDS', 'name' => 'B.E. AI & DS']]]),
            self::API.'employees/e1/availability' => fn (Request $r) => Http::response(['data' => ['employee' => ['id' => 'e1', 'name' => 'Dr. Rao'], 'days' => [1, 2], 'slots' => [['id' => 'p1', 'label' => 'P1', 'starts_at' => '09:00', 'ends_at' => '10:00', 'is_break' => false]], 'unavailable' => $r->method() === 'GET' ? [['day' => 1, 'slot_id' => 'p1']] : []]]),
            self::API.'employees*' => Http::response(['data' => [['id' => 'e1', 'name' => 'Dr. Rao', 'employee_code' => 'E1', 'department' => ['name' => 'AI & DS']]], 'meta' => ['total' => 1]]),
            self::API.'timetable-generations' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => ['id' => 'g1', 'term' => 'Odd 2026', 'department' => 'AI & DS', 'seed' => 42, 'options' => [], 'report' => $report, 'created_at' => now()->toIso8601String()]], 201) : Http::response(['data' => []]),
            self::API.'academic-years*' => Http::response(['data' => [['id' => 'y1', 'name' => '2026-27', 'is_current' => true]]]),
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

    public function test_semester_generation_previews_and_reports_lab_batches_and_warnings(): void
    {
        $warnings = [
            'workload' => ['Dr. Rao would teach 20 hours a week; the limit is 18.'],
            'syllabus' => [['message' => '22AI51 BE-AIDS 2025 A: the syllabus needs 60 h, about 5 a week over 13 teaching weeks, but 3 a week are allocated (39 h).']],
            'rooms' => ['BE-AIDS 2025 A has 3 lab batches but there are only 2 laboratories.'],
        ];
        $preview = [
            'term' => ['working_days' => 78, 'holidays' => 3, 'weeks' => 13], 'periods_per_week' => 36, 'working_days' => [1, 2, 3, 4, 5, 6],
            'rooms' => ['classrooms' => 4, 'laboratories' => 2], 'warnings' => $warnings,
            'sections' => [['id' => 's1', 'name' => 'BE-AIDS 2025 A', 'students' => 60, 'published' => false, 'lab_batches' => [['name' => 'B1', 'students' => 20], ['name' => 'B2', 'students' => 20], ['name' => 'B3', 'students' => 20]],
                'classes' => [['course' => '22AI51 DBMS', 'teachers' => [['name' => 'Dr. Rao', 'component' => 'theory', 'weekly_hours' => 3]]]]]],
        ];
        $report = ['placed' => 18, 'required' => 20, 'quality' => 90, 'duration_ms' => 400, 'skipped' => [], 'warnings' => $warnings, 'sections' => [
            ['section' => 'BE-AIDS 2025 A', 'timetable_id' => 'tt1', 'placed' => 18, 'required' => 20, 'lab_batches' => ['B1', 'B2', 'B3'], 'unplaced' => [['course' => 'Lab session (B1: 22AIL55, B2: 22AIL56, B3: 22AIL55)', 'component' => 'lab', 'teacher' => 'Dr. Rao', 'periods' => 2, 'reason' => 'Two lab batches would need the same teacher at the same time: allocate one lab teacher per batch for this course.']]],
        ]];
        Http::fake([
            self::API.'terms*' => Http::response(['data' => [['id' => 't1', 'name' => 'Odd 2026', 'is_current' => true, 'starts_on' => '2026-08-01']]]),
            self::API.'departments*' => Http::response(['data' => [['id' => 'd1', 'code' => 'AIDS', 'name' => 'AI & DS']]]),
            self::API.'programmes*' => Http::response(['data' => [['id' => 'pr1', 'code' => 'BE-AIDS', 'name' => 'B.E. AI & DS']]]),
            self::API.'employees*' => Http::response(['data' => [], 'meta' => ['total' => 0]]),
            self::API.'academic-years*' => Http::response(['data' => [['id' => 'y1', 'name' => '2026-27', 'is_current' => true]]]),
            self::API.'timetable-generations/readiness*' => Http::response(['data' => ['ready' => true, 'errors' => 0, 'warnings' => 1, 'checks' => [['key' => 'students', 'title' => 'Students', 'ok' => true, 'items' => [['level' => 'warning', 'message' => 'Lab batches have not been configured for Section B.']]]]]]),
            self::API.'timetable-generations/preview*' => Http::response(['data' => $preview]),
            self::API.'timetable-generations' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => ['id' => 'g2', 'term' => 'Odd 2026', 'department' => 'AI & DS', 'seed' => 5, 'options' => [], 'report' => $report, 'created_at' => now()->toIso8601String()]], 201) : Http::response(['data' => []]),
        ]);

        Livewire::test(Generate::class)
            ->set('form.programme_id', 'pr1')->set('form.semester', '5')
            ->call('loadPreview')->assertHasNoErrors()
            ->assertSee('13 teaching weeks (78 working days, 3 holidays)')
            ->assertSee('B3 · 20')->assertSee('22AI51 DBMS: Dr. Rao (theory 3h)')
            ->assertSee('Dr. Rao would teach 20 hours a week; the limit is 18.')
            ->assertSee('the syllabus needs 60 h')
            ->assertSee('only 2 laboratories')->assertSee('Lab batches have not been configured for Section B.')
            ->call('generate')->assertHasNoErrors()
            ->assertSee('18 / 20')->assertSee('lab batches B1, B2, B3')->assertSee('allocate one lab teacher per batch');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'timetable-generations/preview') && $r['programme_id'] === 'pr1' && $r['semester'] === 5 && ! isset($r['department_id']));
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'timetable-generations') && $r['programme_id'] === 'pr1' && $r['semester'] === 5);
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
        Http::fake([
            self::API.'slot-templates' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => []], 201) : Http::response(['data' => []]),
            self::API.'timetable-view/targets' => Http::response(['data' => ['section' => [], 'teacher' => [], 'room' => [], 'limited_to_department' => false]]),
            self::API.'departments*' => Http::response(['data' => [['id' => 'd1', 'code' => 'CSE', 'name' => 'Computer Science']]]),
        ]);

        Livewire::test(Periods::class)
            ->call('edit')
            ->assertSee('Department')->assertSee('College-wide')
            ->set('form.name', 'Regular day')
            ->set('form.department_id', 'd1')
            ->call('addSlot', true)
            ->assertSet('form.slots.1', ['label' => 'Break', 'starts_at' => '10:00', 'ends_at' => '10:15', 'is_break' => true])
            ->call('addSlot', false)
            ->assertSet('form.slots.2.label', 'P2')
            ->assertSet('form.slots.2.starts_at', '10:15')
            ->call('save')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['department_id'] === 'd1' && $r['working_days'] === [1, 2, 3, 4, 5, 6] && count($r['slots']) === 3 && $r['slots'][1]['is_break'] === true);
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

    public function test_builder_shows_every_lab_batch_in_a_period_and_moves_a_class(): void
    {
        $lab = fn (string $id, string $batch, string $code, string $teacher, string $room) => [...$this->entry(), 'id' => $id, 'class_id' => 'os2', 'course' => ['code' => $code, 'title' => 'Lab'], 'component' => 'lab',
            'teacher' => ['id' => $teacher, 'name' => $teacher === 'e1' ? 'Dr. Kavya' : 'Dr. Ravi'], 'room' => ['id' => $room, 'code' => $room === 'r2' ? 'L-201' : 'L-202'], 'lab_batch' => ['id' => 'lb'.substr($batch, 1), 'name' => $batch]];
        $timetable = [...$this->timetable('draft', [$lab('en1', 'B1', '21CSL55', 'e1', 'r2'), $lab('en2', 'B2', '21CSL56', 'e2', 'r3')]),
            'lab_batches' => [['id' => 'lb1', 'name' => 'B1', 'students' => 20], ['id' => 'lb2', 'name' => 'B2', 'students' => 20], ['id' => 'lb3', 'name' => 'B3', 'students' => 20]],
            'classes' => [['id' => 'os2', 'course' => ['code' => '21CSL55', 'title' => 'DBMS Lab'], 'teachers' => [['id' => 'e1', 'name' => 'Dr. Kavya', 'component' => 'lab']]]]];
        Http::fake([
            self::API.'rooms*' => Http::response(['data' => [], 'meta' => ['total' => 0]]),
            self::API.'timetable-entries/en1' => Http::response(['data' => [...$timetable, 'warnings' => ['Dr. Kavya now has 6 periods that day; the limit is 5.']]]),
            self::API.'timetables/tt1' => Http::response(['data' => $timetable]),
        ]);

        $component = Livewire::test(Builder::class, ['timetable' => 'tt1'])
            ->assertSee('B1 · 21CSL55')->assertSee('B2 · 21CSL56')->assertSee('Dr. Ravi')->assertSee('+ lab for another batch');

        // A third batch's lab in the same period.
        $component->call('openCell', 1, 'p1', null, true)
            ->assertSet('entryId', null)->assertSet('cell.component', 'lab')->assertSet('cell.lab_batch_id', '');

        // Open B1's lab and move it to Tuesday: saved with a workload warning.
        $component->call('openCell', 1, 'p1', 'en1')
            ->assertSet('entryId', 'en1')->assertSet('cell.lab_batch_id', 'lb1')->assertSee('Lab batch')
            ->set('cell.day_of_week', 2)
            ->call('saveCell')->assertHasNoErrors()
            ->assertDispatched('toast', fn (string $event, array $params) => str_contains(json_encode($params), 'now has 6 periods'));

        // A theory class cannot keep a lab batch.
        $component->call('openCell', 1, 'p1', 'en2')->set('cell.component', 'theory')->assertSet('cell.lab_batch_id', '');

        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && str_ends_with($r->url(), 'timetable-entries/en1') && $r['day_of_week'] === 2 && $r['lab_batch_id'] === 'lb1' && $r['component'] === 'lab');
    }

    public function test_viewer_by_lab_batch_and_a_students_own_batch(): void
    {
        $batchLab = [...$this->entry(), 'id' => 'en9', 'course' => ['code' => '21CSL55', 'title' => 'DBMS Lab'], 'component' => 'lab', 'room' => ['id' => 'r2', 'code' => 'L-201'], 'lab_batch' => ['id' => 'lb1', 'name' => 'B1']];
        Http::fake([
            self::API.'timetable-view/targets' => Http::response(['data' => ['section' => [], 'lab_batch' => [['id' => 'lb1', 'label' => 'BE-CSE 2026 · A · B1', 'mine' => false]], 'teacher' => [], 'room' => [['id' => 'r2', 'label' => 'L-201 · laboratory', 'mine' => false, 'lab' => true]], 'limited_to_department' => false]]),
            self::API.'timetable-view/week*' => Http::response(['data' => ['term' => ['id' => 't1', 'name' => 'Odd 2026'], 'entries' => [$this->entry(), $batchLab]]]),
            self::API.'timetable-view/day*' => Http::response(['data' => ['date' => '2026-11-02', 'periods' => []]]),
            self::API.'timetables*' => Http::response(['data' => []]),
            self::API.'employees*' => Http::response(['data' => [], 'meta' => ['total' => 0]]),
        ]);

        Livewire::test(Viewer::class)
            ->assertSee('Lab batch')->assertSee('Room or lab')
            ->set('by', 'lab_batch')->set('target', 'lb1')
            ->assertSee('21CSL55 · DBMS Lab')->assertSee('Batch B1')->assertSee('L-201')
            // The published lab batch timetable prints as a PDF.
            ->assertSee('Download PDF')->assertSee(e(route('documents.list-pdf', ['timetable', 'by' => 'lab_batch', 'lab_batch_id' => 'lb1'])), false)
            ->set('by', 'room')->set('target', 'r2')->assertDontSee('Download PDF');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'timetable-view/week') && ($r['filter']['lab_batch'] ?? null) === 'lb1');

        $this->signIn(['permissions' => [], 'roles' => ['student']]);
        Http::fake([self::API.'me/timetable*' => Http::response(['data' => ['as' => 'student', 'lab_batch' => 'B1', 'date' => '2026-11-02', 'today' => [], 'week' => ['term' => ['id' => 't1', 'name' => 'Odd 2026'], 'entries' => [$batchLab]]]])]);
        Livewire::test(MyTimetable::class)->assertSee('your lab batch B1')->assertSee('Batch B1');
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
