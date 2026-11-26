<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocumentsTest extends TestCase
{
    public function test_pdf_is_streamed_from_the_api(): void
    {
        $this->signIn(['roles' => ['student']]);
        Http::fake([self::API.'me/grade-card/01ARZ3NDEKTSV4RRFFQ69G5FAV/pdf' => Http::response('%PDF-1.7 test', 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="grade-card.pdf"'])]);

        $this->get(route('documents.pdf', ['grade-card', '01ARZ3NDEKTSV4RRFFQ69G5FAV']))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertSee('%PDF-1.7', false);
    }

    public function test_official_exam_timetable_is_downloaded_or_opened_to_print(): void
    {
        $this->signIn(['permissions' => ['exams.cycles.manage'], 'roles' => ['examiner']]);
        Http::fake([self::API.'exam-cycles/01KAZ3NDEKTSV4RRFFQ69G5FAV/timetable/pdf*' => Http::response('%PDF-1.7 timetable', 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="exam-timetable-mca-sem-1.pdf"'])]);

        $this->get(route('documents.pdf', ['exam-timetable', '01KAZ3NDEKTSV4RRFFQ69G5FAV', 'programme_id' => 'pm1', 'semester' => 1]))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="exam-timetable-mca-sem-1.pdf"');
        $this->get(route('documents.pdf', ['exam-timetable', '01KAZ3NDEKTSV4RRFFQ69G5FAV', 'programme_id' => 'pm1', 'semester' => 1, 'print' => 1]))
            ->assertOk()->assertHeader('Content-Disposition', 'inline; filename="exam-timetable-mca-sem-1.pdf"');

        Http::assertSent(fn ($r) => str_contains($r->url(), 'programme_id=pm1') && str_contains($r->url(), 'semester=1') && ! str_contains($r->url(), 'inline'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'inline=1'));
    }

    public function test_uploaded_file_downloads_through_its_signed_link(): void
    {
        $this->signIn(['roles' => ['faculty']]);
        $signed = 'http://api.test/api/v1/files/01M81S8AQMPS91JKBH35SQ0G2E/download?user=u1&expires=1&signature=abc';
        Http::fake([
            self::API.'files/01M81S8AQMPS91JKBH35SQ0G2E/download-url' => Http::response(['data' => ['url' => $signed, 'expires_in_seconds' => 300]]),
            self::API.'files/01M81S8AQMPS91JKBH35SQ0G2E/download*' => Http::response('%PDF-1.7 notes', 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="unit-3.pdf"']),
            self::API.'files/01ARZ3NDEKTSV4RRFFQ69G5FAV/download-url' => Http::response(['message' => 'Forbidden.'], 403),
        ]);

        $this->get(route('files.download', '01M81S8AQMPS91JKBH35SQ0G2E'))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'inline; filename="unit-3.pdf"')->assertSee('%PDF-1.7 notes', false);
        Http::assertSent(fn ($r) => $r->url() === $signed);
        $this->get(route('files.download', '01ARZ3NDEKTSV4RRFFQ69G5FAV'))->assertForbidden();
    }

    public function test_public_verify_page_shows_genuine_and_unknown_codes(): void
    {
        Http::fake([
            self::API.'verify/ABCD-1234' => Http::response(['data' => ['code' => 'ABCD-1234', 'type' => 'grade_card', 'title' => 'Grade card — Semester 2', 'issued_to' => 'Pranav Iyer', 'institution' => 'Bangalore Institute of Technology', 'issued_at' => '2026-11-11T10:00:00+05:30', 'summary' => ['SGPA' => 8.1]]]),
            self::API.'verify/*' => Http::response(['message' => 'No document has this code.'], 404),
        ]);

        $this->get('/verify/abcd-1234')->assertOk()->assertSee('genuine')->assertSee('Pranav Iyer')->assertSee('8.1');
        $this->get('/verify/ZZZZ-0000')->assertOk()->assertSee('No document has this code');
    }
}
