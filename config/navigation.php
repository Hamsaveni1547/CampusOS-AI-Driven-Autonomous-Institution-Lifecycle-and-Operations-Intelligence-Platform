<?php

/*
| Sidebar and command palette, grouped by what the person is doing (not by module).
|
| Group: label, items, and optional:
|   collapsed (true = closed until opened; setup groups), platform (platform admins only).
| Item: label, route (named route), icon (any Lucide name), and a visibility rule:
|   roles       — personal screens ("My …"): shown to these roles
|   permissions — work screens: shown to anyone holding any of these permissions
|   hidden_for  — roles that never see the item, even when their permissions would allow it
|   platform    — platform admins only
|   keywords    — extra words for the command palette
|   badge       — key from GET me/attention whose count shows next to the item
| A screen may be listed in two groups for different audiences (e.g. "My classes" for students and
| for teachers); each person still sees it once. Items whose route does not exist are hidden.
*/

$student = ['student'];
$teacher = ['faculty', 'hod'];
$employee = ['faculty', 'hod', 'staff', 'admin_staff', 'hr_officer', 'finance_officer', 'librarian', 'examiner'];

return [

    [
        'label' => 'Home',
        'items' => [
            ['label' => 'Home', 'route' => 'home', 'icon' => 'house'],
            ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell'],
            ['label' => 'Ask CampusOS', 'route' => 'assistant', 'icon' => 'sparkles', 'permissions' => ['ai.assistant.use'], 'keywords' => 'ai chat assistant bot help'],
            ['label' => 'Calendar', 'route' => 'calendar.index', 'icon' => 'calendar-days', 'keywords' => 'holidays events'],
            ['label' => 'Announcements', 'route' => 'announcements.index', 'icon' => 'megaphone', 'keywords' => 'circular notice'],
        ],
    ],

    // ----- personal ---------------------------------------------------------

    [
        'label' => 'My application',
        'items' => [
            ['label' => 'My applications', 'route' => 'my-applications.index', 'icon' => 'file-pen', 'roles' => ['applicant'], 'keywords' => 'apply admission candidate'],
        ],
    ],

    [
        'label' => 'My studies',
        'items' => [
            ['label' => 'My classes', 'route' => 'my-classes.index', 'icon' => 'book-open', 'roles' => $student, 'keywords' => 'courses syllabus materials'],
            ['label' => 'My syllabus', 'route' => 'my-syllabus.show', 'icon' => 'file-text', 'roles' => $student, 'keywords' => 'syllabus modules outcomes pdf'],
            ['label' => 'My timetable', 'route' => 'my-timetable.show', 'icon' => 'calendar-clock', 'roles' => $student, 'keywords' => 'schedule today classes'],
            ['label' => 'My attendance', 'route' => 'my-attendance.show', 'icon' => 'user-check', 'roles' => $student, 'keywords' => 'percentage shortage'],
            ['label' => 'My marks', 'route' => 'my-marks.show', 'icon' => 'clipboard-list', 'roles' => $student, 'keywords' => 'internal marks tests'],
            ['label' => 'My assignments', 'route' => 'my-assignments.index', 'icon' => 'file-text', 'roles' => $student, 'keywords' => 'homework submit'],
            ['label' => 'My learning', 'route' => 'learning.mine', 'icon' => 'graduation-cap', 'roles' => $student, 'keywords' => 'learning pathway study plan quiz career outcomes co'],
            ['label' => 'My exams', 'route' => 'my-exams.index', 'icon' => 'file-check', 'roles' => $student, 'keywords' => 'hall ticket backlog supplementary'],
            ['label' => 'My results', 'route' => 'my-results.show', 'icon' => 'award', 'roles' => $student, 'keywords' => 'grades sgpa cgpa revaluation'],
            ['label' => 'Term registration', 'route' => 'my-registration.show', 'icon' => 'clipboard-check', 'roles' => $student, 'keywords' => 'register electives semester'],
        ],
    ],

    [
        'label' => 'My campus',
        'items' => [
            ['label' => 'My fees', 'route' => 'my-fees.show', 'icon' => 'wallet', 'roles' => $student, 'keywords' => 'fees receipts dues payment'],
            ['label' => 'My mentor', 'route' => 'my-mentor.show', 'icon' => 'heart-handshake', 'roles' => $student, 'keywords' => 'mentor counsellor meeting'],
            ['label' => 'My record', 'route' => 'my-record.show', 'icon' => 'id-card', 'roles' => $student, 'keywords' => 'profile register number usn documents'],
            ['label' => 'Library', 'route' => 'library.catalogue', 'icon' => 'library-big', 'roles' => [...$student, ...$employee], 'keywords' => 'books catalogue search'],
            ['label' => 'My library', 'route' => 'my-library.show', 'icon' => 'book-open', 'roles' => [...$student, ...$employee], 'keywords' => 'loans renew fines'],
            ['label' => 'Give feedback', 'route' => 'my-surveys.index', 'icon' => 'message-square-heart', 'roles' => [...$student, ...$employee], 'keywords' => 'survey course feedback'],
            ['label' => 'My complaints', 'route' => 'my-complaints.index', 'icon' => 'message-square-warning', 'roles' => [...$student, ...$employee], 'keywords' => 'grievance complaint'],
        ],
    ],

    [
        'label' => 'Me',
        'items' => [
            ['label' => 'My leave', 'route' => 'my-leave.show', 'icon' => 'calendar-x', 'roles' => $employee, 'keywords' => 'apply leave balance'],
            ['label' => 'My payslips', 'route' => 'my-payslips.index', 'icon' => 'banknote', 'roles' => $employee, 'keywords' => 'salary pay'],
            ['label' => 'Feedback on my teaching', 'route' => 'teaching-feedback.show', 'icon' => 'star', 'roles' => $teacher, 'keywords' => 'student feedback ratings'],
            ['label' => 'Maintenance requests', 'route' => 'maintenance.index', 'icon' => 'wrench', 'roles' => $employee, 'keywords' => 'fault repair'],
        ],
    ],

    // ----- work -------------------------------------------------------------

    [
        'label' => 'Teaching',
        'items' => [
            ['label' => 'My classes', 'route' => 'my-classes.index', 'icon' => 'book-open', 'roles' => $teacher, 'keywords' => 'teaching courses syllabus materials marks'],
            ['label' => 'My timetable', 'route' => 'my-timetable.show', 'icon' => 'calendar-clock', 'roles' => $teacher, 'keywords' => 'schedule today classes'],
            ['label' => 'Take attendance', 'route' => 'attendance.take', 'icon' => 'user-check', 'badge' => 'classes-to-mark', 'permissions' => ['attendance.records.mark', 'attendance.records.edit'], 'keywords' => 'mark present absent'],
            ['label' => 'Question bank', 'route' => 'question-bank.index', 'icon' => 'file-question', 'permissions' => ['qbank.questions.contribute', 'qbank.questions.manage', 'qbank.papers.set', 'qbank.papers.review'], 'keywords' => 'questions bloom difficulty ai'],
            // Setters are invited teachers (role); managers hold the permission.
            ['label' => 'Paper setting', 'route' => 'paper-setting.index', 'icon' => 'pen-line', 'badge' => 'paper-setting', 'roles' => [...$teacher, 'examiner'], 'permissions' => ['qbank.requests.manage'], 'keywords' => 'paper setter examination council questions confidential'],
            ['label' => 'My mentees', 'route' => 'my-mentees.index', 'icon' => 'heart-handshake', 'badge' => 'mentees-at-risk', 'permissions' => ['mentoring.mentor'], 'hidden_for' => ['institution_admin'], 'keywords' => 'mentor counselling at risk action plan'],
        ],
    ],

    [
        'label' => 'Approvals',
        'items' => [
            ['label' => 'Internal marks', 'route' => 'assessment.approvals', 'icon' => 'clipboard-check', 'badge' => 'marks-to-verify', 'permissions' => ['assessment.marks.verify', 'assessment.marks.lock', 'assessment.corrections.approve'], 'keywords' => 'verify lock marks corrections'],
            ['label' => 'Staff leave', 'route' => 'leave.approvals', 'icon' => 'calendar-check-2', 'badge' => 'leave-to-approve', 'permissions' => ['leave.approve', 'leave.reports.view'], 'keywords' => 'approve leave who is away'],
            ['label' => 'Term registrations', 'route' => 'term-registrations.index', 'icon' => 'list-checks', 'badge' => 'registrations', 'permissions' => ['academics.registrations.approve'], 'keywords' => 'approve registration electives'],
            ['label' => 'Student corrections', 'route' => 'student-change-requests.index', 'icon' => 'file-pen', 'badge' => 'student-corrections', 'permissions' => ['students.changes.approve'], 'keywords' => 'profile changes'],
            ['label' => 'Complaints', 'route' => 'complaints.index', 'icon' => 'message-square-warning', 'badge' => 'complaints', 'permissions' => ['feedback.complaints.handle', 'feedback.complaints.restricted'], 'keywords' => 'grievance redressal'],
        ],
    ],

    [
        'label' => 'Students',
        'items' => [
            ['label' => 'Students', 'route' => 'students.index', 'icon' => 'graduation-cap', 'permissions' => ['students.records.view'], 'keywords' => 'usn register roll section'],
            ['label' => 'Mentoring & at-risk', 'route' => 'mentoring.allocation', 'icon' => 'handshake', 'badge' => 'students-at-risk', 'permissions' => ['mentoring.allocate', 'mentoring.reports.view'], 'hidden_for' => ['institution_admin'], 'keywords' => 'allocate mentors at risk'],
            ['label' => 'Attendance shortage', 'route' => 'attendance-shortage.index', 'icon' => 'triangle-alert', 'permissions' => ['attendance.reports.view'], 'keywords' => 'condonation percentage'],
        ],
    ],

    [
        'label' => 'Admissions',
        'items' => [
            ['label' => 'Applications', 'route' => 'applications.index', 'icon' => 'inbox', 'badge' => 'applications', 'permissions' => ['admissions.applications.view'], 'keywords' => 'admissions desk verification ocr'],
            ['label' => 'Admission cycles', 'route' => 'admission-cycles.index', 'icon' => 'calendar-range', 'permissions' => ['admissions.cycles.manage'], 'keywords' => 'seats quota intake'],
        ],
    ],

    [
        'label' => 'Examinations',
        'items' => [
            ['label' => 'Exam cycles', 'route' => 'exam-cycles.index', 'icon' => 'file-check', 'permissions' => ['exams.cycles.manage', 'exams.reports.view', 'exams.evaluation.enter', 'exams.results.process', 'exams.results.verify', 'exams.results.publish'], 'keywords' => 'exam timetable eligibility marks results'],
            ['label' => 'Question papers', 'route' => 'question-papers.index', 'icon' => 'file-lock', 'badge' => 'papers-to-review', 'permissions' => ['qbank.papers.set', 'qbank.papers.review', 'qbank.papers.seal', 'qbank.papers.release', 'qbank.logs.view', 'qbank.papers.view'], 'keywords' => 'blueprint generate seal release print'],
            ['label' => 'Revaluation', 'route' => 'revaluations.index', 'icon' => 'refresh-cw', 'permissions' => ['exams.revaluation.manage'], 'keywords' => 'revaluation exam marks'],
        ],
    ],

    [
        'label' => 'Finance',
        'items' => [
            ['label' => 'Collect fees', 'route' => 'fees.collect', 'icon' => 'wallet', 'permissions' => ['finance.payments.collect'], 'keywords' => 'fees payment receipt counter'],
            ['label' => 'Concessions', 'route' => 'fees.concessions', 'icon' => 'badge-percent', 'permissions' => ['finance.concessions.approve', 'finance.demands.manage'], 'keywords' => 'scholarship discount'],
            ['label' => 'Fee reports', 'route' => 'fees.reports', 'icon' => 'chart-column', 'permissions' => ['finance.reports.view'], 'keywords' => 'dues defaulters collections'],
        ],
    ],

    [
        'label' => 'HR & payroll',
        'items' => [
            ['label' => 'Staff', 'route' => 'staff.index', 'icon' => 'briefcase', 'permissions' => ['hr.employees.view'], 'keywords' => 'employees faculty'],
            ['label' => 'Payroll', 'route' => 'payroll-runs.index', 'icon' => 'banknote', 'permissions' => ['payroll.reports.view'], 'keywords' => 'salary monthly run payslips'],
            ['label' => 'Salaries', 'route' => 'payroll.salaries', 'icon' => 'hand-coins', 'permissions' => ['payroll.reports.view'], 'keywords' => 'pay components basic hra pf'],
        ],
    ],

    [
        'label' => 'Campus',
        'items' => [
            ['label' => 'Library desk', 'route' => 'library.desk', 'icon' => 'book-up', 'permissions' => ['library.circulation.manage', 'library.reports.view'], 'keywords' => 'issue return overdue fines circulation'],
            ['label' => 'Room bookings', 'route' => 'room-bookings.index', 'icon' => 'calendar-range', 'permissions' => ['assets.rooms.book', 'assets.reports.view'], 'keywords' => 'lab book seminar hall'],
            ['label' => 'Assets', 'route' => 'assets.index', 'icon' => 'package', 'permissions' => ['assets.reports.view'], 'keywords' => 'equipment inventory warranty maintenance'],
        ],
    ],

    [
        'label' => 'Insights',
        'items' => [
            ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'file-chart-column', 'permissions' => ['finance.reports.view', 'exams.reports.view', 'admissions.applications.view', 'hr.employees.view', 'leave.reports.view', 'library.reports.view', 'feedback.complaints.handle'], 'keywords' => 'report export csv'],
            ['label' => 'Feedback surveys', 'route' => 'surveys.index', 'icon' => 'clipboard-list', 'permissions' => ['feedback.surveys.manage', 'feedback.results.view'], 'keywords' => 'survey results'],
            ['label' => 'Feedback mood', 'route' => 'feedback.mood', 'icon' => 'smile', 'permissions' => ['feedback.results.view'], 'keywords' => 'ai sentiment nlp mood topics comments kannada'],
            ['label' => 'Timetable views', 'route' => 'timetable-view.index', 'icon' => 'calendar-days', 'permissions' => ['timetable.view'], 'keywords' => 'teacher room timetable'],
        ],
    ],

    // ----- setup (collapsed until opened) ----------------------------------

    [
        'label' => 'Academic setup',
        'collapsed' => true,
        'items' => [
            ['label' => 'Timetables', 'route' => 'timetables.index', 'icon' => 'table', 'permissions' => ['timetable.manage', 'timetable.publish'], 'keywords' => 'schedule periods generate substitute'],
            ['label' => 'Courses', 'route' => 'courses.index', 'icon' => 'library', 'permissions' => ['academics.courses.manage', 'academics.offerings.manage'], 'keywords' => 'subjects syllabus textbooks'],
            ['label' => 'Syllabus', 'route' => 'syllabus.index', 'icon' => 'file-text', 'permissions' => ['academics.catalogue.view'], 'keywords' => 'syllabus pdf upload modules co po'],
            ['label' => 'Curricula', 'route' => 'curricula.index', 'icon' => 'scroll-text', 'permissions' => ['academics.curriculum.manage', 'academics.curriculum.approve'], 'keywords' => 'scheme regulation'],
            ['label' => 'Course offerings', 'route' => 'course-offerings.index', 'icon' => 'clipboard-list', 'permissions' => ['academics.offerings.manage', 'academics.allocations.manage'], 'keywords' => 'allocation faculty workload'],
            ['label' => 'Faculty allocation', 'route' => 'faculty-allocation.index', 'icon' => 'user-plus', 'permissions' => ['academics.allocations.manage'], 'keywords' => 'allocate teacher faculty subject section lab batch'],
            ['label' => 'Sections & lab batches', 'route' => 'section-plan.index', 'icon' => 'split', 'permissions' => ['academics.allocations.manage'], 'keywords' => 'section strength lab batch students split'],
            ['label' => 'Periods', 'route' => 'periods.index', 'icon' => 'clock', 'permissions' => ['timetable.manage'], 'keywords' => 'slot template bell'],
            ['label' => 'Academic years', 'route' => 'academic-years.index', 'icon' => 'calendar-check', 'permissions' => ['institution.calendar.manage'], 'keywords' => 'terms semesters'],
            ['label' => 'Departments', 'route' => 'departments.index', 'icon' => 'building-2', 'permissions' => ['institution.departments.manage']],
            ['label' => 'Programmes', 'route' => 'programmes.index', 'icon' => 'graduation-cap', 'permissions' => ['institution.programmes.manage']],
            ['label' => 'Batches & sections', 'route' => 'batches.index', 'icon' => 'layers', 'permissions' => ['institution.batches.manage']],
            ['label' => 'Rooms', 'route' => 'rooms.index', 'icon' => 'door-open', 'permissions' => ['institution.rooms.manage'], 'keywords' => 'labs halls'],
        ],
    ],

    [
        'label' => 'Office setup',
        'collapsed' => true,
        'items' => [
            ['label' => 'Fee setup', 'route' => 'fees.setup', 'icon' => 'settings-2', 'permissions' => ['finance.structures.manage'], 'keywords' => 'fee heads structures'],
            ['label' => 'Leave setup', 'route' => 'leave.setup', 'icon' => 'calendar-cog', 'permissions' => ['leave.manage'], 'keywords' => 'leave types allot balances'],
            ['label' => 'Designations', 'route' => 'designations.index', 'icon' => 'award', 'permissions' => ['hr.designations.manage']],
            ['label' => 'Imports', 'route' => 'imports.index', 'icon' => 'file-up', 'permissions' => ['identity.users.import', 'hr.employees.import', 'students.records.import', 'library.catalogue.manage'], 'keywords' => 'csv excel bulk upload'],
        ],
    ],

    [
        'label' => 'Administration',
        'collapsed' => true,
        'items' => [
            ['label' => 'Users', 'route' => 'users.index', 'icon' => 'users', 'permissions' => ['identity.users.view'], 'keywords' => 'accounts'],
            ['label' => 'Roles & permissions', 'route' => 'roles.index', 'icon' => 'shield', 'permissions' => ['identity.roles.view']],
            ['label' => 'Institution profile', 'route' => 'institution.edit', 'icon' => 'school', 'permissions' => ['institution.profile.manage']],
            ['label' => 'Settings', 'route' => 'settings.index', 'icon' => 'settings', 'permissions' => ['admin.settings.view']],
            ['label' => 'Notification templates', 'route' => 'templates.index', 'icon' => 'mail', 'permissions' => ['communication.templates.manage']],
            ['label' => 'Knowledge base', 'route' => 'knowledge.index', 'icon' => 'book-open', 'permissions' => ['ai.knowledge.manage'], 'keywords' => 'ai documents policies regulations circulars chatbot'],
            ['label' => 'AI usage & models', 'route' => 'ai.usage', 'icon' => 'sparkles', 'permissions' => ['ai.usage.view'], 'keywords' => 'ai groq gemini tokens models'],
            ['label' => 'Audit log', 'route' => 'audit.index', 'icon' => 'scroll-text', 'permissions' => ['admin.audit.view', 'identity.security_events.view']],
            ['label' => 'System health', 'route' => 'health.index', 'icon' => 'activity', 'permissions' => ['admin.monitoring.view']],
        ],
    ],

    [
        'label' => 'Platform',
        'platform' => true,
        'items' => [
            ['label' => 'Institutions', 'route' => 'platform.institutions.index', 'icon' => 'building', 'platform' => true],
            ['label' => 'Modules', 'route' => 'platform.access.modules', 'icon' => 'blocks', 'platform' => true, 'keywords' => 'enable disable features'],
            ['label' => 'Roles & permissions', 'route' => 'platform.access.roles', 'icon' => 'shield-check', 'platform' => true, 'keywords' => 'rbac access matrix'],
            ['label' => 'Permissions', 'route' => 'platform.access.permissions', 'icon' => 'key-round', 'platform' => true, 'keywords' => 'permission catalogue'],
            ['label' => 'Platform settings', 'route' => 'platform.settings.index', 'icon' => 'settings-2', 'platform' => true],
            ['label' => 'Monitoring', 'route' => 'platform.monitoring.index', 'icon' => 'gauge', 'platform' => true, 'keywords' => 'queues failed jobs'],
        ],
    ],

];
