<?php

namespace App\Livewire\PaperSetting;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Paper setting: requests I manage (HOD / exam cell) and requests where I am a setter.
 */
#[Layout('layouts::app')]
#[Title('Paper setting')]
class Index extends Component
{
    use InteractsWithApi;

    public function render(): View
    {
        $canManage = $this->can('qbank.requests.manage');

        return view('livewire.paper-setting.index', [
            'd' => (array) $this->api()->withoutCache(fn () => $this->api()->get('paper-requests'))->data(),
            'canManage' => $canManage,
        ]);
    }
}
