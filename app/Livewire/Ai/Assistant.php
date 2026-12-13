<?php

namespace App\Livewire\Ai;

use App\Livewire\Concerns\InteractsWithApi;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Ask CampusOS: chat with the assistant about the college (rules, courses, fees, exams, calendar, admissions) and
 * your own records. Answers show where they came from: a college document or the CampusOS records it read.
 */
#[Layout('layouts::app')]
#[Title('Ask CampusOS')]
class Assistant extends Component
{
    use InteractsWithApi;

    #[Url(as: 'c', except: '')]
    public string $conversationId = '';

    /** @var list<array{role: string, content: string, tools: list<string>, sources?: list<array<string, mixed>>, suggestions?: list<string>, at: string}> */
    public array $messages = [];

    public string $question = '';

    public string $search = '';

    public function mount(): void
    {
        if ($this->conversationId !== '') {
            $this->open($this->conversationId);
        }
    }

    public function open(string $id): void
    {
        $this->callApi(fn () => $this->api()->get('ai/assistant/conversations/'.$id), onSuccess: function ($response) use ($id): void {
            $this->conversationId = $id;
            $this->messages = array_values((array) $response->data('messages'));
        });
    }

    public function newChat(): void
    {
        $this->conversationId = '';
        $this->messages = [];
        $this->question = '';
    }

    public function ask(?string $suggested = null): void
    {
        $question = trim($suggested ?? $this->question);

        if ($question === '') {
            return;
        }

        $this->messages[] = ['role' => 'user', 'content' => $question, 'tools' => [], 'at' => now()->toIso8601String()];
        $this->question = '';

        $this->callApi(fn () => $this->api()->post('ai/assistant/messages', array_filter(['message' => $question, 'conversation_id' => $this->conversationId ?: null])), onSuccess: function ($response): void {
            $this->conversationId = (string) $response->data('conversation_id');
            $this->messages[] = (array) $response->data('message');
        });
    }

    public function delete(string $id): void
    {
        $this->callApi(fn () => $this->api()->delete('ai/assistant/conversations/'.$id), onSuccess: function () use ($id): void {
            if ($id === $this->conversationId) {
                $this->newChat();
            }
        });
    }

    public function render(): View
    {
        $data = (array) $this->api()->withoutCache(fn () => $this->api()->get('ai/assistant', array_filter(['search' => trim($this->search)])))->data();

        $suggestions = array_map(fn (string $s): string => __($s), (array) ($data['suggestions'] ?? []));
        $suggestions[] = 'ನನ್ನ ಲೈಬ್ರರಿ ಪುಸ್ತಕಗಳು ಯಾವಾಗ ಹಿಂತಿರುಗಿಸಬೇಕು?';

        return view('livewire.ai.assistant', [
            'conversations' => (array) ($data['conversations'] ?? []),
            'suggestions' => array_slice($suggestions, 0, 6),
            'toolLabels' => [
                'search_college_documents' => __('college documents'), 'college_profile' => __('college profile'), 'academic_calendar' => __('calendar'),
                'programme_fee_structure' => __('fee structure'), 'programme_curriculum' => __('curriculum'), 'course_syllabus' => __('syllabus'),
                'admission_information' => __('admissions'), 'faculty_directory' => __('staff directory'), 'my_attendance' => __('attendance'),
                'my_timetable' => __('timetable'), 'my_fees' => __('fees'), 'my_results' => __('results'), 'my_exam_schedule' => __('exam timetable'),
                'my_library_loans' => __('library'), 'my_learning' => __('learning'), 'my_application' => __('application'),
                'classes_to_mark' => __('classes to mark'), 'my_teaching_load' => __('teaching load'), 'department_overview' => __('department'),
                'my_dashboard' => __('dashboard'), 'latest_announcements' => __('announcements'),
            ],
        ]);
    }
}
