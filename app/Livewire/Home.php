<?php

namespace App\Livewire;

use App\Auth\SessionAuth;
use App\Livewire\Concerns\InteractsWithApi;
use App\Support\AiFeatures;
use App\Support\Attention;
use App\Support\Navigation;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Signed-in home: greeting, current term, account checks, latest notifications,
 * upcoming calendar events and shortcuts to the user's areas.
 */
#[Layout('layouts::app')]
#[Title('Home')]
class Home extends Component
{
    use InteractsWithApi;

    /** Screen names used by dashboard cards, mapped to routes. */
    private const LINKS = [
        'announcements' => 'announcements.index', 'my-attendance' => 'my-attendance.show', 'my-fees' => 'my-fees.show', 'my-results' => 'my-results.show',
        'attendance' => 'attendance.take', 'my-mentees' => 'my-mentees.index', 'my-library' => 'my-library.show', 'students' => 'students.index',
        'reports' => 'reports.index', 'leave-approvals' => 'leave.approvals', 'applications' => 'applications.index', 'complaints' => 'complaints.index',
        'library-desk' => 'library.desk', 'maintenance' => 'maintenance.index', 'marks-approvals' => 'assessment.approvals',
        'term-registrations' => 'term-registrations.index', 'student-corrections' => 'student-change-requests.index', 'paper-setting' => 'paper-setting.index',
        'question-papers' => 'question-papers.index', 'at-risk' => 'mentoring.allocation',
    ];

    /** Quick actions by role, most useful first; only those the person may open are shown (at most four). */
    private const QUICK_ACTIONS = [
        'student' => ['my-timetable.show', 'learning.mine', 'my-attendance.show', 'my-fees.show'],
        'faculty' => ['attendance.take', 'my-classes.index', 'question-bank.index', 'my-mentees.index'],
        'hod' => ['assessment.approvals', 'mentoring.allocation', 'feedback.mood', 'timetables.index'],
        'examiner' => ['exam-cycles.index', 'question-papers.index', 'paper-setting.index'],
        'admin_staff' => ['applications.index', 'students.index', 'fees.collect', 'imports.index'],
        'finance_officer' => ['fees.collect', 'fees.reports', 'fees.concessions'],
        'hr_officer' => ['staff.index', 'leave.approvals', 'payroll-runs.index'],
        'librarian' => ['library.desk', 'library.catalogue'],
        'institution_head' => ['reports.index', 'mentoring.allocation', 'feedback.mood', 'fees.reports'],
        'institution_admin' => ['users.index', 'settings.index', 'reports.index', 'timetables.index'],
        'staff' => ['my-leave.show', 'my-payslips.index', 'maintenance.index'],
        'applicant' => ['my-applications.index'],
    ];

    /** @var array{language: string, summary: string, suggestion: string, focus: string}|null AI explanation of the cards */
    public ?array $explanation = null;

    public function explain(string $language = 'en'): void
    {
        $this->callApi(fn () => $this->api()->get('ai/dashboard/explain', ['language' => $language]), onSuccess: fn ($response) => $this->explanation = (array) $response->data());
    }

    /**
     * A platform administrator belongs to no institution: until they open one, send them to the institution list.
     */
    public function mount(SessionAuth $auth): void
    {
        if ($this->user()?->isPlatformAdmin() && $auth->institutionId() === null && Route::has('platform.institutions.index')) {
            throw new HttpResponseException(redirect()->route('platform.institutions.index'));
        }
    }

    public function render(): View
    {
        $api = $this->api();
        $context = (array) $api->get('academic-context', memoize: true)->data();
        $notifications = $api->me()->notifications()->items;
        $events = $api->endpoint('calendar-events')->all(['from' => now()->toDateString(), 'to' => now()->addDays(30)->toDateString()]);

        $cards = collect((array) ($api->withoutCache(fn () => $api->get('me/dashboard'))->data()['cards'] ?? []))
            ->map(fn (array $card): array => [...$card, 'url' => isset(self::LINKS[$card['link'] ?? '']) ? route(self::LINKS[$card['link']]) : null])->all();

        // A candidate (applicant, not yet a student) sees their application number as their ID.
        $candidate = $this->user()->hasAnyRole(['applicant']) && ! $this->user()->hasAnyRole(['student'])
            ? (collect((array) $api->get('me/applications')->data())->first() ?? [])
            : null;

        $routes = collect($this->user()->roles())->flatMap(fn (string $role) => self::QUICK_ACTIONS[$role] ?? [])->all();
        $attention = collect(app(Attention::class)->items())->map(fn (array $i): array => [...$i, 'url' => isset(self::LINKS[$i['link']]) ? route(self::LINKS[$i['link']]) : null])->all();
        $today = $this->user()->hasAnyRole(['student', 'faculty', 'hod']) ? (array) (rescue(fn () => $api->get('me/timetable', memoize: true)->data()['today'] ?? [], [], false)) : [];

        return view('livewire.home', [
            'cards' => $cards,
            'attention' => $attention,
            'actions' => array_slice(app(Navigation::class)->itemsFor($this->user(), $routes), 0, 4),
            'today' => $today,
            'candidate' => $candidate,
            'aiOn' => app(AiFeatures::class)->on('insights'),
            'term' => $context['term'] ?? null,
            'year' => $context['academic_year'] ?? null,
            'notifications' => array_slice($notifications, 0, 5),
            'events' => array_slice($events, 0, 6),
        ]);
    }
}
