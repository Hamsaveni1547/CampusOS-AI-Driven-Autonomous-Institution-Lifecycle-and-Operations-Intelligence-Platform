<?php

namespace Tests\Feature\Ui;

use App\Auth\CurrentUser;
use App\Support\Navigation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The sidebar each built-in role sees, using the role's real permissions (tests/Fixtures/role-permissions.json,
 * exported from the backend's built-in roles). If a menu changes on purpose, update the expectation here.
 */
class NavigationByRoleTest extends TestCase
{
    private const HOME = ['Home', 'Notifications', 'Ask CampusOS', 'Calendar', 'Announcements'];

    private const CAMPUS = ['Library', 'My library', 'Give feedback', 'My complaints'];

    private const ME = ['My leave', 'My payslips', 'Maintenance requests'];

    /**
     * @return array<string, array{0: string, 1: array<string, list<string>>}>
     */
    public static function menus(): array
    {
        return [
            'applicant' => ['applicant', ['Home' => ['Home', 'Notifications', 'Calendar', 'Announcements'], 'My application' => ['My applications']]],
            'student' => ['student', [
                'Home' => self::HOME,
                'My studies' => ['My classes', 'My syllabus', 'My timetable', 'My attendance', 'My marks', 'My assignments', 'My learning', 'My exams', 'My results', 'Term registration'],
                'My campus' => ['My fees', 'My mentor', 'My record', ...self::CAMPUS],
            ]],
            'faculty' => ['faculty', [
                'Home' => self::HOME, 'My campus' => self::CAMPUS,
                'Me' => ['My leave', 'My payslips', 'Feedback on my teaching', 'Maintenance requests'],
                'Teaching' => ['My classes', 'My timetable', 'Take attendance', 'Question bank', 'Paper setting', 'My mentees'],
                'Students' => ['Students'], 'Examinations' => ['Exam cycles'], 'Campus' => ['Room bookings'], 'Insights' => ['Timetable views'], 'Academic setup' => ['Syllabus'],
            ]],
            'hod' => ['hod', [
                'Home' => self::HOME, 'My campus' => self::CAMPUS,
                'Me' => ['My leave', 'My payslips', 'Feedback on my teaching', 'Maintenance requests'],
                'Teaching' => ['My classes', 'My timetable', 'Take attendance', 'Question bank', 'Paper setting', 'My mentees'],
                'Approvals' => ['Internal marks', 'Staff leave', 'Term registrations', 'Student corrections', 'Complaints'],
                'Students' => ['Students', 'Mentoring & at-risk', 'Attendance shortage'],
                'Examinations' => ['Exam cycles', 'Question papers'],
                'HR & payroll' => ['Staff'],
                'Campus' => ['Room bookings', 'Assets'],
                'Insights' => ['Reports', 'Feedback surveys', 'Feedback mood', 'Timetable views'],
                'Academic setup' => ['Timetables', 'Courses', 'Syllabus', 'Curricula', 'Course offerings', 'Faculty allocation', 'Sections & lab batches', 'Periods'],
            ]],
            'accounts' => ['finance_officer', [
                'Home' => self::HOME, 'My campus' => self::CAMPUS, 'Me' => self::ME,
                'Students' => ['Students'], 'Finance' => ['Collect fees', 'Concessions', 'Fee reports'], 'HR & payroll' => ['Staff', 'Payroll', 'Salaries'],
                'Insights' => ['Reports'], 'Office setup' => ['Fee setup'],
            ]],
            'librarian' => ['librarian', ['Home' => self::HOME, 'My campus' => self::CAMPUS, 'Me' => self::ME, 'Campus' => ['Library desk'], 'Insights' => ['Reports'], 'Office setup' => ['Imports']]],
            'staff' => ['staff', ['Home' => self::HOME, 'My campus' => self::CAMPUS, 'Me' => self::ME]],
        ];
    }

    /**
     * @param  array<string, list<string>>  $expected
     */
    #[DataProvider('menus')]
    public function test_each_role_sees_its_own_menu(string $role, array $expected): void
    {
        $this->assertSame($expected, $this->menu($role));
    }

    public function test_setup_groups_start_closed_and_every_screen_appears_once(): void
    {
        $sections = collect($this->sections('institution_admin'))->keyBy('label');

        $this->assertFalse($sections['Academic setup']['open']);
        $this->assertFalse($sections['Administration']['open']);
        $this->assertTrue($sections['Approvals']['open']);
        $this->assertArrayNotHasKey('My studies', $sections->all(), 'staff do not get student screens');

        $urls = $sections->flatMap(fn (array $s) => array_column($s['items'], 'url'));
        $this->assertSame($urls->count(), $urls->unique()->count());
        $this->assertContains('Settings', array_column($sections['Administration']['items'], 'label'));
    }

    public function test_platform_group_only_for_platform_admins(): void
    {
        $this->assertArrayNotHasKey('Platform', $this->menu('institution_admin'));
        $platform = new CurrentUser(['id' => 'p', 'name' => 'P', 'email' => 'p@x', 'is_platform_admin' => true, 'roles' => [], 'permissions' => [], 'institution' => null]);
        $this->assertContains('Platform', array_column(app(Navigation::class)->sections($platform), 'label'));
    }

    /**
     * @return array<string, list<string>>
     */
    private function menu(string $role): array
    {
        return collect($this->sections($role))->mapWithKeys(fn (array $s) => [$s['label'] => array_column($s['items'], 'label')])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sections(string $role): array
    {
        $permissions = json_decode((string) file_get_contents(base_path('tests/Fixtures/role-permissions.json')), true)[$role];
        $user = new CurrentUser(['id' => 'u', 'name' => 'U', 'email' => 'u@x', 'is_platform_admin' => false, 'roles' => [$role], 'permissions' => $permissions, 'institution' => ['id' => 'i']]);

        return app(Navigation::class)->sections($user);
    }
}
