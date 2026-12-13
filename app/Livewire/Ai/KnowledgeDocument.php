<?php

namespace App\Livewire\Ai;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One college document from the knowledge base, opened from the sources under an Ask CampusOS answer.
 */
#[Layout('layouts::app')]
#[Title('College document')]
class KnowledgeDocument extends Component
{
    use InteractsWithApi;

    public string $document;

    public function render(): View
    {
        return view('livewire.ai.knowledge-document', [
            'd' => (array) $this->api()->get('ai/knowledge/'.$this->document)->data(),
        ]);
    }
}
