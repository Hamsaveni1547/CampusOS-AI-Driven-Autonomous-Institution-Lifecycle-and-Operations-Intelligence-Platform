<?php

namespace App\Livewire\Ai;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Knowledge base: the college documents Ask CampusOS answers from. Add a document (typed text or a typed PDF),
 * approve it so the assistant can use it, change it (a new version waits for approval again) or archive it.
 */
#[Layout('layouts::app')]
#[Title('Knowledge base')]
class Knowledge extends Component
{
    use InteractsWithApi, WithFileUploads;

    /** @var array<string, string> */
    #[Url(as: 'f', except: ['status' => '', 'category' => '', 'search' => ''])]
    public array $filters = ['status' => '', 'category' => '', 'search' => ''];

    public ?string $editingId = null;

    /** @var array<string, string> */
    public array $form = ['title' => '', 'category' => 'policies', 'audience' => 'all', 'summary' => '', 'effective_from' => '', 'body' => ''];

    /** @var TemporaryUploadedFile|null */
    public $pdf = null;

    public bool $hasFile = false;

    public function create(): void
    {
        $this->reset('editingId', 'form', 'pdf', 'hasFile');
        $this->resetErrorBag();
        $this->formError = null;
        $this->dispatch('open-dialog', 'knowledge-form');
    }

    public function edit(string $id): void
    {
        $this->callApi(fn () => $this->api()->withoutCache(fn () => $this->api()->get('ai/knowledge/'.$id)), onSuccess: function ($response) use ($id): void {
            $d = (array) $response->data();
            $this->editingId = $id;
            $this->hasFile = (bool) $d['has_file'];
            $this->pdf = null;
            $this->form = [
                'title' => (string) $d['title'],
                'category' => (string) $d['category'],
                'audience' => (string) $d['audience'],
                'summary' => (string) ($d['summary'] ?? ''),
                'effective_from' => (string) ($d['effective_from'] ?? ''),
                'body' => $this->hasFile ? '' : (string) ($d['text'] ?? ''),
            ];
            $this->resetErrorBag();
            $this->dispatch('open-dialog', 'knowledge-form');
        });
    }

    public function save(): void
    {
        $this->validate([
            'form.title' => 'required|string|max:160',
            'form.category' => 'required|string',
            'form.audience' => 'required|in:all,students,staff',
            'form.body' => ($this->editingId === null ? 'required_without:pdf|' : '').'nullable|string|max:200000',
            'pdf' => 'nullable|file|mimes:pdf|max:20480',
        ], ['form.body.required_without' => __('Type the document text or upload a PDF.')]);

        $this->callApi(function () {
            $data = [
                'title' => $this->form['title'],
                'category' => $this->form['category'],
                'audience' => $this->form['audience'],
                'summary' => $this->form['summary'] ?: null,
                'effective_from' => $this->form['effective_from'] ?: null,
            ];

            if ($this->pdf !== null) {
                $data['file_id'] = $this->api()->upload($this->pdf, 'document')['id'];
            } elseif ($this->form['body'] !== '' || ! $this->hasFile) {
                $data['body'] = $this->form['body'];
            }

            return $this->editingId === null
                ? $this->api()->post('ai/knowledge', $data)
                : $this->api()->patch('ai/knowledge/'.$this->editingId, $data);
        }, fieldMap: ['title' => 'form.title', 'category' => 'form.category', 'audience' => 'form.audience', 'body' => 'form.body', 'file_id' => 'pdf'], onSuccess: function ($response): void {
            $this->dispatch('close-dialog', 'knowledge-form');
            $draft = ($response->data('status') ?? 'draft') === 'draft';
            $this->toast('success', $draft ? __('Saved as a draft. Approve it so Ask CampusOS can use it.') : __('Saved'));
            $this->reset('editingId', 'pdf');
        });
    }

    public function approve(string $id): void
    {
        $this->callApi(fn () => $this->api()->post('ai/knowledge/'.$id.'/approve'), onSuccess: fn () => $this->toast('success', __('Approved. Ask CampusOS now answers from this document.')));
    }

    public function archive(string $id): void
    {
        $this->callApi(fn () => $this->api()->post('ai/knowledge/'.$id.'/archive'), onSuccess: fn () => $this->toast('success', __('Archived')));
    }

    public function remove(string $id): void
    {
        $this->callApi(fn () => $this->api()->delete('ai/knowledge/'.$id), onSuccess: fn () => $this->toast('success', __('Deleted')));
    }

    public function render(): View
    {
        $response = $this->api()->withoutCache(fn () => $this->api()->get('ai/knowledge', ['per_page' => 100, ...array_filter($this->filters)]));
        $meta = (array) $response->meta();

        return view('livewire.ai.knowledge', [
            'documents' => (array) $response->data(),
            'total' => (int) ($meta['total'] ?? 0),
            'categories' => (array) ($meta['categories'] ?? []),
            'audiences' => ['all' => __('Everyone'), 'students' => __('Students'), 'staff' => __('Staff')],
            'statuses' => ['draft' => __('Draft'), 'approved' => __('Approved'), 'archived' => __('Archived')],
        ]);
    }
}
