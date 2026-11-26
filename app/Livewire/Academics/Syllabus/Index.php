<?php

namespace App\Livewire\Academics\Syllabus;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Official syllabus PDFs of the user's departments, newest first, with their reading and saving state.
 */
#[Layout('layouts::app')]
#[Title('Syllabus')]
class Index extends Component
{
    use InteractsWithApi;

    public function render(): View
    {
        return view('livewire.academics.syllabus.index', [
            'documents' => (array) $this->api()->withoutCache(fn () => $this->api()->get('syllabus-documents'))->data(),
            'canUpload' => $this->can('academics.courses.manage'),
        ]);
    }
}
