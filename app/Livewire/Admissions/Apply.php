<?php

namespace App\Livewire\Admissions;

use App\Api\CampusApi;
use App\Api\Exceptions\NotFound;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Public Apply page of a college (/apply/{code}): open admission cycles with programmes, seats left,
 * last date, fees and documents, and the way in to create a candidate account. No sign-in needed.
 */
#[Layout('layouts::auth', ['wide' => true])]
#[Title('Apply for admission')]
class Apply extends Component
{
    #[Locked]
    public string $institution = '';

    public string $code = '';

    public function mount(?string $institution = null): void
    {
        $this->institution = strtolower((string) $institution);
    }

    public function find(): void
    {
        $this->validate(['code' => ['required', 'alpha_dash', 'min:2', 'max:32']], [], ['code' => __('college code')]);
        $this->redirectRoute('apply', ['institution' => strtolower($this->code)], navigate: true);
    }

    public function render(CampusApi $api): View
    {
        $intake = null;
        $notFound = false;
        $colleges = [];

        if ($this->institution !== '') {
            try {
                $intake = (array) $api->get('public/'.$this->institution.'/admissions')->data();
            } catch (NotFound) {
                $notFound = true;
            }
        }

        if ($intake === null) {
            // The colleges an applicant can choose; the application then goes to that college only.
            $colleges = array_values(array_filter((array) $api->get('public/admissions/colleges')->data(), 'is_array'));
        }

        return view('livewire.admissions.apply', ['intake' => $intake, 'notFound' => $notFound, 'colleges' => $colleges]);
    }
}
