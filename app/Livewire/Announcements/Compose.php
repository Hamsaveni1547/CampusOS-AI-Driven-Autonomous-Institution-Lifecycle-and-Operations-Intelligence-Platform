<?php

namespace App\Livewire\Announcements;

use App\Livewire\Concerns\InteractsWithApi;
use App\Support\Lookups;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Write or edit a draft announcement on its own page: message (with AI help), audience, schedule and attachments.
 */
#[Layout('layouts::app')]
#[Title('Announcement')]
class Compose extends Component
{
    use InteractsWithApi;
    use WithFileUploads;

    /** @var array<int, TemporaryUploadedFile> files to attach on save */
    public array $files = [];

    #[Locked]
    public string $editingId = '';

    /** @var array<string, mixed> */
    public array $form = [];

    /** Batch whose sections are listed when the audience is "sections". */
    public string $sectionBatch = '';

    public function mount(?string $announcement = null): void
    {
        $this->form = $this->blank();

        if ($announcement !== null) {
            $a = (array) $this->api()->get('announcements/'.$announcement)->data();
            abort_unless(($a['status'] ?? '') === 'draft', 404);
            $this->editingId = $announcement;
            $this->form = [
                'title' => $a['title'], 'body' => $a['body'], 'category' => $a['category'], 'priority' => $a['priority'],
                'audience_type' => $a['audience_type'], 'audience_ids' => $a['audience_ids'] ?? [], 'is_pinned' => (bool) $a['is_pinned'],
                'requires_ack' => (bool) $a['requires_ack'], 'expires_on' => $a['expires_on'] ?? '',
                'publish_at' => isset($a['publish_at']) ? substr((string) $a['publish_at'], 0, 16) : '',
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function blank(): array
    {
        return ['title' => '', 'body' => '', 'category' => 'general', 'priority' => 'normal', 'audience_type' => '', 'audience_ids' => [], 'is_pinned' => false, 'requires_ack' => false, 'expires_on' => '', 'publish_at' => ''];
    }

    public function updatedFormAudienceType(): void
    {
        $this->form['audience_ids'] = [];
    }

    public function save(): void
    {
        $this->validate(['form.title' => 'required|string|max:200', 'form.body' => 'required|string', 'form.audience_type' => 'required|string', 'files' => 'array|max:5', 'files.*' => 'file|max:10240|mimes:jpg,jpeg,png,webp,pdf,doc,docx']);
        $data = [...$this->form, 'attachment_ids' => array_values(array_map(fn (TemporaryUploadedFile $f): string => (string) $this->api()->upload($f, 'attachment')['id'], $this->files)), 'audience_ids' => array_values($this->form['audience_ids']), 'is_pinned' => (bool) $this->form['is_pinned'], 'requires_ack' => (bool) $this->form['requires_ack'], 'expires_on' => $this->form['expires_on'] ?: null, 'publish_at' => $this->form['publish_at'] ?: null];
        $fieldMap = collect(['title', 'body', 'category', 'priority', 'audience_type', 'audience_ids', 'expires_on', 'publish_at'])->mapWithKeys(fn (string $f) => [$f => 'form.'.$f])->all();

        $this->callApi(fn () => $this->editingId === '' ? $this->api()->post('announcements', $data) : $this->api()->put('announcements/'.$this->editingId, $data), fieldMap: $fieldMap, onSuccess: function (): void {
            $this->toast('success', __('Draft saved. Publish it when ready.'));
            $this->redirectRoute('announcements.manage', navigate: true);
        });
    }

    // ----- AI writer ---------------------------------------------------------

    /** One line describing the announcement, for "Write with AI". */
    public string $aiIdea = '';

    public string $aiTone = 'friendly';

    /** Message before the last AI change, so it can be undone. */
    public ?string $aiUndo = null;

    public function aiDraft(): void
    {
        $this->validate(['aiIdea' => 'required|string|min:5|max:1000']);

        $this->callApi(fn () => $this->api()->post('ai/announcements/draft', ['idea' => $this->aiIdea, 'tone' => $this->aiTone, 'audience' => $this->form['audience_type'] ?: null]), fieldMap: ['idea' => 'aiIdea'], onSuccess: function ($response): void {
            $this->aiUndo = $this->form['body'];
            $this->form['title'] = (string) $response->data('title');
            $this->form['body'] = (string) $response->data('body');
            $this->toast('success', __('Draft written. Check it before saving.'));
        });
    }

    public function aiRewrite(string $mode): void
    {
        $this->validate(['form.body' => 'required|string|min:5']);

        $this->callApi(fn () => $this->api()->post('ai/announcements/rewrite', ['text' => $this->form['body'], 'mode' => $mode]), onSuccess: function ($response): void {
            $this->aiUndo = $this->form['body'];
            $this->form['body'] = (string) $response->data('text');
        });
    }

    public function aiUndoChange(): void
    {
        if ($this->aiUndo !== null) {
            $this->form['body'] = $this->aiUndo;
            $this->aiUndo = null;
        }
    }

    public function render(): View
    {
        $lookups = app(Lookups::class);
        $options = (array) $this->api()->get('announcements/audiences', memoize: true)->data();
        $type = $this->form['audience_type'];

        $limits = $options['limits'] ?? ['departments' => null, 'sections' => null];
        $targets = match ($type) {
            'roles' => collect($options['roles'])->mapWithKeys(fn (array $r) => [$r['value'] => $r['label']])->all(),
            'departments' => $lookups->departments(),
            'programmes' => $lookups->programmes(),
            'batches' => $lookups->batches(),
            'sections' => $this->sectionBatch === '' ? [] : collect($lookups->sections($this->sectionBatch))->all(),
            default => [],
        };

        // Only offer what this publisher may target (a HOD's department, a teacher's own sections).
        $allowed = match ($type) {
            'departments' => $limits['departments'],
            'sections' => $limits['sections'],
            default => null,
        };
        if ($allowed !== null) {
            $targets = array_intersect_key($targets, array_flip($allowed));
        }

        return view('livewire.announcements.compose', [
            'types' => collect($options['types'])->mapWithKeys(fn (string $t) => [$t => __(ucfirst($t))])->all(),
            'categories' => collect($options['categories'])->mapWithKeys(fn (array $c) => [$c['value'] => $c['label']])->all(),
            'targets' => $targets,
            'batches' => $type === 'sections' ? $lookups->batches() : [],
        ]);
    }
}
