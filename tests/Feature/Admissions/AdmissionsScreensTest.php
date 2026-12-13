<?php

namespace Tests\Feature\Admissions;

use App\Livewire\Admissions\Applications\Index as Desk;
use App\Livewire\Admissions\Applications\Show as DeskShow;
use App\Livewire\Admissions\Apply;
use App\Livewire\Admissions\Cycles\Index as Cycles;
use App\Livewire\Admissions\Cycles\Show as CycleShow;
use App\Livewire\Admissions\MyApplications\Index as MyApplications;
use App\Livewire\Admissions\MyApplications\Show as MyApplication;
use App\Livewire\Auth\Login;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class AdmissionsScreensTest extends TestCase
{
    private const DESK = ['admissions.applications.view', 'admissions.applications.verify', 'admissions.applications.process', 'admissions.seats.allocate', 'admissions.confirm', 'admissions.cycles.manage'];

    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag);
        $this->signIn(['permissions' => self::DESK, 'roles' => ['admin_staff']]);
        Http::fake([self::API.'admissions/options' => Http::response(['data' => [
            'quotas' => [['value' => 'cet', 'label' => 'CET / Government', 'needs_approval' => false], ['value' => 'management', 'label' => 'Management', 'needs_approval' => true]],
            'statuses' => [['value' => 'submitted', 'label' => 'Submitted', 'final' => false], ['value' => 'offered', 'label' => 'Offered', 'final' => false]],
            'categories' => [['value' => 'GM', 'label' => 'General merit']],
            'qualification_levels' => [['value' => 'sslc', 'label' => 'SSLC / 10th', 'document' => 'sslc_marks_card', 'document_label' => 'SSLC marks card'], ['value' => 'puc', 'label' => 'PUC / 12th', 'document' => 'puc_marks_card', 'document_label' => 'PUC marks card'], ['value' => 'degree', 'label' => 'Degree / graduation', 'document' => 'degree_marks_card', 'document_label' => 'Degree marks cards or consolidated marks card']],
            'qualification_fields' => [['value' => 'board', 'label' => 'Board / university'], ['value' => 'institution', 'label' => 'School / college'], ['value' => 'register_number', 'label' => 'Register number'], ['value' => 'year_of_passing', 'label' => 'Year of passing'], ['value' => 'score', 'label' => 'Marks (percentage, CGPA or grade)']],
            'score_types' => [['value' => 'percentage', 'label' => 'Percentage'], ['value' => 'cgpa', 'label' => 'CGPA'], ['value' => 'grade', 'label' => 'Grade']],
        ]])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function seat(array $overrides = []): array
    {
        return array_replace(['id' => 's1', 'programme' => ['id' => 'p1', 'code' => 'BE-CSE', 'name' => 'B.E. Computer Science'], 'quota' => 'cet', 'total' => 60, 'filled' => 12, 'available' => 48, 'min_percentage' => 60.0, 'admission_fee' => 85000.0, 'needs_approval' => false], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function cycle(array $overrides = []): array
    {
        return array_replace(['id' => 'c1', 'name' => 'B.E. 2026', 'status' => 'open', 'is_accepting' => true, 'academic_year' => ['id' => 'y1', 'name' => '2026-27'], 'opens_on' => '2026-10-01', 'closes_on' => '2026-11-30', 'application_fee' => 500.0, 'offer_valid_days' => 7, 'required_documents' => ['marks_card'], 'instructions' => 'Bring originals.', 'applications_count' => 3, 'seats' => [$this->seat()]], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function application(string $status = 'submitted', array $overrides = []): array
    {
        return array_replace([
            'id' => 'a1', 'application_no' => 'RVCE/APP/2026/00001', 'status' => $status, 'status_label' => ucfirst(str_replace('_', ' ', $status)),
            'cycle' => ['id' => 'c1', 'name' => 'B.E. 2026'], 'seat' => $this->seat(),
            'applicant' => ['id' => 'u9', 'name' => 'Meera Nair', 'email' => 'meera@example.com', 'mobile' => null],
            'category' => 'GM', 'qualifying_percentage' => 82.5, 'remarks' => null, 'can_edit' => in_array($status, ['draft', 'correction_requested'], true),
            'submitted_at' => now()->toIso8601String(), 'offered_at' => null, 'offer_expires_at' => now()->addDays(5)->toIso8601String(), 'admitted_at' => null, 'register_no' => null, 'created_at' => now()->toIso8601String(),
            'personal' => ['full_name' => 'Meera Nair', 'gender' => 'female'], 'guardian' => [], 'academic' => ['percentage' => 82.5, 'board' => 'Karnataka PUC'], 'entrance' => ['exam' => 'KCET', 'rank' => 4512],
            'fee_amount' => null, 'fee_reference' => null, 'required_documents' => ['marks_card'],
            'documents' => [['id' => 'd1', 'document_type' => 'marks_card', 'file_id' => '01JBXFILE00000000000000001', 'file_name' => 'marks.pdf', 'status' => 'verified', 'remarks' => null, 'verified_at' => null]],
            'history' => [['from' => null, 'to' => 'draft', 'remarks' => null, 'by' => 'Meera Nair', 'at' => now()->toIso8601String()], ['from' => 'draft', 'to' => $status, 'remarks' => null, 'by' => 'Meera Nair', 'at' => now()->toIso8601String()]],
        ], $overrides);
    }

    public function test_admission_pages_need_permission(): void
    {
        $this->fakeShell();

        $this->signIn(['permissions' => ['identity.users.view'], 'roles' => ['faculty']])->get(route('applications.index'))->assertForbidden();
        $this->signIn(['permissions' => ['admissions.applications.view']])->get(route('admission-cycles.index'))->assertForbidden();
    }

    public function test_cycle_create_cleans_document_names(): void
    {
        Http::fake([
            self::API.'academic-years*' => Http::response(['data' => [['id' => 'y1', 'name' => '2026-27']]]),
            self::API.'admission-cycles*' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => $this->cycle()], 201) : Http::response(['data' => [$this->cycle()]]),
        ]);

        Livewire::test(Cycles::class)
            ->assertSee('B.E. 2026')
            ->assertSee('Accepting')
            ->call('openCreate')
            ->set('form.academic_year_id', 'y1')->set('form.name', 'MBA 2026')->set('form.opens_on', '2026-11-01')->set('form.closes_on', '2026-12-15')
            ->set('form.required_documents', 'Marks card, transfer certificate, marks card')
            ->call('save')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['required_documents'] === ['marks_card', 'transfer_certificate'] && $r['offer_valid_days'] === 7);
    }

    public function test_cycle_page_shows_seat_matrix_and_adds_seats(): void
    {
        Http::fake([
            self::API.'programmes*' => Http::response(['data' => [['id' => 'p2', 'code' => 'BE-ECE', 'name' => 'B.E. Electronics']]]),
            self::API.'admission-cycles/c1/seats' => Http::response(['data' => $this->seat(['id' => 's2'])], 201),
            self::API.'admission-cycles/c1' => Http::response(['data' => $this->cycle()]),
        ]);

        Livewire::test(CycleShow::class, ['cycle' => 'c1'])
            ->assertSee('B.E. Computer Science')
            ->assertSee('CET / Government')
            ->assertSee('12 / 60')
            ->call('editSeat')
            ->set('seatForm.programme_id', 'p2')->set('seatForm.quota', 'management')->set('seatForm.total', '30')
            ->call('saveSeat')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'admission-cycles/c1/seats') && $r['quota'] === 'management' && $r['total'] === 30 && $r['min_percentage'] === null);
    }

    public function test_desk_list_filters_by_cycle_and_shows_counts(): void
    {
        Http::fake([
            self::API.'applications/summary*' => Http::response(['data' => ['submitted' => 4, 'offered' => 1]]),
            self::API.'applications*' => Http::response(['data' => [$this->application()], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 25, 'total' => 1]]),
            self::API.'admission-cycles*' => Http::response(['data' => [$this->cycle()]]),
            self::API.'programmes*' => Http::response(['data' => []]),
        ]);

        Livewire::test(Desk::class)
            ->assertSee('Meera Nair')
            ->assertSee('RVCE/APP/2026/00001')
            ->set('filters.cycle', 'c1')
            ->assertSeeInOrder(['Submitted', '4']);

        Http::assertSent(fn (Request $r) => str_contains(urldecode($r->url()), 'applications/summary') && str_contains(urldecode($r->url()), 'filter[cycle]=c1'));
    }

    public function test_desk_verifies_offers_and_confirms(): void
    {
        // A tiny stand-in for the API: each action moves the state; reads return the current state.
        // (The applicant accepts the offer elsewhere, so "offer" lands on offer_accepted here.)
        $state = 'submitted';
        $after = ['complete-verification' => 'eligible', 'offer' => 'offer_accepted', 'confirm' => 'admitted'];
        $admitted = ['register_no' => 'RVCE26BECSE001', 'fee_amount' => 85000.0, 'fee_reference' => 'RCPT-9', 'admitted_at' => now()->toIso8601String()];

        Http::fake([self::API.'applications/a1*' => function (Request $r) use (&$state, $after, $admitted) {
            if ($r->method() === 'POST') {
                $state = $after[basename(parse_url($r->url(), PHP_URL_PATH))] ?? $state;
            }

            return Http::response(['data' => $this->application($state, $state === 'admitted' ? $admitted : [])]);
        }]);

        Livewire::test(DeskShow::class, ['application' => 'a1'])
            ->assertSee('Complete verification')
            ->assertSee('KCET')
            ->call('completeVerification')
            ->assertSee('Offer seat')
            ->call('offer')
            ->call('openConfirm')
            ->assertSet('fee.amount', '85000')
            ->call('confirm')
            ->assertHasErrors(['fee.reference'])
            ->set('fee.reference', 'RCPT-9')
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertSee('RVCE26BECSE001');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'a1/confirm') && $r['fee_amount'] === 85000.0 && $r['fee_reference'] === 'RCPT-9');
    }

    public function test_ai_reading_shows_typed_versus_read_with_mismatches(): void
    {
        Http::fake([
            self::API.'ai/status' => Http::response(['data' => ['configured' => true, 'documents' => true]]),
            // The click starts a reading (202); the page polls until it is done.
            self::API.'ai/applications/a1/documents/d1/read' => fn (Request $r) => $r->method() === 'POST'
                ? Http::response(['data' => ['status' => 'reading', 'result' => null, 'message' => null, 'retry_after' => 0]], 202)
                : Http::response(['data' => ['status' => 'done', 'message' => null, 'retry_after' => 0, 'result' => ['document_type' => 'marks_card', 'kind' => 'puc_marks_card', 'kind_label' => 'PUC / 12th marks card', 'confidence' => 0.9, 'status' => 'checked', 'message' => null, 'legible' => true, 'notes' => 'Clear scan.', 'mismatches' => 1, 'fields' => [
                    ['field' => 'name', 'label' => 'Name', 'typed' => 'Meera Nair', 'read' => 'NAIR MEERA', 'match' => true],
                    ['field' => 'percentage', 'label' => 'Percentage', 'typed' => '82.5', 'read' => '78.2', 'match' => false],
                ]]]]),
            self::API.'applications/a1' => Http::response(['data' => $this->application('submitted')]),
        ]);

        Livewire::test(DeskShow::class, ['application' => 'a1'])
            ->assertSee('Read with AI')
            ->call('readDocument', 'd1')
            ->assertSee('Reading…')->assertSeeHtml('wire:poll.4s="pollAi"')
            ->call('pollAi')
            ->assertSee('NAIR MEERA')->assertSee('78.2')->assertSee('1 mismatch')->assertSee('Differs')->assertSee('Clear scan.')->assertSee('View AI reading')
            ->assertDontSeeHtml('wire:poll.4s="pollAi"');
    }

    public function test_a_busy_ai_is_shown_once_on_its_document_and_not_in_the_review_forms(): void
    {
        Http::fake([
            self::API.'ai/status' => Http::response(['data' => ['configured' => true, 'documents' => true]]),
            self::API.'ai/applications/a1/documents/d1/read' => Http::response(['data' => ['status' => 'failed', 'result' => null, 'message' => 'AI is busy right now. You can try again in 45 s.', 'retry_after' => 45]]),
            self::API.'applications/a1' => Http::response(['data' => $this->application('submitted')]),
        ]);

        Livewire::test(DeskShow::class, ['application' => 'a1'])
            ->call('readDocument', 'd1')
            ->assertSet('formError', null)
            ->assertSeeHtml('You can try again in 45 s.')
            ->assertDispatched('toast', type: 'warning', title: 'AI could not read this document');
    }

    public function test_corrections_and_rejections_need_remarks(): void
    {
        Http::fake([
            self::API.'applications/a1/request-correction' => Http::response(['data' => $this->application('correction_requested')]),
            self::API.'applications/a1' => Http::response(['data' => $this->application('submitted')]),
        ]);

        Livewire::test(DeskShow::class, ['application' => 'a1'])
            ->call('openDecision', 'request-correction')
            ->call('decide', 'request-correction')
            ->assertHasErrors(['remarks'])
            ->set('remarks', 'Upload a clear marks card')
            ->call('decide', 'request-correction')
            ->assertHasNoErrors()
            ->call('decide', 'delete-everything');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'request-correction') && $r['remarks'] === 'Upload a clear marks card');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'delete-everything'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function qualifications(): array
    {
        $all = ['board', 'institution', 'register_number', 'year_of_passing', 'score'];

        return [
            ['level' => 'sslc', 'label' => 'SSLC / 10th', 'required' => true, 'fields' => $all, 'document' => 'sslc_marks_card', 'document_label' => 'SSLC marks card'],
            ['level' => 'puc', 'label' => 'PUC / 12th', 'required' => true, 'fields' => $all, 'document' => 'puc_marks_card', 'document_label' => 'PUC marks card'],
        ];
    }

    public function test_admin_chooses_the_previous_education_a_cycle_asks_for(): void
    {
        Http::fake([
            self::API.'academic-years*' => Http::response(['data' => [['id' => 'y1', 'name' => '2026-27']]]),
            self::API.'admission-cycles*' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => $this->cycle()], 201) : Http::response(['data' => [$this->cycle()]]),
        ]);

        Livewire::test(Cycles::class)
            ->call('openCreate')
            ->assertSee('Ask for SSLC / 10th')->assertSee('Ask for Degree / graduation')->assertDontSee('Mandatory fields')
            ->set('form.qualifications.sslc.asked', true)->set('form.qualifications.puc.asked', true)
            ->assertSee('Mandatory fields')
            ->set('form.qualifications.puc.required', false)->set('form.qualifications.puc.fields', ['board', 'score'])
            ->set('form.academic_year_id', 'y1')->set('form.name', 'MCA 2026')->set('form.opens_on', '2026-11-01')->set('form.closes_on', '2026-12-15')
            ->set('form.required_documents', 'Transfer certificate')
            ->call('save')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['required_documents'] === ['transfer_certificate'] && $r['qualifications'] === [
            ['level' => 'sslc', 'required' => true, 'fields' => ['board', 'institution', 'register_number', 'year_of_passing', 'score']],
            ['level' => 'puc', 'required' => false, 'fields' => ['board', 'score']],
        ]);
    }

    public function test_applicant_enters_each_qualification_and_sees_which_marks_card_to_upload(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['applicant']]);
        $sslc = ['board' => 'KSEEB', 'institution' => 'Sri Vidya High School', 'register_number' => '2019 12345', 'year_of_passing' => 2022, 'score_type' => 'percentage', 'score' => '91.2'];
        Http::fake([
            self::API.'me/applications/a1' => Http::response(['data' => $this->application('draft', [
                'qualifications' => $this->qualifications(), 'required_documents' => ['sslc_marks_card', 'puc_marks_card'], 'documents' => [],
                'qualifying_percentage' => null, 'academic' => ['education' => ['sslc' => $sslc]],
            ])]),
        ]);

        Livewire::test(MyApplication::class, ['application' => 'a1'])
            ->assertSee('Previous education')->assertSee('SSLC / 10th')->assertSee('PUC / 12th')
            ->assertSee('Upload: SSLC marks card')->assertSee('For your PUC / 12th details above')
            ->assertSet('form.academic.education.sslc.register_number', '2019 12345')
            ->set('form.academic.education.puc.board', 'Karnataka PUC')->set('form.academic.education.puc.year_of_passing', '2024')
            ->set('form.academic.education.puc.score_type', 'grade')->set('form.academic.education.puc.score', 'A+')
            ->call('save')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT'
            && $r['academic']['education']['puc'] === ['board' => 'Karnataka PUC', 'year_of_passing' => 2024, 'score_type' => 'grade', 'score' => 'A+']
            && $r['academic']['education']['sslc']['register_number'] === '2019 12345');
    }

    public function test_ai_reading_names_the_qualification_and_marks_each_field(): void
    {
        $education = ['sslc' => ['board' => 'KSEEB', 'institution' => 'Sri Vidya High School', 'register_number' => '201912345', 'year_of_passing' => 2022, 'score_type' => 'percentage', 'score' => '91.2']];
        Http::fake([
            self::API.'ai/status' => Http::response(['data' => ['configured' => true, 'documents' => true]]),
            self::API.'ai/applications/a1/documents/d1/read' => Http::response(['data' => ['status' => 'done', 'message' => null, 'retry_after' => 0, 'result' => [
                'document_type' => 'sslc_marks_card', 'kind' => 'sslc_marks_card', 'kind_label' => 'SSLC / 10th marks card', 'qualification' => 'SSLC / 10th', 'confidence' => 0.95, 'status' => 'checked', 'message' => null, 'legible' => true, 'notes' => '', 'mismatches' => 1, 'fields' => [
                    ['field' => 'register_number', 'label' => 'Register number', 'typed' => '201912345', 'read' => '2019 12345', 'match' => true],
                    ['field' => 'score', 'label' => 'Percentage', 'typed' => '91.2', 'read' => '88.4', 'match' => false],
                    ['field' => 'institution', 'label' => 'School / college', 'typed' => null, 'read' => 'Sri Vidya', 'match' => null],
                ]]]]),
            self::API.'applications/a1' => Http::response(['data' => $this->application('submitted', [
                'qualifications' => $this->qualifications(), 'academic' => ['education' => $education],
                'documents' => [['id' => 'd1', 'document_type' => 'sslc_marks_card', 'file_id' => '01JBXFILE00000000000000001', 'file_name' => 'sslc.pdf', 'status' => 'pending', 'remarks' => null, 'verified_at' => null]],
            ])]),
        ]);

        Livewire::test(DeskShow::class, ['application' => 'a1'])
            ->assertSee('Previous education')->assertSee('Sri Vidya High School')->assertSee('91.2%')->assertSee('SSLC marks card')
            ->call('readDocument', 'd1')
            ->assertSee('Compared with the SSLC / 10th details')->assertSee('Entered for SSLC / 10th')
            ->assertSee('1 of 2 checked fields match; 1 differ.')->assertSee('Matches')->assertSee('Differs')->assertSee('Not entered');
    }

    public function test_applicant_applies_from_an_open_cycle(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['applicant']]);
        Http::fake([
            self::API.'admissions/cycles/open' => Http::response(['data' => [$this->cycle()]]),
            self::API.'me/applications' => fn (Request $r) => $r->method() === 'POST' ? Http::response(['data' => $this->application('draft')], 201) : Http::response(['data' => []]),
        ]);

        Livewire::test(MyApplications::class)
            ->assertSee('B.E. 2026')
            ->assertSee('48 seats left')
            ->call('apply', 's1')
            ->assertRedirect(route('my-applications.show', 'a1'));
    }

    public function test_applicant_fills_uploads_and_submits(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['applicant']]);
        Http::fake([
            self::API.'files' => Http::response(['data' => ['id' => '01JBXFILE00000000000000002']], 201),
            self::API.'me/applications/a1/documents' => Http::response(['data' => $this->application('draft')]),
            self::API.'me/applications/a1/submit' => Http::response(['data' => $this->application('submitted')]),
            self::API.'me/applications/a1' => fn (Request $r) => Http::response(['data' => $this->application('draft', ['documents' => [], 'qualifying_percentage' => null, 'academic' => []])]),
        ]);

        Livewire::test(MyApplication::class, ['application' => 'a1'])
            ->assertSee('Qualifying exam %')
            ->assertSee('Marks card')
            ->set('uploads.marks_card', UploadedFile::fake()->create('marks.pdf', 100, 'application/pdf'))
            ->assertHasNoErrors()
            ->set('form.academic.percentage', '82.5')->set('form.academic.year_of_passing', '2026')
            ->call('submit')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'a1/documents') && $r['document_type'] === 'marks_card' && $r['file_id'] === '01JBXFILE00000000000000002');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['academic'] === ['percentage' => 82.5, 'board' => 'Karnataka PUC', 'year_of_passing' => 2026] || ($r->method() === 'PUT' && ($r['academic']['percentage'] ?? null) === 82.5));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'a1/submit'));
    }

    public function test_applicant_is_told_at_once_when_the_upload_is_the_wrong_document(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['applicant']]);
        Http::fake([
            self::API.'ai/status' => Http::response(['data' => ['configured' => true, 'documents' => true]]),
            self::API.'files' => Http::response(['data' => ['id' => '01JBXFILE00000000000000002']], 201),
            self::API.'ai/me/applications/a1/documents/d1/check' => fn (Request $r) => $r->method() === 'POST'
                ? Http::response(['data' => ['status' => 'reading', 'result' => null, 'message' => null, 'retry_after' => 0]], 202)
                : Http::response(['data' => ['status' => 'done', 'message' => null, 'retry_after' => 0, 'result' => ['status' => 'wrong_document', 'kind' => 'aadhaar', 'mismatches' => 0, 'fields' => [],
                    'message' => 'This looks like the Aadhaar card, not the SSLC / 10th marks card. Please upload the SSLC / 10th marks card.']]]),
            self::API.'me/applications/a1/documents' => Http::response(['data' => $this->application('draft')]),
            self::API.'me/applications/a1' => Http::response(['data' => $this->application('draft', ['documents' => []])]),
        ]);

        Livewire::test(MyApplication::class, ['application' => 'a1'])
            ->set('uploads.marks_card', UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'))
            ->assertSee('Checking your document…')
            ->call('pollChecks')
            ->assertSee('This looks like the Aadhaar card, not the SSLC / 10th marks card.');
    }

    public function test_applicant_accepts_offer(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['applicant']]);
        Http::fake([
            self::API.'me/applications/a1/accept-offer' => Http::response(['data' => $this->application('offer_accepted')]),
            self::API.'me/applications/a1' => Http::response(['data' => $this->application('offered')]),
        ]);

        Livewire::test(MyApplication::class, ['application' => 'a1'])
            ->assertSee('You have been offered a seat')
            ->assertSee('85,000')
            ->call('acceptOffer');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'a1/accept-offer'));
    }

    public function test_offer_letter_can_be_downloaded_once_a_seat_is_offered(): void
    {
        $id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
        $letter = route('documents.pdf', ['offer-letter', $id]);
        $this->signIn(['permissions' => ['admissions.applications.view'], 'roles' => ['applicant']]);
        Http::fake([
            self::API.'me/applications/a1' => Http::response(['data' => $this->application('submitted', ['offer_letter' => false])]),
            self::API.'me/applications/'.$id => Http::response(['data' => $this->application('admitted', ['id' => $id, 'offer_letter' => true, 'register_no' => 'BIT26BECSE001'])]),
            self::API.'applications/'.$id.'/offer-letter/pdf' => Http::response('%PDF-offer', 200, ['Content-Type' => 'application/pdf']),
            self::API.'applications/'.$id => Http::response(['data' => $this->application('offered', ['id' => $id, 'offer_letter' => true])]),
        ]);

        Livewire::test(MyApplication::class, ['application' => 'a1'])->assertDontSee('Offer letter');
        Livewire::test(MyApplication::class, ['application' => $id])->assertSeeHtml($letter);
        Livewire::test(DeskShow::class, ['application' => $id])->assertSeeHtml($letter);
        $this->get($letter)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertSee('%PDF-offer', false);
    }

    public function test_candidate_pays_the_admission_fee_online(): void
    {
        $this->signIn(['permissions' => [], 'roles' => ['applicant']]);
        $paid = false;
        Http::fake([
            self::API.'me/applications/a1/pay' => function (Request $r) use (&$paid) {
                if ($r['outcome'] === 'failure') {
                    return Http::response($this->apiError('The payment was declined by the bank (simulated).', 'PAYMENT_FAILED'), 422);
                }
                $paid = true;

                return Http::response(['data' => $this->application('admitted', ['register_no' => 'BIT26BECSE001'])]);
            },
            self::API.'me/applications/a1' => function () use (&$paid) {
                return Http::response(['data' => $paid ? $this->application('admitted', ['register_no' => 'BIT26BECSE001']) : $this->application('offer_accepted')]);
            },
        ]);

        Livewire::test(MyApplication::class, ['application' => 'a1'])
            ->assertSee('Pay admission fee')->assertSee('85,000')
            ->call('openPayment')
            ->set('payMethod', 'card')
            ->call('pay', 'failure')
            ->assertSee('declined by the bank')
            ->call('pay', 'success')
            ->assertSee('BIT26BECSE001')
            ->assertDontSee('Pay admission fee');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'a1/pay') && $r['method'] === 'card' && $r['outcome'] === 'success');
    }

    public function test_public_apply_page_lists_open_programmes(): void
    {
        Http::fake([
            self::API.'public/bit/admissions' => Http::response(['data' => ['institution' => ['code' => 'BIT', 'name' => 'Bangalore Institute of Technology', 'short_name' => 'BIT'], 'cycles' => [$this->cycle()]]]),
            self::API.'public/nope/admissions' => Http::response($this->apiError('Not found.', 'NOT_FOUND'), 404),
            self::API.'public/admissions/colleges' => Http::response(['data' => [
                ['code' => 'BIT', 'name' => 'Bangalore Institute of Technology', 'short_name' => 'BIT', 'city' => 'Bengaluru', 'is_open' => true, 'closes_on' => '2026-12-31', 'programmes' => ['B.E. Computer Science']],
                ['code' => 'KIT', 'name' => 'Kaveri Institute of Technology', 'short_name' => 'KIT', 'city' => 'Mysuru', 'is_open' => false, 'closes_on' => null, 'programmes' => []],
            ]]),
        ]);

        Livewire::test(Apply::class, ['institution' => 'bit'])
            ->assertSee('Bangalore Institute of Technology')->assertSee('B.E. Computer Science')->assertSee('48')->assertSee('Create candidate account')
            ->assertSee('Choose another college')->assertSee(route('register', 'bit'));
        Livewire::test(Apply::class, ['institution' => 'nope'])->assertSee('No college found')->assertSee('Kaveri Institute of Technology');

        // Without a code the applicant chooses among the colleges taking applications.
        Livewire::test(Apply::class)
            ->assertSee('Choose the college you want to apply to')
            ->assertSee('Bangalore Institute of Technology')->assertSee('Kaveri Institute of Technology')->assertSee('Admissions are closed right now.')
            ->assertSee(route('apply', 'kit'))
            ->set('code', 'BIT')->call('find')->assertRedirect(route('apply', 'bit'));
        Livewire::test(Login::class)->assertSee('Choose a college and apply')->assertSee(route('apply'));
    }
}
