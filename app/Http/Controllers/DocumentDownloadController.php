<?php

namespace App\Http\Controllers;

use App\Api\CampusApi;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams an official PDF (receipt, payslip, hall ticket, grade card, offer letter) from the API; the API checks access.
 */
class DocumentDownloadController extends Controller
{
    /** @var array<string, string> document type => API path pattern */
    public const PATHS = [
        'receipt' => 'fee-payments/%s/pdf',
        'payslip' => 'payslips/%s/pdf',
        'hall-ticket' => 'me/hall-ticket/%s/pdf',
        'grade-card' => 'me/grade-card/%s/pdf',
        'offer-letter' => 'applications/%s/offer-letter/pdf',
        'question-paper' => 'question-papers/%s/pdf',
        'answer-key' => 'question-papers/%s/answer-key.pdf',
        'exam-timetable' => 'exam-cycles/%s/timetable/pdf',
        'student-list' => 'students/list-pdf',
        'timetable' => 'timetables/pdf',
    ];

    /** @var list<string> query values passed on to the API (which document of the record) */
    private const QUERY = ['programme_id', 'semester', 'by', 'department_id', 'section_id', 'lab_batch_id', 'employee_id', 'term_id'];

    /**
     * `?print=1` opens the PDF in the browser (to print) instead of downloading it. Lists (student-list, timetable) have
     * no record id: which list comes from the query.
     */
    public function __invoke(Request $request, CampusApi $api, string $type, ?string $id = null): Response
    {
        abort_unless(isset(self::PATHS[$type]), 404);
        $print = $request->boolean('print');
        $response = $api->download(sprintf(self::PATHS[$type], $id), [...$request->only(self::QUERY), ...($print ? ['inline' => 1] : [])]);
        $disposition = $response->header('Content-Disposition') ?: 'attachment; filename="'.$type.'.pdf"';

        return response($response->body(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $print ? preg_replace('/^attachment/', 'inline', $disposition) : $disposition,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
