<?php

namespace App\Livewire\Ai;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Feedback mood: sentiment trend, departments, topics, complaint categories and teachers, from AI-tagged comments.
 */
#[Layout('layouts::app')]
#[Title('Feedback mood')]
class TextInsights extends Component
{
    use InteractsWithApi;

    #[Url(except: 6)]
    public int $months = 6;

    #[Url(except: '')]
    public string $department = '';

    public function analyse(): void
    {
        $this->callApi(fn () => $this->api()->post('ai/insights/text/analyse'), onSuccess: function ($response): void {
            $data = (array) $response->data();
            $this->toast('success', __(':n comments analysed', ['n' => $data['tagged']]), $data['pending'] > 0 ? __(':n still waiting; run again or let tonight\'s run finish them.', ['n' => $data['pending']]) : null);
        });
    }

    public function render(): View
    {
        return view('livewire.ai.text-insights', [
            'd' => (array) $this->api()->withoutCache(fn () => $this->api()->get('ai/insights/text', array_filter(['months' => $this->months, 'department_id' => $this->department ?: null])))->data(),
            'departments' => app(Lookups::class)->departments(),
        ]);
    }
}
