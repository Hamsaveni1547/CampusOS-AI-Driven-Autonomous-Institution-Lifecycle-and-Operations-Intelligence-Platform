<?php

namespace App\Livewire\Academics;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A student's programme syllabus, one saved semester at a time, with the official PDF.
 */
#[Layout('layouts::app')]
#[Title('My syllabus')]
class MySyllabus extends Component
{
    use InteractsWithApi;

    #[Url]
    public string $semester = '';

    public function render(): View
    {
        $documents = collect((array) $this->api()->get('me/syllabus')->data())->keyBy(fn (array $d) => (string) $d['semester']);
        $current = $documents->get($this->semester) ?? $documents->last();

        return view('livewire.academics.my-syllabus', [
            'current' => $current,
            'semesters' => $documents->mapWithKeys(fn (array $d) => [(string) $d['semester'] => __('Semester :n', ['n' => $d['semester']])])->all(),
        ]);
    }
}
