<?php

namespace Tests\Feature\Academics;

use App\Livewire\Academics\FacultyAllocation;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class FacultyAllocationScreenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
        $this->signIn(['permissions' => ['academics.allocations.manage'], 'roles' => ['hod']]);
    }

    /**
     * @return array<string, mixed>
     */
    private function plan(): array
    {
        $kavya = ['allocation_id' => 'a1', 'employee' => ['id' => 'e1', 'name' => 'Dr. Kavya'], 'weekly_hours' => 3, 'override_reason' => null];

        return [
            'sections' => [['id' => 's1', 'name' => 'A', 'batch' => 'BE-CSE 2026', 'students' => 60, 'without_lab_batch' => 0, 'lab_batches' => [['id' => 'b1', 'name' => 'B1', 'students' => 30], ['id' => 'b2', 'name' => 'B2', 'students' => 30]]]],
            'subjects' => [
                ['offering_id' => 'o1', 'code' => '21MA11', 'title' => 'Mathematics', 'type' => 'theory', 'scheduled' => true, 'weekly_hours' => 3, 'classes' => [['id' => 'os1', 'section' => ['id' => 's1', 'name' => 'A'], 'teachers' => [$kavya], 'lab_batches' => []]]],
                ['offering_id' => 'o2', 'code' => '21CSL17', 'title' => 'Programming Lab', 'type' => 'lab', 'scheduled' => true, 'weekly_hours' => 2, 'classes' => [['id' => 'os2', 'section' => ['id' => 's1', 'name' => 'A'], 'teachers' => [], 'lab_batches' => [
                    ['id' => 'b1', 'name' => 'B1', 'teacher' => null], ['id' => 'b2', 'name' => 'B2', 'teacher' => null],
                ]]]],
            ],
            'not_offered' => [], 'registered' => 60, 'without_section' => 0,
        ];
    }

    public function test_hod_allocates_a_lab_batch_and_replaces_a_theory_teacher_after_seeing_the_workload(): void
    {
        Http::fake([
            self::API.'academic-years*' => Http::response(['data' => [['id' => 'y1', 'name' => '2026-27']]]),
            self::API.'terms*' => Http::response(['data' => [['id' => 't1', 'name' => 'Odd 2026', 'is_current' => true, 'starts_on' => '2026-08-01', 'academic_year' => ['id' => 'y1', 'name' => '2026-27']]]]),
            self::API.'programmes*' => Http::response(['data' => [['id' => 'pr1', 'code' => 'BE-CSE', 'name' => 'B.E. CSE']]]),
            self::API.'semester-allocations*' => Http::response(['data' => ['term' => ['id' => 't1', 'name' => 'Odd 2026', 'type' => 'odd', 'academic_year' => '2026-27'], 'programme' => ['id' => 'pr1', 'code' => 'BE-CSE', 'name' => 'B.E. CSE'], 'semester' => 1, 'can_override' => true, ...$this->plan()]]),
            self::API.'employees/e2/workload*' => Http::response(['data' => ['employee' => ['id' => 'e2', 'name' => 'Dr. Ravi'], 'current' => 14, 'total' => 16, 'limits' => ['weekly' => 18, 'daily' => 4], 'over' => false, 'can_override' => false, 'warnings' => [], 'classes' => [['course' => '21CS31', 'section' => 'B', 'weekly_hours' => 4]]]]),
            self::API.'employees*' => Http::response(['data' => [['id' => 'e2', 'name' => 'Dr. Ravi', 'employee_code' => 'E2', 'department' => ['name' => 'CSE']]], 'meta' => ['total' => 1]]),
            self::API.'offering-sections/os2/allocations' => Http::response(['data' => ['id' => 'a2']], 201),
            self::API.'faculty-allocations/a1' => Http::response(['data' => ['id' => 'e2', 'name' => 'Dr. Ravi']]),
        ]);

        Livewire::test(FacultyAllocation::class)
            ->set('programme', 'pr1')->set('semester', '1')
            ->assertSet('term', 't1')
            ->assertSee('Mathematics')->assertSee('Dr. Kavya')->assertSee('Programming Lab')->assertSee('B2')
            ->call('open', 'os2', 'b2')
            ->assertSet('target.component', 'lab')->assertSet('target.lab_batch_id', 'b2')
            ->set('form.employee_id', 'e2')
            ->assertSee('21CS31 B (4 h)')
            ->call('save')->assertHasNoErrors()
            ->call('open', 'os1')
            ->assertSet('target.allocation_id', 'a1')->assertSet('target.current', 'Dr. Kavya')
            ->set('form.employee_id', 'e2')
            ->call('save')->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'semester-allocations') && $r['programme_id'] === 'pr1' && (string) $r['semester'] === '1' && $r['term_id'] === 't1');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'os2/allocations') && $r['lab_batch_id'] === 'b2' && $r['component'] === 'lab' && $r['employee_id'] === 'e2');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && str_ends_with($r->url(), 'faculty-allocations/a1') && $r['employee_id'] === 'e2');
    }
}
