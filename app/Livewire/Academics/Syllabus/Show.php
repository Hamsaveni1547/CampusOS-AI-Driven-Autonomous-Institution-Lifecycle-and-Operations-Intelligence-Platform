<?php

namespace App\Livewire\Academics\Syllabus;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One uploaded syllabus: reading progress, then the subjects for the HOD to check and correct, then saving them
 * into the courses and the scheme's curriculum.
 */
#[Layout('layouts::app')]
#[Title('Syllabus')]
class Show extends Component
{
    use InteractsWithApi;

    #[Locked]
    public string $documentId = '';

    /** @var list<array<string, mixed>> subjects being reviewed (editable fields) */
    public array $courses = [];

    /** @var array<string, mixed>|null result of the last save */
    public ?array $summary = null;

    public function mount(string $document): void
    {
        $this->documentId = $document;
        $this->load();
    }

    private function load(): void
    {
        $courses = (array) ($this->document()['courses'] ?? []);
        $this->courses = array_map(fn (array $c) => array_diff_key($c, ['existing' => true]), $courses);
    }

    /**
     * Polled while the PDF is being read.
     */
    public function refresh(): void
    {
        $this->load();
    }

    public function saveCorrections(): bool
    {
        $this->validate(['courses.*.title' => 'required|string|max:200', 'courses.*.code' => 'nullable|string|max:20', 'courses.*.credits' => 'nullable|numeric|min:0|max:30']);

        return $this->callApi(fn () => $this->api()->put($this->path(), ['courses' => $this->payload()]), onSuccess: fn () => $this->toast('success', __('Corrections kept'))) !== null;
    }

    public function save(): void
    {
        if (! $this->saveCorrections()) {
            return;
        }

        $this->callApi(fn () => $this->api()->post($this->path('save')), onSuccess: function ($response): void {
            $this->summary = (array) $response->data('summary');
            $this->toast('success', __('Syllabus saved'), __(':c new and :u updated courses.', ['c' => $this->summary['created'], 'u' => $this->summary['updated']]));
            $this->load();
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function payload(): array
    {
        return array_map(fn (array $c) => [
            ...$c,
            'include' => (bool) ($c['include'] ?? true),
            'code' => ($c['code'] ?? '') === '' ? null : strtoupper(trim((string) $c['code'])),
            'credits' => ($c['credits'] ?? '') === '' ? null : (float) $c['credits'],
            'cie' => ($c['cie'] ?? '') === '' ? null : (float) $c['cie'],
            'see' => ($c['see'] ?? '') === '' ? null : (float) $c['see'],
            'exam_hours' => ($c['exam_hours'] ?? '') === '' ? null : (float) $c['exam_hours'],
        ], $this->courses);
    }

    private function path(string $action = ''): string
    {
        return 'syllabus-documents/'.$this->documentId.($action !== '' ? '/'.$action : '');
    }

    /**
     * @return array<string, mixed>
     */
    private function document(): array
    {
        return (array) $this->api()->withoutCache(fn () => $this->api()->get($this->path()))->data();
    }

    public function render(): View
    {
        $d = $this->document();

        return view('livewire.academics.syllabus.show', [
            'd' => $d,
            'existing' => collect($d['courses'] ?? [])->mapWithKeys(fn (array $c, int $i) => [$i => $c['existing'] ?? null])->all(),
            'canManage' => $this->can('academics.courses.manage'),
            'types' => ['theory' => __('Theory'), 'theory_lab' => __('Theory + lab'), 'lab' => __('Lab'), 'project' => __('Project'), 'seminar' => __('Seminar'), 'internship' => __('Internship'), 'audit' => __('Audit')],
        ])->title(__(':p · Semester :s syllabus', ['p' => $d['programme']['code'] ?? '', 's' => $d['semester'] ?? '']));
    }
}
