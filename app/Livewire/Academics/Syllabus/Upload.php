<?php

namespace App\Livewire\Academics\Syllabus;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Upload a semester's official syllabus PDF for a programme and scheme; it is read in the background.
 */
#[Layout('layouts::app')]
#[Title('Upload syllabus')]
class Upload extends Component
{
    use InteractsWithApi;
    use WithFileUploads;

    /** @var array<string, mixed> */
    public array $form = ['programme_id' => '', 'regulation' => '2022 Scheme', 'semester' => ''];

    public $pdf = null;

    public function uploadSyllabus(): void
    {
        $this->validate([
            'form.programme_id' => 'required|string', 'form.regulation' => 'required|string|max:50', 'form.semester' => 'required|integer|min:1|max:12',
            'pdf' => 'required|file|mimes:pdf|max:20480',
        ], attributes: ['form.programme_id' => __('programme'), 'pdf' => __('syllabus PDF')]);

        $this->callApi(function () {
            $file = $this->api()->upload($this->pdf, 'document');

            return $this->api()->post('syllabus-documents', ['programme_id' => $this->form['programme_id'], 'regulation' => trim($this->form['regulation']), 'semester' => (int) $this->form['semester'], 'file_id' => $file['id']]);
        }, fieldMap: ['programme_id' => 'form.programme_id', 'regulation' => 'form.regulation', 'semester' => 'form.semester', 'file_id' => 'pdf'], onSuccess: function ($response): void {
            $this->toast('success', __('Syllabus uploaded'), __('Reading the subjects now; this takes a few seconds.'));
            $this->redirectRoute('syllabus.show', $response->data('id'), navigate: true);
        });
    }

    public function render(): View
    {
        return view('livewire.academics.syllabus.upload', [
            'programmes' => app(Lookups::class)->programmes(),
            'semesters' => collect(range(1, 10))->mapWithKeys(fn (int $n) => [$n => __('Semester :n', ['n' => $n])])->all(),
        ]);
    }
}
