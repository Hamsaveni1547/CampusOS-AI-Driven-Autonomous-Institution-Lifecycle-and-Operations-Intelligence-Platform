<?php

namespace Tests\Feature\QuestionBank;

use App\Livewire\QuestionBank\Papers;
use App\Livewire\QuestionBank\PaperShow;
use App\Livewire\QuestionBank\PatternBuilder;
use App\Livewire\QuestionBank\QuestionEditor;
use App\Livewire\QuestionBank\Questions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class QuestionBankScreensTest extends TestCase
{
    private const META = ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => 1];

    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
        $this->signIn(['permissions' => ['qbank.questions.contribute', 'qbank.papers.set', 'qbank.papers.review', 'qbank.logs.view'], 'roles' => ['hod']]);
        $labels = fn (array $values) => array_map(fn (string $v) => ['value' => $v, 'label' => ucfirst($v)], $values);
        Http::fake([
            self::API.'qbank/options' => Http::response(['data' => ['types' => $labels(['mcq', 'short', 'long']), 'difficulties' => $labels(['easy', 'medium', 'hard']), 'bloom_levels' => $labels(['remember', 'apply']), 'paper_statuses' => $labels(['draft', 'submitted', 'approved', 'sealed']), 'release_minutes_before' => 30]]),
            self::API.'qbank/courses' => Http::response(['data' => [['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS']]]),
            self::API.'courses?*' => Http::response(['data' => [['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS']], 'meta' => self::META]),
        ]);
    }

    public function test_ai_drafts_are_accepted_one_by_one_and_tags_are_suggested(): void
    {
        $draft = fn (string $text) => ['unit' => 2, 'co_code' => 'CO2', 'type' => 'short', 'marks' => 2.0, 'bloom_level' => 'apply', 'difficulty' => 'easy', 'text' => $text, 'options' => null, 'answer' => 'Key points'];
        Http::fake([
            self::API.'ai/status' => Http::response(['data' => ['configured' => true, 'questions' => true]]),
            self::API.'ai/courses/c1/questions/generate' => Http::response(['data' => ['questions' => [$draft('What is 2NF?'), $draft('What is 3NF?')]]]),
            self::API.'ai/courses/c1/questions/suggest-tags' => Http::response(['data' => ['unit' => 3, 'co_code' => 'CO3', 'bloom_level' => 'analyse', 'difficulty' => 'hard', 'type' => 'long', 'marks' => 10, 'reason' => 'Compares two designs.']]),
            self::API.'courses/c1/questions*' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => ['id' => 'q2']], 201) : Http::response(['data' => [], 'meta' => self::META]),
            self::API.'courses/c1/question-coverage' => Http::response(['data' => ['total' => 0, 'by_unit' => [], 'by_type' => [], 'by_bloom' => []]]),
            self::API.'courses/c1/question-form' => Http::response(['data' => ['course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'units' => [['number' => 1, 'title' => 'ER model', 'topics' => ['Entities', 'Keys']], ['number' => 2, 'title' => 'Normalisation', 'topics' => ['2NF', '3NF']], ['number' => 3, 'title' => 'Transactions', 'topics' => []]], 'outcomes' => [['code' => 'CO2', 'description' => 'Normalise relations', 'bloom_level' => 'apply'], ['code' => 'CO3', 'description' => 'Design schemas', 'bloom_level' => 'analyse']]]]),
        ]);

        Livewire::withQueryParams(['course' => 'c1'])->test(Questions::class)
            ->assertSee('Draft with AI')->assertSee('Unit 2 · Normalisation')
            ->set('brief.unit', '2')->set('brief.co_code', 'CO2')
            ->call('generate')
            ->assertSee('What is 3NF?')
            ->call('acceptDraft', 0)
            ->assertCount('drafts', 1)
            ->assertDontSee('What is 2NF?')
            ->call('editDraft', 0)
            ->assertRedirect(route('question-bank.create', ['course' => 'c1']));

        // The draft opens in the editor; AI suggests tags there.
        Livewire::test(QuestionEditor::class, ['course' => 'c1'])
            ->assertSet('form.text', 'What is 3NF?')->assertSet('form.unit', '2')->assertSee('Topics in this unit')
            ->set('form.text', 'Compare 3NF and BCNF with an example.')
            ->call('suggestTags')
            ->assertSet('form.unit', '3')->assertSet('form.marks', '10')->assertSet('form.type', 'long')
            ->assertSee('Compares two designs.');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'questions/generate') && $r['unit'] === 2 && $r['co_code'] === 'CO2');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'courses/c1/questions') && $r['text'] === 'What is 2NF?');
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @return array<string, mixed>
     */
    private function layout(string $text, ?string $answer): array
    {
        $row = fn (string $no, bool $or) => ['number' => $no, 'part' => null, 'or_before' => $or, 'text' => $text, 'options' => null, 'answer' => $answer, 'marks' => 2.0, 'level' => 'L1', 'co' => 'CO1'];

        return ['answers' => $answer !== null, 'instructions' => ['Answer all questions in Part A.'], 'columns' => ['marks' => true, 'level' => true, 'co' => true],
            'header' => ['institution' => 'Demo College', 'affiliation' => null, 'logo' => null, 'exam' => 'Second IA test', 'date' => '2026-12-01', 'starts_at' => '10:00', 'ends_at' => '11:30', 'duration_minutes' => 90, 'course_code' => '21CS51', 'course_title' => 'DBMS', 'department' => 'CSE', 'set_code' => 'A', 'max_marks' => 2.0],
            'sections' => [['title' => 'Part A', 'rule' => 'Answer one full question from each pair', 'note' => null, 'marks' => 2.0, 'rows' => [$row('1', false), $row('2', true)]]]];
    }

    private function paper(string $status, bool $canReview = false): array
    {
        return [
            'id' => 'qp1', 'set_code' => 'A', 'status' => $status, 'remarks' => null, 'course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'],
            'blueprint' => ['id' => 'bp1', 'name' => 'End-term', 'total_marks' => 24.0, 'duration_minutes' => 180], 'exam' => null, 'release_window' => null,
            'set_by' => 'Dr. Kavya', 'approved_by' => null, 'sealed_at' => null, 'created_at' => now()->toIso8601String(),
            'can' => ['view' => true, 'submit' => $status === 'draft', 'review' => $canReview, 'seal' => false, 'delete' => $status === 'draft', 'logs' => true],
        ];
    }

    public function test_questions_are_listed_and_an_mcq_is_added(): void
    {
        Http::fake([
            self::API.'courses/c1/questions*' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => ['id' => 'q2']], 201) : Http::response(['data' => [['id' => 'q1', 'unit' => 1, 'type' => 'short', 'marks' => 2.0, 'co_code' => 'CO1', 'bloom_level' => 'remember', 'difficulty' => 'easy', 'status' => 'active', 'text' => 'Define a key.', 'options' => null, 'answer' => null, 'can_edit' => true]], 'meta' => self::META]),
            self::API.'courses/c1/question-coverage' => Http::response(['data' => ['total' => 1, 'by_unit' => ['1' => 1], 'by_type' => ['short · 2' => 1], 'by_bloom' => ['remember' => 1]]]),
            self::API.'courses/c1/question-form' => Http::response(['data' => ['course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'units' => [['number' => 1, 'title' => 'ER model', 'topics' => ['Entities', 'Keys']], ['number' => 2, 'title' => 'Normalisation', 'topics' => ['2NF', '3NF']], ['number' => 3, 'title' => 'Transactions', 'topics' => []]], 'outcomes' => [['code' => 'CO2', 'description' => 'Normalise relations', 'bloom_level' => 'apply'], ['code' => 'CO3', 'description' => 'Design schemas', 'bloom_level' => 'analyse']]]]),
            self::API.'questions/q1' => fn (Request $r) => $r->method() === 'PATCH' ? Http::response(['data' => ['id' => 'q1']]) : Http::response(['data' => ['id' => 'q1', 'unit' => 1, 'type' => 'short', 'marks' => 2.0, 'co_code' => 'CO2', 'bloom_level' => 'remember', 'difficulty' => 'easy', 'status' => 'active', 'text' => 'Define a key.', 'options' => null, 'answer' => null, 'can_edit' => true, 'course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS']]]),
        ]);

        Livewire::withQueryParams(['course' => 'c1'])->test(Questions::class)
            ->assertSee('Define a key.')
            ->assertSee('1 active questions')
            ->assertSee(route('question-bank.create', ['course' => 'c1']))
            ->assertSee(route('question-bank.edit', ['course' => 'c1', 'question' => 'q1']));

        // New MCQ; "Save and add another" keeps the tags and clears the text.
        Livewire::test(QuestionEditor::class, ['course' => 'c1'])
            ->assertSee('Unit 1 · ER model')->assertSee('CO2 · Normalise relations')
            ->set('form.type', 'long')->assertSet('form.marks', '6')->set('form.type', 'mcq')->assertSet('form.marks', '1')
            ->set('form.co_code', 'CO3')->assertSet('form.bloom_level', 'analyse')
            ->set('form.unit', '1')
            ->set('form.text', 'Which is a key?')->set('form.options.0', 'Primary')->set('form.options.1', 'Foreign')
            ->call('save', true)
            ->assertHasNoErrors()
            ->assertSet('form.text', '')->assertSet('form.unit', '1')->assertSet('form.type', 'mcq')
            ->assertSee('Added just now (1)');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'courses/c1/questions') && $r['options'] === ['Primary', 'Foreign'] && $r['marks'] === 1.0 && $r['unit'] === 1 && $r['co_code'] === 'CO3');

        // Editing an existing question saves it and goes back to the list.
        Livewire::test(QuestionEditor::class, ['course' => 'c1', 'question' => 'q1'])
            ->assertSet('form.text', 'Define a key.')->assertDontSee('Save and add another')
            ->set('form.text', 'Define a primary key.')
            ->call('save')
            ->assertRedirect(route('question-bank.index', ['course' => 'c1']));
        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && str_ends_with($r->url(), 'questions/q1') && $r['text'] === 'Define a primary key.');
    }

    public function test_blueprint_is_saved_and_papers_generated(): void
    {
        Http::fake([
            self::API.'courses/c1/paper-blueprints' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => ['id' => 'bp2']], 201) : Http::response(['data' => [['id' => 'bp1', 'name' => 'End-term', 'duration_minutes' => 180, 'avoid_recent_papers' => 2, 'sections' => [['name' => 'Part A', 'type' => 'short', 'marks' => 2.0, 'count' => 10, 'attempt' => null]], 'total_marks' => 20.0, 'papers' => 0]]]),
            self::API.'courses/c1/upcoming-exams' => Http::response(['data' => [['id' => 'sc1', 'cycle' => 'Nov 2026', 'date' => '2026-11-20', 'starts_at' => '10:00']]]),
            self::API.'paper-blueprints/bp1/generate' => Http::response(['data' => [['id' => 'qp1', 'set_code' => 'A'], ['id' => 'qp2', 'set_code' => 'B']]]),
            self::API.'question-papers?*' => Http::response(['data' => [$this->paper('draft')], 'meta' => self::META]),
        ]);

        Livewire::withQueryParams(['course' => 'c1'])->test(Papers::class)
            ->assertSee('Paper patterns')->assertSee('End-term')->assertSee('Set A')
            ->assertSee(route('paper-patterns.create', ['course' => 'c1']))->assertSee(route('paper-patterns.edit', 'bp1'))
            ->call('openGenerate', 'bp1')
            ->set('generation.sets', 2)
            ->set('generation.exam_schedule_id', 'sc1')
            ->call('generate');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'bp1/generate') && $r['sets'] === 2 && $r['exam_schedule_id'] === 'sc1');
    }

    /**
     * Fake of POST paper-patterns/check: numbers questions and parts, adds marks (answer-all sections, one per OR pair)
     * and reports a marks mismatch, like the API.
     */
    private function fakePatternCheck(): \Closure
    {
        return function (Request $r) {
            $structure = $r['structure'];
            $n = 0;
            $sectionMarks = [];
            foreach ($structure['sections'] as $s => &$section) {
                $groups = [];
                $sum = 0;
                foreach ($section['slots'] as &$slot) {
                    $slot['number'] = ++$n;
                    $slot['marks'] = $slot['parts'] !== [] ? array_sum(array_column($slot['parts'], 'marks')) : $slot['marks'];
                    foreach ($slot['parts'] as $i => &$part) {
                        $part['label'] = chr(97 + $i);
                    }
                    unset($part);
                    if ($slot['group'] !== null) {
                        $groups[$slot['group']] = $slot['marks'];
                    } else {
                        $sum += $slot['marks'];
                    }
                }
                unset($slot);
                $sectionMarks[$s] = $sum + array_sum($groups);
            }
            unset($section);
            $answerable = array_sum($sectionMarks);
            $issues = abs($answerable - $structure['max_marks']) > 0.001 ? [['path' => 'max_marks', 'message' => "Students answer {$answerable} marks, but the maximum is {$structure['max_marks']}."]] : [];

            return Http::response(['data' => ['structure' => $structure, 'issues' => $issues, 'answerable_marks' => $answerable, 'section_marks' => $sectionMarks, 'printed_marks' => $answerable, 'questions' => $n, 'places' => $n, 'instructions' => ['Part A: answer all questions.', "M: Marks, L: Bloom's level, C: Course outcome."]]]);
        };
    }

    public function test_pattern_builder_makes_two_complete_sets(): void
    {
        Http::fake([
            self::API.'paper-patterns/check' => $this->fakePatternCheck(),
            self::API.'qbank/pattern-templates' => Http::response(['data' => []]),
            self::API.'courses/c1/question-form' => Http::response(['data' => ['course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'units' => [], 'outcomes' => []]]),
        ]);

        Livewire::withQueryParams(['course' => 'c1'])->test(PatternBuilder::class)
            ->call('addSets', 0, 3)
            ->assertSet('p.sections.0.rule_type', 'either_set')->assertCount('p.sections.0.slots', 6)->assertSee('Set 1');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'paper-patterns/check') && ($r['structure']['sections'][0]['rule']['type'] ?? null) === 'either_set'
            && array_column($r['structure']['sections'][0]['slots'], 'set') === [1, 1, 1, 2, 2, 2]);
    }

    public function test_pattern_builder_makes_mixed_marks_or_pairs_and_parts_with_a_live_check(): void
    {
        Http::fake([
            self::API.'paper-patterns/check' => $this->fakePatternCheck(),
            self::API.'qbank/pattern-templates' => Http::response(['data' => [['key' => 'ia_50', 'name' => 'Internal assessment test · 50 marks', 'description' => 'Part A and Part B', 'duration_minutes' => 90, 'structure' => ['exam_kind' => 'ia_test', 'max_marks' => 50, 'sections' => []], 'summary' => []]]]),
            self::API.'courses/c1/question-form' => Http::response(['data' => ['course' => ['id' => 'c1', 'code' => '21CS51', 'title' => 'DBMS'], 'units' => [['number' => 1, 'title' => 'ER model', 'topics' => []]], 'outcomes' => [['code' => 'CO1', 'description' => 'Model data', 'bloom_level' => 'apply']]]]),
            self::API.'courses/c1/paper-patterns' => Http::response(['data' => ['id' => 'bp9']], 201),
        ]);

        Livewire::withQueryParams(['course' => 'c1'])->test(PatternBuilder::class)
            ->assertSee('Internal assessment test · 50 marks')->assertSee('A4 outline')
            ->set('name', 'IA-2 · 24 marks')
            ->set('p.sections.0.slots.0.marks', 2)
            ->call('addSlot', 0)->set('p.sections.0.slots.1.marks', 5)
            ->call('addPair', 0)->assertSet('p.sections.0.rule_type', 'either_or')
            ->call('addSlot', 0)->call('addPart', 0, 4)->call('addPart', 0, 4)
            ->set('p.sections.0.slots.4.parts.1.marks', 2)->set('p.sections.0.slots.4.unit', '1')
            ->assertSee('24 / 0')->assertSee('but the maximum is 0')
            ->assertSee('OR')
            ->call('matchMarks')->assertSet('p.max_marks', 24)
            ->assertSee('The pattern is complete and adds up.')
            ->call('save')
            ->assertRedirect(route('question-papers.index', ['course' => 'c1']));

        Http::assertSent(function (Request $r) {
            if ($r->method() !== 'POST' || ! str_ends_with($r->url(), 'courses/c1/paper-patterns')) {
                return false;
            }
            $slots = $r['structure']['sections'][0]['slots'];

            return $r['name'] === 'IA-2 · 24 marks' && $r['structure']['max_marks'] === 24.0 && $r['structure']['sections'][0]['rule'] === ['type' => 'either_or']
                && $slots[2]['group'] === '1' && $slots[3]['group'] === '1' && $slots[4]['marks'] === null
                && array_column($slots[4]['parts'], 'marks') === [5.0, 2.0] && $slots[4]['constraints'] === ['units' => [1]];
        });
    }

    public function test_paper_is_opened_reviewed_and_logged(): void
    {
        Http::fake([
            self::API.'question-papers/qp1' => Http::response(['data' => $this->paper('submitted', canReview: true)]),
            self::API.'question-papers/qp1/content' => Http::response(['data' => ['answers' => true, 'sections' => [], 'layout' => $this->layout('Define a key.', null)]]),
            self::API.'question-papers/qp1/answer-key' => Http::response(['data' => ['layout' => $this->layout('Define a key.', 'A unique identifier')]]),
            self::API.'question-papers/qp1/access-logs' => Http::response(['data' => [['action' => 'viewed', 'user' => 'Dr. Ravi', 'ip' => '127.0.0.1', 'at' => now()->toIso8601String()]]]),
            self::API.'question-papers/qp1/review' => Http::response(['data' => $this->paper('draft')]),
        ]);

        Livewire::test(PaperShow::class, ['paper' => 'qp1'])
            ->assertDontSee('Define a key.')
            ->set('showContent', true)
            ->assertSee('Define a key.')->assertSee('USN')->assertSee('SET A')->assertSee('Max. Marks')->assertSee('Answer all questions in Part A.')->assertSee('OR')->assertDontSee('SCHEME OF EVALUATION')
            ->set('showAnswers', true)
            ->assertSee('SCHEME OF EVALUATION')->assertSee('A unique identifier')
            ->assertSee('Dr. Ravi')
            ->set('remarks', 'Too easy')
            ->call('step', 'review', false);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'qp1/review') && $r['approve'] === false && $r['remarks'] === 'Too easy');
    }

    public function test_returned_paper_links_back_to_its_request_and_composer(): void
    {
        $this->signIn(['permissions' => ['qbank.papers.set', 'qbank.requests.manage'], 'roles' => ['hod']]);
        Http::fake([
            self::API.'question-papers/qp1/access-logs' => Http::response(['data' => []]),
            self::API.'question-papers/qp1' => Http::response(['data' => [...$this->paper('draft'), 'remarks' => 'Q3 repeats last year.',
                'exam' => ['id' => null, 'cycle' => 'Second IA test', 'date' => '2026-12-01', 'starts_at' => '10:00'], 'release_window' => ['opens' => '2026-12-01T09:30:00+05:30', 'closes' => '2026-12-01T11:30:00+05:30'],
                'request' => ['id' => 'pr1', 'title' => 'IA2 paper', 'status' => 'open'], 'can' => [...$this->paper('draft')['can'], 'compose' => true]]]),
        ]);

        Livewire::test(PaperShow::class, ['paper' => 'qp1'])
            ->assertSee('Sent back: Q3 repeats last year.')->assertSee('Exam cell review')->assertSee('Opens for printing')->assertSee('01 Dec 2026, 09:30 AM')->assertSee('Second IA test')
            ->assertSeeHtml(e(route('paper-setting.compose', ['pr1', 'paper' => 'qp1'])))->assertSeeHtml(route('paper-setting.show', 'pr1'));
    }

    public function test_closed_release_window_shows_a_message_instead_of_the_paper(): void
    {
        Http::fake([
            self::API.'question-papers/qp1' => Http::response(['data' => $this->paper('sealed')]),
            self::API.'question-papers/qp1/content' => Http::response(['message' => 'This paper can be opened from 20 Nov 2026 09:30 to 13:00.', 'code' => 'OUTSIDE_RELEASE_WINDOW'], 403),
            self::API.'question-papers/qp1/access-logs' => Http::response(['data' => []]),
        ]);

        Livewire::test(PaperShow::class, ['paper' => 'qp1'])
            ->set('showContent', true)
            ->assertSet('showContent', false)
            ->assertDontSee('Opening this paper has been logged');
    }
}
