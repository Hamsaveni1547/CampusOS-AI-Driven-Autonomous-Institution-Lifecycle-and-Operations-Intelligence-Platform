<?php

namespace Tests\Feature\Learning;

use App\Livewire\Learning\ClassLearning;
use App\Livewire\Learning\MyLearning;
use App\Livewire\Learning\StudentLearning;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class LearningScreensTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(?string $goal = null): array
    {
        return [
            'term' => 'Odd 2026', 'goal' => $goal, 'ai' => true, 'past' => ['cgpa' => 7.4, 'courses' => 12, 'backlogs' => 0],
            'courses' => [[
                'id' => 'c1', 'code' => '22CS51', 'title' => 'Database Management Systems', 'overall' => 52.5, 'attendance' => 71.0,
                'outcomes' => [
                    ['code' => 'CO1', 'description' => 'Draw ER diagrams', 'bloom_level' => 'apply', 'score' => 75.0, 'class_average' => 68.0, 'level' => 'strong'],
                    ['code' => 'CO2', 'description' => 'Normalise relations', 'bloom_level' => 'analyse', 'score' => 30.0, 'class_average' => 55.0, 'level' => 'needs_work'],
                ],
                'units' => [['number' => 1, 'title' => 'ER model']], 'textbooks' => ['Fundamentals of Database Systems, Elmasri and Navathe'],
            ]],
            'weak_outcomes' => [['course_id' => 'c1', 'course' => '22CS51 Database Management Systems', 'code' => 'CO2', 'description' => 'Normalise relations', 'score' => 30.0]],
            'tracks' => [
                ['key' => 'software_developer', 'label' => 'Software developer', 'summary' => '', 'fit' => 64, 'level' => 'developing', 'related' => []],
                ['key' => 'data_analyst', 'label' => 'Data analyst', 'summary' => '', 'fit' => null, 'level' => 'not_enough_data', 'related' => []],
            ],
            'quizzes' => [],
        ];
    }

    public function test_student_sees_outcomes_takes_a_quiz_and_gets_plan_and_career_advice(): void
    {
        $this->signIn(['permissions' => ['learning.pathway.use'], 'roles' => ['student']]);
        $question = fn (int $n, bool $done = false) => ['text' => "Question {$n}?", 'options' => ['1NF', '2NF', '3NF', 'BCNF'], ...($done ? ['answer' => 2, 'chosen' => $n === 1 ? 1 : 2, 'correct' => $n !== 1, 'hint' => 'Think about transitive dependencies.'] : [])];
        Http::fake([
            self::API.'me/learning/quizzes/qz1/submit' => Http::response(['data' => ['id' => 'qz1', 'course' => ['code' => '22CS51', 'title' => 'DBMS'], 'co_code' => 'CO2', 'total' => 5, 'score' => 4, 'completed' => true, 'questions' => array_map(fn ($n) => $question($n, true), range(1, 5))]]),
            self::API.'me/learning/quizzes' => Http::response(['data' => ['id' => 'qz1', 'course' => ['code' => '22CS51', 'title' => 'DBMS'], 'co_code' => 'CO2', 'total' => 5, 'score' => null, 'completed' => false, 'questions' => array_map($question, range(1, 5))]], 201),
            self::API.'me/learning/plan' => Http::response(['data' => ['course' => ['id' => 'c1', 'code' => '22CS51', 'title' => 'DBMS'], 'summary' => 'Focus on normalisation.', 'weeks' => [['title' => 'Week 1', 'tasks' => ['Read Elmasri chapter 14']]], 'tip' => 'Study daily.']]),
            self::API.'me/learning/career-advice' => Http::response(['data' => ['track' => ['key' => 'software_developer', 'label' => 'Software developer', 'skills' => []], 'fit' => 64, 'summary' => 'Good start.', 'strengths' => ['Databases'], 'learn_next' => [['skill' => 'Git', 'why' => 'Every team uses it', 'resource' => 'git-scm.com/book']], 'project' => 'A library app with SQL.']]),
            self::API.'me/learning/goal' => Http::response(['data' => ['goal' => 'software_developer']]),
            self::API.'me/learning' => Http::response(['data' => $this->profile('software_developer')]),
        ]);

        Livewire::test(MyLearning::class)
            ->assertSee('Needs work')->assertSee('You 30% · class 55%', false)->assertSee('64/100')->assertSee('Elmasri')
            ->call('startQuiz', 'c1', 'CO2')
            ->assertSee('Question 5?')
            ->set('answers.0', '1')->set('answers.1', '2')
            ->call('submitQuiz')
            ->assertSee('You scored 4 out of 5')->assertSee('Think about transitive dependencies.')
            ->call('makePlan', 'c1')->assertSee('Read Elmasri chapter 14')
            ->call('chooseTrack', 'software_developer')
            ->call('careerAdvice')->assertSee('git-scm.com/book')->assertSee('A library app with SQL.');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'qz1/submit') && $r['answers'] === [1, 2, null, null, null]);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'me/learning/plan') && $r['course_id'] === 'c1' && $r['language'] === 'en');
    }

    public function test_teacher_sees_class_outcomes_and_a_students_pathway(): void
    {
        $this->signIn(['permissions' => ['learning.insights.view'], 'roles' => ['faculty']]);
        Http::fake([
            self::API.'classes/cl1/learning' => Http::response(['data' => [
                'class' => ['id' => 'cl1', 'course' => '22CS51 Database Management Systems', 'section' => 'A'], 'target' => 50,
                'outcomes' => [['code' => 'CO2', 'description' => 'Normalise relations', 'average' => 44.5, 'below_target' => 18, 'students' => 60]],
                'needs_help' => [['id' => 'st9', 'name' => 'Bala Kumar', 'register_no' => 'BIT25CS009', 'weak' => ['CO2'], 'average' => 31.0]],
            ]]),
            self::API.'students/st9/learning' => Http::response(['data' => [...$this->profile('software_developer'), 'student' => ['id' => 'st9', 'name' => 'Bala Kumar', 'register_no' => 'BIT25CS009']]]),
        ]);

        Livewire::test(ClassLearning::class, ['class' => 'cl1'])
            ->assertSee('18 of 60 students below target')->assertSee('Bala Kumar')->assertSee(route('learning.student', 'st9'));
        Livewire::test(StudentLearning::class, ['student' => 'st9'])
            ->assertSee('Bala Kumar')->assertSee('Software developer')->assertSee('64/100')->assertDontSee('Practise');
    }
}
