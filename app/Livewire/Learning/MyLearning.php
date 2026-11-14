<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Student's learning pathway: strengths per course outcome vs class, AI study plan, practice quizzes,
 * career track with fit and additional learning.
 */
#[Layout('layouts::app')]
#[Title('My learning')]
class MyLearning extends Component
{
    use InteractsWithApi;

    public string $language = 'en';

    /** @var array<string, mixed>|null */
    public ?array $plan = null;

    /** @var array<string, mixed>|null */
    public ?array $advice = null;

    /** @var array<string, mixed>|null current or finished quiz */
    public ?array $quiz = null;

    /** @var array<int, int|string|null> chosen option per question */
    public array $answers = [];

    public function chooseTrack(string $track): void
    {
        $this->callApi(fn () => $this->api()->put('me/learning/goal', ['track' => $track]), onSuccess: function (): void {
            $this->advice = null;
            $this->toast('success', __('Career track saved'));
        });
    }

    public function makePlan(string $courseId): void
    {
        $this->callApi(fn () => $this->api()->post('me/learning/plan', ['course_id' => $courseId, 'language' => $this->language]), onSuccess: function ($response): void {
            $this->plan = (array) $response->data();
            $this->dispatch('open-dialog', 'learning-plan');
        });
    }

    public function careerAdvice(): void
    {
        $this->callApi(fn () => $this->api()->post('me/learning/career-advice', ['language' => $this->language]), onSuccess: fn ($response) => $this->advice = (array) $response->data());
    }

    public function startQuiz(string $courseId, string $coCode): void
    {
        $this->callApi(fn () => $this->api()->post('me/learning/quizzes', ['course_id' => $courseId, 'co_code' => $coCode]), onSuccess: function ($response): void {
            $this->quiz = (array) $response->data();
            $this->answers = array_fill(0, count($this->quiz['questions']), null);
            $this->dispatch('open-dialog', 'learning-quiz');
        });
    }

    public function submitQuiz(): void
    {
        if ($this->quiz === null) {
            return;
        }

        $answers = array_map(fn ($a) => $a === null || $a === '' ? null : (int) $a, array_values($this->answers));
        $this->callApi(fn () => $this->api()->post('me/learning/quizzes/'.$this->quiz['id'].'/submit', ['answers' => $answers]), onSuccess: function ($response): void {
            $this->quiz = (array) $response->data();
        });
    }

    public function render(): View
    {
        return view('livewire.learning.my-learning', [
            'p' => (array) $this->api()->withoutCache(fn () => $this->api()->get('me/learning'))->data(),
        ]);
    }
}
