<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * A class's weak course outcomes and the students who need help, for the teacher or the HOD.
 */
#[Layout('layouts::app')]
#[Title('Class learning')]
class ClassLearning extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $classId = '';

    public function mount(string $class): void
    {
        $this->classId = $class;
    }

    public function render(): View
    {
        return view('livewire.learning.class-learning', [
            'd' => (array) $this->api()->withoutCache(fn () => $this->api()->get('classes/'.$this->classId.'/learning'))->data(),
        ]);
    }
}
