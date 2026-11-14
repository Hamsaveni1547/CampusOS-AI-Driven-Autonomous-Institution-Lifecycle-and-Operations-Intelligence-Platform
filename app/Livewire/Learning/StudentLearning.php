<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One student's learning pathway as their teacher, HOD or mentor sees it (read-only).
 */
#[Layout('layouts::app')]
#[Title('Learning pathway')]
class StudentLearning extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $studentId = '';

    public function mount(string $student): void
    {
        $this->studentId = $student;
    }

    public function render(): View
    {
        return view('livewire.learning.student-learning', [
            'p' => (array) $this->api()->withoutCache(fn () => $this->api()->get('students/'.$this->studentId.'/learning'))->data(),
        ]);
    }
}
