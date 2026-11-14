<?php

namespace Tests\Feature\PaperSetting;

use App\Livewire\PaperSetting\Board;
use App\Livewire\PaperSetting\Index;
use App\Livewire\PaperSetting\Mine;
use App\Livewire\PaperSetting\NewRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class PaperSettingScreensTest extends TestCase
{
    private const SUMMARY = ['id' => 'pr1', 'title' => 'IA2 paper', 'course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'deadline' => '2026-11-30', 'status' => 'open', 'overdue' => false];

    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
    }

    /**
     * @return array<string, mixed>
     */
    private function coverage(bool $ready = true): array
    {
        return ['sections' => [['name' => 'Part A', 'needed' => 2, 'available' => $ready ? 3 : 1, 'ok' => $ready], ['name' => 'Part B', 'needed' => 1, 'available' => 1, 'ok' => true]], 'units' => [1 => 2, 4 => 1], 'outcomes' => ['CO1' => 2], 'marks' => 14.0, 'ready' => $ready];
    }

    /**
     * @return array<string, mixed>
     */
    private function board(array $papers = [], string $status = 'open'): array
    {
        return [...self::SUMMARY, 'status' => $status, 'instructions' => null, 'min_submissions' => 2,
            'blueprint' => ['id' => 'bp1', 'name' => 'IA paper', 'total_marks' => 14.0, 'sections' => [['name' => 'Part A', 'type' => 'short', 'marks' => 2, 'count' => 2], ['name' => 'Part B', 'type' => 'long', 'marks' => 10, 'count' => 1]]],
            'setters' => [['id' => 's1', 'name' => 'Dr. Asha', 'status' => 'submitted', 'submitted_at' => '2026-11-14T10:00:00+05:30', 'questions' => 4, 'coverage' => $this->coverage()], ['id' => 's2', 'name' => 'Dr. Bala', 'status' => 'submitted', 'submitted_at' => null, 'questions' => 4, 'coverage' => $this->coverage()]],
            'pool' => $this->coverage(), 'papers' => $papers];
    }

    public function test_hod_sends_a_request_to_setters(): void
    {
        $this->signIn(['permissions' => ['qbank.requests.manage'], 'roles' => ['hod']]);
        Http::fake([
            self::API.'paper-requests' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => ['id' => 'pr1']], 201) : Http::response(['data' => ['requests' => [[...self::SUMMARY, 'setters' => ['total' => 3, 'submitted' => 1]]], 'invitations' => []]]),
            self::API.'qbank/courses' => Http::response(['data' => [['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS']]]),
            self::API.'courses/c1/paper-blueprints' => Http::response(['data' => [['id' => 'bp1', 'name' => 'IA paper', 'total_marks' => 14.0]]]),
            self::API.'courses/c1/upcoming-exams' => Http::response(['data' => []]),
            self::API.'paper-patterns/bp1' => Http::response(['data' => ['id' => 'bp1', 'name' => 'IA paper', 'answerable_marks' => 14.0, 'places' => 3, 'issues' => []]]),
            self::API.'employees*' => Http::response(['data' => [['id' => 'e1', 'name' => 'Dr. Asha', 'employee_code' => 'E1', 'department' => ['name' => 'CSE']], ['id' => 'e2', 'name' => 'Dr. Bala', 'employee_code' => 'E2', 'department' => ['name' => 'CSE']]], 'meta' => ['total' => 2]]),
        ]);

        Livewire::test(Index::class)->assertSee('1/3 submitted')->assertSeeHtml(route('paper-setting.create'));

        Livewire::test(NewRequest::class)
            ->set('form.course_id', 'c1')->set('form.blueprint_id', 'bp1')
            ->assertSee('Each setter writes')->assertSee('6 questions')
            ->set('form.title', 'IA2 paper')->set('form.min_submissions', 2)->set('form.setter_ids', ['e1', 'e2'])
            ->set('form.exam_title', '')->call('create')->assertHasErrors('form.exam_title')
            ->set('form.exam_title', 'Second IA test')->call('create')
            ->assertRedirect(route('paper-setting.show', 'pr1'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['setter_ids'] === ['e1', 'e2'] && $r['min_submissions'] === 2 && $r['blueprint_id'] === 'bp1'
            && $r['exam_title'] === 'Second IA test' && $r['starts_at'] === '10:00' && $r['margin'] === 2.0 && ! isset($r['exam_schedule_id']));
    }

    public function test_setter_adds_questions_and_submits(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['faculty']]);
        $mine = [...self::SUMMARY, 'instructions' => 'Cover all units', 'my_status' => 'in_progress', 'blueprint' => ['name' => 'IA paper', 'total_marks' => 14.0, 'sections' => []],
            'questions' => [['id' => 'q1', 'unit' => 1, 'type' => 'short', 'marks' => 2.0, 'co_code' => 'CO1', 'bloom_level' => 'remember', 'difficulty' => 'easy', 'weightage' => 4, 'text' => 'Define a key.', 'options' => null, 'answer' => 'A key identifies a row.']],
            'coverage' => $this->coverage(false)];
        Http::fake([
            self::API.'qbank/options' => Http::response(['data' => ['types' => [['value' => 'short', 'label' => 'Short']], 'difficulties' => [['value' => 'easy', 'label' => 'Easy']], 'bloom_levels' => [['value' => 'remember', 'label' => 'Remember']]]]),
            self::API.'paper-requests/pr1/mine/questions' => Http::response(['data' => $mine]),
            self::API.'paper-requests/pr1/mine/submit' => Http::response(['data' => [...$mine, 'my_status' => 'submitted']]),
            self::API.'paper-requests/pr1/mine' => Http::response(['data' => $mine]),
        ]);

        Livewire::test(Mine::class, ['request' => 'pr1'])
            ->assertSee('Cover all units')->assertSee('Define a key.')->assertSee('weight 4')->assertSee('1 / 2')
            ->call('open')->set('form.text', 'Define normalisation.')->set('form.co_code', 'CO2')->set('form.weightage', '5')
            ->call('save')
            ->call('submit');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'mine/questions') && $r['weightage'] === 5 && $r['co_code'] === 'CO2' && $r['unit'] === 1);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'mine/submit'));
    }

    public function test_board_generates_compares_previews_and_finalises(): void
    {
        $this->signIn(['permissions' => ['qbank.requests.manage'], 'roles' => ['hod']]);
        $stats = fn (array $units) => ['marks' => 14.0, 'units' => $units, 'outcomes' => ['CO1' => 4.0, 'CO2' => 10.0], 'bloom' => ['remember' => 2, 'apply' => 1], 'difficulty' => ['easy' => 2, 'medium' => 1], 'weightage' => 3.5, 'setters' => 2];
        $papers = [['id' => 'qp1', 'set_code' => 'A', 'origin' => 'generated', 'status' => 'draft', 'final' => false, 'stats' => $stats([1 => 4.0, 4 => 10.0])], ['id' => 'qp2', 'set_code' => 'B', 'origin' => 'variant', 'status' => 'draft', 'final' => false, 'stats' => $stats([2 => 4.0, 4 => 10.0])]];
        Http::fake([
            self::API.'paper-requests/pr1/build' => Http::response(['data' => $this->board($papers)], 201),
            self::API.'paper-requests/pr1/papers/qp1' => Http::response(['data' => ['id' => 'qp1', 'set_code' => 'A', 'origin' => 'generated', 'status' => 'draft', 'stats' => $stats([]), 'sections' => [['name' => 'Part A', 'marks' => 2.0, 'count' => 2, 'attempt' => null, 'questions' => [['number' => 1, 'text' => 'Define a key.', 'options' => null, 'answer' => 'A key identifies a row.', 'marks' => 2.0, 'co_code' => 'CO1', 'bloom_level' => 'remember']]]]]]),
            self::API.'paper-requests/pr1/finalise' => Http::response(['data' => $this->board([[...$papers[0], 'final' => true, 'status' => 'submitted']], 'finalised')]),
            self::API.'paper-requests/pr1' => Http::response(['data' => $this->board($papers)]),
        ]);

        Livewire::test(Board::class, ['request' => 'pr1'])
            ->assertSee('Dr. Asha')->assertSee('Set A')->assertSee('Set B')->assertSee('Unit 4')->assertSee('Variant')
            ->call('generate', 3)
            ->call('open', 'qp1')
            ->assertSee('Define a key.')->assertSee('A key identifies a row.')
            ->call('finalise', 'qp1');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/build') && $r['mode'] === 'generate' && $r['count'] === 3);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/finalise') && $r['paper_id'] === 'qp1');
    }
}
