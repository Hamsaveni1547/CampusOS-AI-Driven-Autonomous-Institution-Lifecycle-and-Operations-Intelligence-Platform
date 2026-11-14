<?php

namespace Tests\Feature\PaperSetting;

use App\Livewire\PaperSetting\Board;
use App\Livewire\PaperSetting\Compare;
use App\Livewire\PaperSetting\Composer;
use App\Livewire\PaperSetting\Index;
use App\Livewire\PaperSetting\Mine;
use App\Livewire\PaperSetting\NewRequest;
use App\Livewire\PaperSetting\SetterQuestion;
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
            'coverage' => $this->coverage(false), 'status' => 'open',
            'demand' => ['rows' => [
                ['marks' => 2.0, 'type' => 'short', 'units' => [], 'cos' => [], 'bloom' => [], 'difficulty' => null, 'places' => 2, 'needed' => 4, 'have' => 1],
                ['marks' => 10.0, 'type' => null, 'units' => [3], 'cos' => ['CO3'], 'bloom' => [], 'difficulty' => null, 'places' => 1, 'needed' => 2, 'have' => 0],
            ], 'needed' => 6, 'have' => 1, 'complete' => false]];
        Http::fake([
            self::API.'qbank/options' => Http::response(['data' => ['types' => [['value' => 'short', 'label' => 'Short']], 'difficulties' => [['value' => 'easy', 'label' => 'Easy']], 'bloom_levels' => [['value' => 'remember', 'label' => 'Remember']]]]),
            self::API.'paper-requests/pr1/mine/questions' => Http::response(['data' => $mine]),
            self::API.'paper-requests/pr1/mine/submit' => Http::response(['data' => [...$mine, 'my_status' => 'submitted']]),
            self::API.'paper-requests/pr1/mine' => Http::response(['data' => $mine]),
        ]);

        Livewire::test(Mine::class, ['request' => 'pr1'])
            ->assertSee('Cover all units')->assertSee('Define a key.')->assertSee('weight 4')->assertSee('1 / 4')->assertSee('0 / 2')
            ->assertSeeHtml(route('paper-setting.questions.create', ['pr1', 'row' => 1]))
            ->call('submit');

        // Opened from the 10-mark Unit 3 / CO3 row: the form starts with those values, and warns once it stops fitting.
        Livewire::withQueryParams(['row' => '1'])->test(SetterQuestion::class, ['request' => 'pr1'])
            ->assertSet('form.marks', 10.0)->assertSet('form.unit', 3)->assertSet('form.co_code', 'CO3')->assertSee('Fits this row')
            ->set('form.marks', 5)->assertSee('marks should be 10')
            ->set('form.marks', 10)->set('form.text', 'Explain normalisation with examples.')->set('form.weightage', '5')
            ->call('save')->assertRedirect(route('paper-setting.mine', 'pr1'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'mine/questions') && $r['weightage'] === 5 && $r['co_code'] === 'CO3' && $r['unit'] === 3 && $r['marks'] === 10.0);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'mine/submit'));
    }

    public function test_board_generates_compares_and_links_to_the_composer(): void
    {
        $this->signIn(['permissions' => ['qbank.requests.manage'], 'roles' => ['hod']]);
        $stats = fn (array $units) => ['marks' => 14.0, 'units' => $units, 'outcomes' => ['CO1' => 4.0, 'CO2' => 10.0], 'bloom' => ['remember' => 2, 'apply' => 1], 'difficulty' => ['easy' => 2, 'medium' => 1], 'weightage' => 3.5, 'setters' => 2];
        $papers = [['id' => 'qp1', 'set_code' => 'A', 'origin' => 'generated', 'status' => 'draft', 'final' => false, 'stats' => $stats([1 => 4.0, 4 => 10.0])], ['id' => 'qp2', 'set_code' => 'B', 'origin' => 'variant', 'status' => 'draft', 'final' => false, 'stats' => $stats([2 => 4.0, 4 => 10.0])]];
        Http::fake([
            self::API.'paper-requests/pr1/build' => Http::response(['data' => $this->board($papers)], 201),
            self::API.'paper-requests/pr1' => Http::response(['data' => $this->board($papers)]),
        ]);

        Livewire::test(Board::class, ['request' => 'pr1'])
            ->assertSee('Dr. Asha')->assertSee('Set A')->assertSee('Set B')->assertSee('Unit 4')->assertSee('Variant')
            ->assertSeeHtml(route('paper-setting.compose', 'pr1'))->assertSeeHtml(e(route('paper-setting.compose', ['pr1', 'paper' => 'qp1'])))
            ->call('generate', 3);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/build') && $r['mode'] === 'generate' && $r['count'] === 3);
    }

    public function test_compare_shows_two_sets_as_a4_sheets_and_finalises_one(): void
    {
        $this->signIn(['permissions' => ['qbank.requests.manage'], 'roles' => ['hod']]);
        $stats = ['marks' => 14.0, 'units' => [1 => 4.0, 4 => 10.0], 'outcomes' => ['CO1' => 4.0], 'bloom' => [], 'difficulty' => [], 'weightage' => null, 'setters' => 2];
        $papers = [['id' => 'qp1', 'set_code' => 'A', 'origin' => 'generated', 'status' => 'draft', 'final' => false, 'stats' => $stats], ['id' => 'qp2', 'set_code' => 'B', 'origin' => 'variant', 'status' => 'draft', 'final' => false, 'stats' => $stats]];
        $sheet = fn (string $id, string $set, string $text) => ['id' => $id, 'set_code' => $set, 'stats' => $stats, 'layout' => ['answers' => true, 'instructions' => [], 'columns' => ['marks' => true, 'level' => false, 'co' => true],
            'header' => ['institution' => 'Demo College', 'affiliation' => null, 'logo' => null, 'exam' => 'Second IA test', 'date' => '2026-12-01', 'starts_at' => '10:00', 'ends_at' => '11:30', 'duration_minutes' => 90, 'course_code' => '21CS51', 'course_title' => 'DBMS', 'department' => null, 'set_code' => $set, 'max_marks' => 14.0],
            'sections' => [['title' => 'Part A', 'rule' => 'Answer all questions', 'note' => null, 'marks' => 14.0, 'rows' => [['number' => '1', 'part' => null, 'or_before' => false, 'text' => $text, 'options' => null, 'answer' => 'Secret scheme', 'marks' => 2.0, 'level' => null, 'co' => 'CO1']]]]]];
        Http::fake([
            self::API.'paper-requests/pr1/papers/qp1' => Http::response(['data' => $sheet('qp1', 'A', 'Define a key.')]),
            self::API.'paper-requests/pr1/papers/qp2' => Http::response(['data' => $sheet('qp2', 'B', 'Define a view.')]),
            self::API.'paper-requests/pr1/finalise' => Http::response(['data' => $this->board([], 'finalised')]),
            self::API.'paper-requests/pr1' => Http::response(['data' => $this->board($papers)]),
        ]);

        Livewire::test(Compare::class, ['request' => 'pr1'])
            ->assertSet('a', 'qp1')->assertSet('b', 'qp2')
            ->assertSee('SET A')->assertSee('SET B')->assertSee('Define a key.')->assertSee('Define a view.')->assertDontSee('Secret scheme')
            ->set('answers', true)->assertSee('Secret scheme')
            ->call('finalise', 'qp2')->assertRedirect(route('paper-setting.show', 'pr1'));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/finalise') && $r['paper_id'] === 'qp2');
    }

    public function test_composer_places_locks_fills_and_finalises(): void
    {
        $this->signIn(['permissions' => ['qbank.requests.manage'], 'roles' => ['hod']]);
        $structure = ['sections' => [['title' => 'Module 1', 'rule' => ['type' => 'either_or'], 'slots' => []]]];
        $place = fn (string $key, int $slot, ?string $question = null, bool $locked = false) => ['key' => $key, 'section' => 0, 'slot' => $slot, 'part' => null, 'marks' => 10.0, 'group' => '0:a', 'constraints' => ['units' => [1], 'cos' => [], 'bloom' => [], 'difficulty' => null, 'type' => null], 'question' => $question, 'locked' => $locked];
        $question = fn (string $id, string $text) => ['id' => $id, 'unit' => 1, 'type' => 'long', 'marks' => 10.0, 'co_code' => 'CO1', 'bloom_level' => 'apply', 'difficulty' => 'medium', 'weightage' => 4, 'text' => $text, 'options' => null, 'answer' => null, 'setter' => 'Dr. Asha', 'fits' => ['1', '2']];
        $composer = fn (?array $paper, array $places) => ['pattern' => ['structure' => $structure, 'instructions' => [], 'answerable_marks' => 10.0], 'source' => 'pool', 'paper' => $paper, 'places' => $places,
            'questions' => [$question('q1', 'Explain joins.'), $question('q2', 'Explain views.')], 'short' => []];
        $draft = ['id' => 'qp9', 'set_code' => 'C', 'origin' => 'manual', 'status' => 'draft', 'stats' => ['marks' => 10.0, 'units' => [1 => 10.0], 'outcomes' => ['CO1' => 10.0], 'bloom' => [], 'difficulty' => ['medium' => 1], 'weightage' => 4, 'setters' => 1], 'empty' => []];
        Http::fake([
            self::API.'paper-requests/pr1/composer*' => Http::sequence()
                ->push(['data' => $composer(null, [$place('1', 1), $place('2', 2)])])
                ->push(['data' => $composer(null, [$place('1', 1), $place('2', 2)])])
                ->whenEmpty(Http::response(['data' => $composer($draft, [$place('1', 1, 'q1', true), $place('2', 2, 'q2')])])),
            self::API.'paper-requests/pr1/compose' => Http::response(['data' => $composer($draft, [$place('1', 1, 'q1'), $place('2', 2)])], 201),
            self::API.'paper-requests/pr1/finalise' => Http::response(['data' => $this->board([], 'finalised')]),
        ]);

        Livewire::test(Composer::class, ['request' => 'pr1'])
            ->assertSee('Module 1')->assertSee('OR')->assertSee('Empty: choose a question')
            ->call('select', '1')->assertSee('Explain joins.')
            ->call('place', 'q1')->assertSet('paper', 'qp9')
            ->assertSee('Explain views.')->assertSee('Choose as final')
            ->call('toggleLock', '2')
            ->call('autoFill')
            ->call('finalise')->assertRedirect(route('paper-setting.show', 'pr1'));

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/compose') && ($r['placements'] ?? null) === ['1' => 'q1'] && $r['source'] === 'pool' && ! isset($r['paper_id']));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/compose') && ($r['paper_id'] ?? null) === 'qp9' && ($r['locked'] ?? null) === ['1', '2']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/compose') && ($r['fill'] ?? false) === true);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'pr1/finalise') && $r['paper_id'] === 'qp9');
    }
}
