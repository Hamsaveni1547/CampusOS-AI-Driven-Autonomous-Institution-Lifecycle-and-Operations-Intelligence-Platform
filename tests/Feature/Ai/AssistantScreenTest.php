<?php

namespace Tests\Feature\Ai;

use App\Livewire\Ai\Assistant;
use App\Livewire\Ai\Knowledge;
use App\Livewire\Ai\KnowledgeDocument;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class AssistantScreenTest extends TestCase
{
    private const DOC = '01JDOC0000000000000000000A';

    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
    }

    public function test_student_asks_a_suggested_question_and_continues_the_chat(): void
    {
        $this->signIn(['permissions' => ['ai.assistant.use'], 'roles' => ['student']]);
        Http::fake([
            self::API.'ai/assistant/messages' => Http::sequence()
                ->push(['data' => ['conversation_id' => 'cv1', 'title' => 'Attendance', 'message' => ['role' => 'assistant', 'content' => 'You are short in DBMS (68%).', 'tools' => ['my_attendance'], 'sources' => [['type' => 'live', 'label' => 'My attendance']], 'suggestions' => [], 'at' => now()->toIso8601String()]]])
                ->push(['data' => ['conversation_id' => 'cv1', 'title' => 'Attendance', 'message' => ['role' => 'assistant', 'content' => 'Attend 6 more DBMS classes.', 'tools' => [], 'at' => now()->toIso8601String()]]]),
            self::API.'ai/assistant/conversations/cv1' => Http::response(['data' => ['id' => 'cv1', 'title' => 'Attendance', 'messages' => [['role' => 'user', 'content' => 'Am I short?', 'tools' => [], 'at' => now()->toIso8601String()]]]]),
            self::API.'ai/assistant' => Http::response(['data' => ['conversations' => [['id' => 'cv1', 'title' => 'Attendance', 'updated_at' => now()->toIso8601String()]], 'tools' => ['my_attendance'], 'suggestions' => ['What is my attendance in each subject?', 'What is the minimum attendance requirement?']]]),
        ]);

        Livewire::test(Assistant::class)
            ->assertSee('What is the minimum attendance requirement?')
            ->call('ask', 'What is my attendance in each subject?')
            ->assertSet('conversationId', 'cv1')
            ->assertSee('You are short in DBMS (68%).')
            ->assertSee('Live: My attendance')
            ->set('question', 'How many classes should I attend?')
            ->call('ask')
            ->assertSee('Attend 6 more DBMS classes.')
            ->call('open', 'cv1')
            ->assertSet('messages.0.content', 'Am I short?');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'ai/assistant/messages') && ($r->data()['conversation_id'] ?? null) === 'cv1' && $r['message'] === 'How many classes should I attend?');
    }

    public function test_answers_show_tables_document_sources_and_follow_up_questions_safely(): void
    {
        $this->signIn(['permissions' => ['ai.assistant.use'], 'roles' => ['student']]);
        $answer = "| Fee | Amount |\n|---|---|\n| Tuition | ₹65,000 |\n\nSee the **fee rules**.\n\n<script>alert(1)</script>";
        Http::fake([
            self::API.'ai/assistant/messages' => Http::response(['data' => ['conversation_id' => 'cv2', 'title' => 'Fees', 'message' => [
                'role' => 'assistant', 'content' => $answer, 'tools' => ['search_college_documents'], 'at' => now()->toIso8601String(),
                'sources' => [['type' => 'document', 'label' => 'Fee Payment Rules', 'id' => self::DOC, 'section' => 'Late payment', 'version' => 2]],
                'suggestions' => ['When is the fee due?', 'Can I pay in instalments?'],
            ]]]),
            self::API.'ai/assistant?*' => Http::response(['data' => ['conversations' => [], 'tools' => [], 'suggestions' => []]]),
            self::API.'ai/assistant' => Http::response(['data' => ['conversations' => [], 'tools' => [], 'suggestions' => []]]),
        ]);

        Livewire::test(Assistant::class)
            ->call('ask', 'MCA fee eshtu?')
            ->assertSeeHtml('<table>')
            ->assertSeeHtml('<strong>fee rules</strong>')
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertSee('Fee Payment Rules')
            ->assertSee('Late payment')
            ->assertSeeHtml(route('knowledge.show', self::DOC))
            ->assertSee('Can I pay in instalments?')
            ->set('search', 'hostel')
            ->assertSee('No chats match.');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'ai/assistant?search=hostel'));
    }

    public function test_knowledge_managers_add_approve_and_archive_documents(): void
    {
        $this->signIn(['permissions' => ['ai.assistant.use', 'ai.knowledge.manage'], 'roles' => ['institution_admin']]);
        $draft = ['id' => self::DOC, 'title' => 'Attendance Regulations', 'category' => 'attendance', 'category_label' => 'Attendance', 'audience' => 'all', 'status' => 'draft', 'summary' => 'Minimum attendance and condonation.', 'version' => 1, 'effective_from' => null, 'approved_at' => null, 'approved_by' => null, 'has_file' => false, 'sections' => 3, 'updated_at' => now()->toIso8601String()];
        Http::fake([
            self::API.'ai/knowledge/'.self::DOC.'/approve' => Http::response(['data' => ['status' => 'approved'] + $draft]),
            self::API.'ai/knowledge/'.self::DOC => Http::response(['data' => $draft + ['text' => "# Minimum attendance\n75% in each course."]]),
            self::API.'ai/knowledge?*' => Http::response(['data' => [$draft], 'meta' => ['total' => 1, 'categories' => ['attendance' => 'Attendance', 'policies' => 'Policies and circulars'], 'audiences' => ['all', 'students', 'staff']]]),
            self::API.'ai/knowledge' => Http::response(['data' => $draft], 201),
        ]);

        Livewire::test(Knowledge::class)
            ->assertSee('Attendance Regulations')
            ->assertSee('Minimum attendance and condonation.')
            ->call('create')
            ->set('form.title', 'Library Rules')
            ->set('form.category', 'policies')
            ->set('form.body', "# Borrowing\nFour books for 14 days.")
            ->call('save')
            ->assertHasNoErrors()
            ->call('approve', self::DOC)
            ->call('edit', self::DOC)
            ->assertSet('form.body', "# Minimum attendance\n75% in each course.");

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'ai/knowledge') && $r['title'] === 'Library Rules' && $r['body'] === "# Borrowing\nFour books for 14 days.");
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'ai/knowledge/'.self::DOC.'/approve'));
    }

    public function test_a_document_opens_as_formatted_text(): void
    {
        $this->signIn(['permissions' => ['ai.assistant.use'], 'roles' => ['student']]);
        Http::fake([self::API.'ai/knowledge/'.self::DOC => Http::response(['data' => ['id' => self::DOC, 'title' => 'Attendance Regulations', 'category' => 'attendance', 'category_label' => 'Attendance', 'audience' => 'all', 'status' => 'approved', 'summary' => null, 'version' => 2, 'effective_from' => '2026-01-01', 'approved_at' => now()->toIso8601String(), 'approved_by' => 'Principal', 'has_file' => false, 'sections' => 2, 'updated_at' => now()->toIso8601String(), 'text' => "# Minimum attendance\nAt least **75%** in each course."]])]);

        Livewire::test(KnowledgeDocument::class, ['document' => self::DOC])
            ->assertSee('Attendance Regulations')
            ->assertSee('v2')
            ->assertSeeHtml('<h1>Minimum attendance</h1>')
            ->assertSeeHtml('<strong>75%</strong>');
    }
}
