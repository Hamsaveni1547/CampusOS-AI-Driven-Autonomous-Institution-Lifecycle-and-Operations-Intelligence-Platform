<?php

namespace Tests\Feature\Exams;

use App\Livewire\Exams\Cycles;
use App\Livewire\Exams\CycleShow;
use App\Livewire\Exams\HallTicket;
use App\Livewire\Exams\MarksEntry;
use App\Livewire\Exams\MyExams;
use App\Livewire\Exams\MyResults;
use App\Livewire\Exams\Revaluations;
use App\Livewire\Exams\TimetableGenerator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class ExamScreensTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
        $this->signIn(['permissions' => ['exams.cycles.manage', 'exams.eligibility.override', 'exams.evaluation.enter', 'exams.scripts.decode', 'exams.results.process', 'exams.revaluation.manage', 'exams.reports.view'], 'roles' => ['examiner']]);
        $labels = fn (array $values) => array_map(fn (string $v) => ['value' => $v, 'label' => ucfirst(str_replace('_', ' ', $v))], $values);
        Http::fake([self::API.'exams/options' => Http::response(['data' => [
            'types' => $labels(['regular', 'supplementary']),
            'statuses' => $labels(['draft', 'registration_open', 'registration_closed', 'results_processed', 'results_verified', 'published']),
            'external_pass_percent' => 35.0, 'overall_pass_percent' => 40.0, 'grades' => [['grade' => 'O', 'min' => 90.0, 'points' => 10.0]],
        ]])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cycle(string $status): array
    {
        return [
            'id' => 'cy1', 'name' => 'Nov 2026', 'type' => 'regular', 'status' => $status, 'term' => ['id' => 't1', 'name' => 'Odd 2026'],
            'registration_ends_on' => null, 'registrations' => 2, 'published_at' => null, 'processed_by' => null, 'processed_at' => null, 'verified_by' => null,
            'eligibility' => ['eligible' => 1, 'not_eligible' => 1, 'pending' => 0],
            'schedules' => [['id' => 'sc1', 'course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'exam_date' => '2026-11-20', 'starts_at' => '10:00', 'ends_at' => '13:00', 'max_marks' => 60.0, 'candidates' => 1]],
            'can' => ['manage' => true, 'process' => $status === 'registration_closed', 'verify' => false, 'publish' => false, 'enter_marks' => $status === 'registration_closed'],
        ];
    }

    public function test_create_a_cycle(): void
    {
        Http::fake([
            self::API.'exam-cycles?*' => Http::response(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 25, 'total' => 0]]),
            self::API.'exam-cycles' => Http::response(['data' => ['id' => 'cy1']], 201),
            self::API.'terms*' => Http::response(['data' => [['id' => 't1', 'name' => 'Odd 2026', 'is_current' => true, 'starts_on' => '2026-08-01']]]),
        ]);

        Livewire::test(Cycles::class)
            ->assertSee('No exam cycles yet')
            ->call('create')
            ->assertSet('form.term_id', 't1')
            ->set('form.name', 'Nov 2026')
            ->call('save')
            ->assertRedirect(route('exam-cycles.show', 'cy1'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'exam-cycles') && $r['name'] === 'Nov 2026' && $r['type'] === 'regular');
    }

    public function test_cycle_steps_timetable_and_override(): void
    {
        Http::fake([
            self::API.'exam-cycles/cy1' => Http::response(['data' => $this->cycle('registration_closed')]),
            self::API.'exam-cycles/cy1/process' => Http::response(['data' => $this->cycle('results_processed')]),
            self::API.'exam-cycles/cy1/schedules' => Http::response(['data' => ['id' => 'sc2']], 201),
            self::API.'exam-cycles/cy1/registrations*' => Http::response(['data' => [[
                'id' => 'rg1', 'student' => ['id' => 'st1', 'name' => 'Bala', 'register_no' => 'R2'], 'course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS', 'credits' => 4.0],
                'kind' => 'regular', 'eligibility' => 'not_eligible', 'reasons' => ['Attendance below the minimum'], 'override_reason' => null, 'attendance' => null,
                'internal' => 10.0, 'internal_out_of' => 40.0, 'external' => null, 'total_percent' => null, 'grade' => null, 'grade_points' => null, 'passed' => null, 'revision' => 0, 'script_code' => null,
            ]], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => 1]]),
            self::API.'exam-registrations/rg1/override' => Http::response(['message' => 'ok']),
            self::API.'courses*' => Http::response(['data' => [['id' => 'c2', 'code' => '21CS52', 'title' => 'OS']], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 200, 'total' => 1]]),
        ]);

        Livewire::test(CycleShow::class, ['cycle' => 'cy1'])
            ->assertSee('21CS51')
            ->assertSee('Process results')
            ->call('step', 'process')
            ->call('openSchedule')
            ->set('schedule.course_id', 'c2')
            ->set('schedule.exam_date', '2026-11-22')
            ->call('saveSchedule')
            ->assertHasNoErrors()
            ->set('tab', 'registrations')
            ->assertSee('Attendance below the minimum')
            ->call('askOverride', 'rg1')
            ->set('reason', 'Medical')
            ->call('override')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'cy1/process'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'cy1/schedules') && $r['course_id'] === 'c2' && $r['max_marks'] === 60.0 && $r['starts_at'] === '10:00');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'rg1/override') && $r['reason'] === 'Medical');
    }

    public function test_marks_are_entered_against_script_codes(): void
    {
        Http::fake([self::API.'exam-schedules/sc1/*' => fn (Request $r) => $r->method() === 'PUT'
            ? Http::response(['message' => 'ok'])
            : Http::response(['data' => [
                'id' => 'sc1', 'course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'exam_date' => '2026-11-20', 'starts_at' => '10:00', 'ends_at' => '13:00', 'max_marks' => 60.0, 'candidates' => 2,
                'editable' => true, 'scripts' => [['code' => '11111111', 'attendance' => null, 'marks' => null], ['code' => '22222222', 'attendance' => null, 'marks' => null]],
            ]])]);

        Livewire::test(MarksEntry::class, ['schedule' => 'sc1'])
            ->assertSee('11111111')
            ->assertDontSee('Bala')
            ->set('entries.11111111.marks', '45')
            ->set('entries.22222222.attendance', 'absent')
            ->call('save');

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['marks'] === ['11111111' => ['attendance' => 'present', 'marks' => 45.0], '22222222' => ['attendance' => 'absent']]);
    }

    public function test_revaluation_is_decided_with_revised_marks(): void
    {
        Http::fake([
            self::API.'revaluation-requests?*' => Http::response(['data' => [['id' => 'rv1', 'cycle' => 'Nov 2026', 'course' => ['code' => '21CS51', 'title' => 'DBMS'], 'student' => ['name' => 'Asha', 'register_no' => 'R1'], 'script_code' => '11111111', 'marks' => 45.0, 'grade' => 'A', 'reason' => 'Expected more', 'status' => 'pending', 'old_marks' => null, 'new_marks' => null, 'remarks' => null, 'requested_at' => now()->toIso8601String()]], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 25, 'total' => 1]]),
            self::API.'revaluation-requests/rv1/decide' => Http::response(['message' => 'ok']),
        ]);

        Livewire::test(Revaluations::class)
            ->assertSee('Expected more')
            ->call('open', 'rv1', 'Asha', 45.0)
            ->call('decide')
            ->assertHasErrors('decision.new_marks')
            ->set('decision.new_marks', '55')
            ->call('decide')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'rv1/decide') && $r['new_marks'] === 55.0);
    }

    public function test_student_registers_backlogs_sees_hall_ticket_and_results(): void
    {
        Http::fake([
            self::API.'me/exams' => Http::response(['data' => ['cycles' => [['id' => 'cy2', 'name' => 'Supplementary Dec 2026', 'status' => 'registration_open', 'registration_ends_on' => null, 'hall_ticket' => false, 'courses' => [], 'backlogs_open' => [['course_id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS', 'grade' => 'AB']]]]]]),
            self::API.'me/exam-cycles/cy2/backlogs' => Http::response(['message' => 'ok']),
            self::API.'me/hall-ticket/cy1' => Http::response(['data' => ['cycle' => ['id' => 'cy1', 'name' => 'Nov 2026'], 'student' => ['name' => 'Asha', 'register_no' => 'R1', 'programme' => 'B.E. CSE', 'photo_id' => null], 'exams' => [['code' => '21CS51', 'title' => 'DBMS', 'exam' => ['date' => '2026-11-20', 'starts_at' => '10:00', 'ends_at' => '13:00']]]]]),
            self::API.'me/results' => Http::response(['data' => ['cgpa' => 8.0, 'backlogs' => 0, 'results' => [['cycle' => ['id' => 'cy0', 'name' => 'May 2026', 'published_at' => null], 'semester' => 4, 'sgpa' => 7.2, 'cgpa' => 7.2, 'credits_earned' => 3.0, 'credits_registered' => 3.0, 'courses' => [['id' => 'rg0', 'code' => '21CS42', 'title' => 'Operating systems', 'credits' => 3.0, 'internal' => 30.0, 'external' => 40.0, 'grade' => 'B', 'passed' => true, 'revaluation' => null, 'can_request_revaluation' => false]]], ['cycle' => ['id' => 'cy1', 'name' => 'Nov 2026', 'published_at' => null], 'semester' => 5, 'sgpa' => 8.0, 'cgpa' => 8.0, 'credits_earned' => 4.0, 'credits_registered' => 4.0, 'courses' => [['id' => 'rg1', 'code' => '21CS51', 'title' => 'DBMS', 'credits' => 4.0, 'internal' => 33.0, 'external' => 45.0, 'grade' => 'A', 'passed' => true, 'revaluation' => null, 'can_request_revaluation' => true]]]]]]),
            self::API.'me/revaluation-requests' => Http::response(['data' => ['id' => 'rv1']], 201),
        ]);

        Livewire::test(MyExams::class)
            ->assertSee('Last grade: AB')
            ->set('backlogs.cy2', ['c1'])
            ->call('registerBacklogs', 'cy2');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'cy2/backlogs') && $r['course_ids'] === ['c1']);

        Livewire::test(HallTicket::class, ['cycle' => 'cy1'])->assertSeeInOrder(['Asha', 'R1', '21CS51', '10:00']);

        Livewire::test(MyResults::class)
            ->assertSet('semester', '')->assertSee('Semester 5')->assertSeeInOrder(['8', 'DBMS', 'A'])->assertDontSee('Operating systems')
            ->set('semester', '4')->assertSee('Operating systems')->assertDontSee('DBMS')
            ->set('semester', '5')
            ->call('openRevaluation', 'rg1', '21CS51')
            ->set('request.reason', 'Expected more')
            ->call('requestRevaluation')
            ->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'me/revaluation-requests') && $r['registration_id'] === 'rg1');
    }

    public function test_timetable_is_generated_moved_with_a_clash_check_and_approved(): void
    {
        $this->signIn(['permissions' => ['exams.cycles.manage'], 'roles' => ['examiner']]);
        $row = fn (string $id, string $code, string $date, int $session, ?array $conflicts = null) => ['course' => ['id' => $id, 'code' => $code, 'title' => $code.' title'], 'students' => 60, 'date' => $date, 'session' => $session, 'conflicts' => $conflicts];
        $days = ['2026-12-07', '2026-12-08', '2026-12-09'];
        Http::fake([
            self::API.'exam-cycles/cy1/timetable/generate' => Http::response(['data' => ['days' => $days, 'sessions' => [], 'rows' => [$row('c1', '21CS51', '2026-12-07', 0), $row('c2', '21CS52', '2026-12-09', 0)], 'unplaced' => [], 'clashes' => 0]]),
            self::API.'exam-cycles/cy1/timetable/check' => Http::response(['data' => ['sessions' => [], 'rows' => [$row('c1', '21CS51', '2026-12-07', 0, ['same_session' => 0, 'too_close' => 60]), $row('c2', '21CS52', '2026-12-08', 0, ['same_session' => 0, 'too_close' => 60])], 'unplaced' => [], 'clashes' => 2]]),
            self::API.'exam-cycles/cy1/timetable/apply' => Http::response(['data' => ['saved' => 2]]),
            self::API.'exam-cycles/cy1/timetable' => Http::response(['data' => ['settings' => null, 'departments' => [['id' => 'dp1', 'name' => 'Computer Science', 'code' => 'CSE']]]]),
            self::API.'exam-cycles/cy1' => Http::response(['data' => $this->cycle('registration_closed')]),
        ]);

        Livewire::test(TimetableGenerator::class, ['cycle' => 'cy1'])
            ->assertSee('No draft yet')->assertSee('Computer Science')
            ->call('generate')
            ->assertSee('21CS51')->assertSee('Wednesday, 09 Dec 2026')->assertSee('Approve timetable')
            ->call('move', 1, 'date', '2026-12-08')
            ->assertSee('60 without a free day')
            ->call('approve');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'timetable/generate') && $r['gap_days'] === 1 && count($r['sessions']) === 2 && $r['sessions'][1]['starts_at'] === '14:00');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'timetable/check') && $r['rows'][1] === ['course_id' => 'c2', 'date' => '2026-12-08', 'session' => 0]);
    }

    public function test_timetable_remembers_settings_shows_other_cycle_clashes_and_leaves_subjects_out(): void
    {
        $this->signIn(['permissions' => ['exams.cycles.manage'], 'roles' => ['examiner']]);
        $sessions = [['starts_at' => '09:30', 'ends_at' => '12:30']];
        $row = ['course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'source' => 'curriculum', 'students' => 60, 'date' => '2026-12-07', 'session' => 0, 'conflicts' => null, 'other_cycles' => [['exam' => 'IA-2 · 21CS51', 'students' => 60]]];
        $draft = ['days' => ['2026-12-07'], 'sessions' => $sessions, 'rows' => [$row], 'unplaced' => [['id' => 'c2', 'code' => '21CS52', 'title' => 'AI', 'students' => 40]], 'clashes' => 1, 'subjects' => 2, 'hall_capacity' => 50, 'over_capacity' => [['date' => '2026-12-07', 'session' => 0, 'students' => 60, 'capacity' => 50]]];
        Http::fake([
            self::API.'exam-cycles/cy1/timetable/generate' => Http::response(['data' => $draft]),
            self::API.'exam-cycles/cy1/timetable/check' => Http::response(['data' => [...$draft, 'unplaced' => []]]),
            self::API.'exam-cycles/cy1/timetable' => Http::response(['data' => ['departments' => [['id' => 'dp1', 'name' => 'Computer Science', 'code' => 'CSE']],
                'settings' => ['from' => '2026-12-07', 'to' => '2026-12-18', 'sessions' => $sessions, 'gap_days' => 2, 'sundays' => false, 'keep_existing' => false, 'departments' => ['dp1'], 'excluded' => []]]]),
            self::API.'exam-cycles/cy1' => Http::response(['data' => $this->cycle('registration_closed')]),
        ]);

        Livewire::test(TimetableGenerator::class, ['cycle' => 'cy1'])
            ->assertSet('form.gap_days', 2)->assertSet('sessions', $sessions)->assertSet('departments', ['dp1'])
            ->call('generate')
            ->assertSee('1 / 2')->assertSee('clashes with IA-2 · 21CS51 (60 students)')->assertSee('from curriculum')->assertSee('Not placed yet')->assertSee('60 students but exam halls seat 50')
            ->assertSeeHtml('disabled')
            ->call('toggleExcluded', 'c2')
            ->assertSet('excluded', ['c2']);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'timetable/generate') && $r['departments'] === ['dp1'] && $r['gap_days'] === 2);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'timetable/check') && $r['excluded'] === ['c2']);
    }

    public function test_timetable_for_one_course_and_semester_is_approved_then_printed(): void
    {
        $this->signIn(['permissions' => ['exams.cycles.manage'], 'roles' => ['examiner']]);
        $cycle = '01KAZ3NDEKTSV4RRFFQ69G5FAV';
        $row = ['course' => ['id' => 'c1', 'code' => '22MCA11', 'title' => 'Mathematical Foundations'], 'source' => 'curriculum', 'students' => 8, 'groups' => ['MCA 2026 · Sem 1'], 'date' => '2026-12-07', 'session' => 0, 'conflicts' => null, 'other_cycles' => []];
        $draft = ['days' => ['2026-12-07'], 'sessions' => [], 'rows' => [$row], 'unplaced' => [], 'clashes' => 0, 'subjects' => 1, 'hall_capacity' => 0, 'over_capacity' => []];
        Http::fake([
            self::API."exam-cycles/{$cycle}/timetable/generate" => Http::response(['data' => $draft]),
            self::API."exam-cycles/{$cycle}/timetable/apply" => Http::response(['data' => ['saved' => 1]]),
            self::API."exam-cycles/{$cycle}/timetable" => Http::response(['data' => ['settings' => null, 'departments' => [], 'programmes' => [['id' => 'pm1', 'name' => 'Master of Computer Applications', 'code' => 'MCA', 'semesters' => 4]]]]),
            self::API."exam-cycles/{$cycle}" => Http::response(['data' => $this->cycle('registration_closed')]),
        ]);

        Livewire::test(TimetableGenerator::class, ['cycle' => $cycle])
            ->set('programmeId', 'pm1')
            ->assertSee('Semester 4')->assertDontSee('Semester 5')
            ->call('generate')->assertHasErrors('semester')
            ->set('semester', '1')
            ->call('generate')
            ->assertSee('MCA 2026 · Sem 1')->assertSee('Approve timetable')
            ->call('approve')
            ->assertSee('Timetable approved for MCA · Semester 1')
            ->assertSee('Download PDF')
            ->assertSeeHtml(e(route('documents.pdf', ['exam-timetable', $cycle, 'programme_id' => 'pm1', 'semester' => 1, 'print' => 1])));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'timetable/generate') && $r['programme_id'] === 'pm1' && $r['semester'] === 1 && $r['departments'] === []);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'timetable/apply') && $r['programme_id'] === 'pm1' && $r['semester'] === 1);
    }
}
