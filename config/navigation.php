<?php

/*
| Sidebar and command palette. Each item:
|   label, route (named route), icon (any Lucide name), and optional:
|   permissions (any of), platform (platform admins only), roles (any of), keywords (palette search),
|   hidden_for (roles that never see the item, even when their permissions would allow it).
| Items whose route does not exist yet are hidden automatically, so future screens
| can be listed here before they are built.
*/

return [

    [
        'label' => 'Overview',
        'items' => [
            ['label' => 'Home', 'route' => 'home', 'icon' => 'house'],
            ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell'],
            ['label' => 'Ask CampusOS', 'route' => 'assistant', 'icon' => 'sparkles', 'permissions' => ['ai.assistant.use'], 'keywords' => 'ai chat assistant bot help'],
            ['label' => 'Calendar', 'route' => 'calendar.index', 'icon' => 'calendar-days', 'keywords' => 'holidays events'],
            ['label' => 'Announcements', 'route' => 'announcements.index', 'icon' => 'megaphone', 'keywords' => 'circular notice'],
            ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'file-chart-column', 'permissions' => ['finance.reports.view', 'exams.reports.view', 'admissions.applications.view', 'hr.employees.view', 'leave.reports.view', 'library.reports.view', 'feedback.complaints.handle'], 'keywords' => 'report export csv'],
        ],
    ],

    [
        'label' => 'Academics',
        'items' => [
            ['label' => 'Departments', 'route' => 'departments.index', 'icon' => 'building-2', 'roles' => ['institution_admin', 'institution_head', 'hod', 'faculty', 'admin_staff', 'hr_officer', 'examiner'], 'permissions' => ['institution.departments.manage']],
            ['label' => 'Programmes', 'route' => 'programmes.index', 'icon' => 'graduation-cap', 'roles' => ['institution_admin', 'institution_head', 'hod', 'faculty', 'admin_staff', 'examiner'], 'permissions' => ['institution.programmes.manage']],
            ['label' => 'Batches & sections', 'route' => 'batches.index', 'icon' => 'layers', 'roles' => ['institution_admin', 'institution_head', 'hod', 'faculty', 'admin_staff'], 'permissions' => ['institution.batches.manage']],
            ['label' => 'My classes', 'route' => 'my-classes.index', 'icon' => 'book-open', 'roles' => ['faculty', 'hod', 'student'], 'keywords' => 'teaching courses syllabus materials'],
            ['label' => 'My timetable', 'route' => 'my-timetable.show', 'icon' => 'calendar-clock', 'roles' => ['faculty', 'hod', 'student'], 'keywords' => 'schedule today classes'],
            ['label' => 'Take attendance', 'route' => 'attendance.take', 'icon' => 'user-check', 'permissions' => ['attendance.records.mark', 'attendance.records.edit'], 'keywords' => 'mark present absent'],
            ['label' => 'My attendance', 'route' => 'my-attendance.show', 'icon' => 'user-check', 'roles' => ['student'], 'keywords' => 'percentage shortage'],
            ['label' => 'My marks', 'route' => 'my-marks.show', 'icon' => 'clipboard-list', 'roles' => ['student'], 'keywords' => 'internal marks tests'],
            ['label' => 'My assignments', 'route' => 'my-assignments.index', 'icon' => 'file-text', 'roles' => ['student'], 'keywords' => 'homework submit'],
            ['label' => 'Internal marks approval', 'route' => 'assessment.approvals', 'icon' => 'clipboard-check', 'permissions' => ['assessment.marks.verify', 'assessment.marks.lock', 'assessment.corrections.approve'], 'keywords' => 'verify lock marks corrections'],
            ['label' => 'My exams', 'route' => 'my-exams.index', 'icon' => 'file-check', 'roles' => ['student'], 'keywords' => 'hall ticket backlog supplementary'],
            ['label' => 'My learning', 'route' => 'learning.mine', 'icon' => 'graduation-cap', 'roles' => ['student'], 'permissions' => ['learning.pathway.use'], 'keywords' => 'learning pathway study plan quiz career outcomes co'],
            ['label' => 'My results', 'route' => 'my-results.show', 'icon' => 'award', 'roles' => ['student'], 'keywords' => 'grades sgpa cgpa revaluation'],
            ['label' => 'Examinations', 'route' => 'exam-cycles.index', 'icon' => 'file-check', 'permissions' => ['exams.cycles.manage', 'exams.reports.view', 'exams.evaluation.enter', 'exams.results.process', 'exams.results.verify', 'exams.results.publish'], 'keywords' => 'exam timetable eligibility marks results'],
            ['label' => 'Question bank', 'route' => 'question-bank.index', 'icon' => 'file-question', 'permissions' => ['qbank.questions.contribute', 'qbank.questions.manage', 'qbank.papers.set', 'qbank.papers.review'], 'keywords' => 'questions bloom difficulty'],
            ['label' => 'Paper setting', 'route' => 'paper-setting.index', 'icon' => 'pen-line', 'roles' => ['faculty', 'hod', 'examiner', 'institution_admin', 'institution_head'], 'keywords' => 'paper setter examination council questions confidential'],
            ['label' => 'Question papers', 'route' => 'question-papers.index', 'icon' => 'file-lock', 'permissions' => ['qbank.papers.set', 'qbank.papers.review', 'qbank.papers.seal', 'qbank.papers.release', 'qbank.logs.view', 'qbank.papers.view'], 'keywords' => 'blueprint generate seal release'],
            ['label' => 'My fees', 'route' => 'my-fees.show', 'icon' => 'wallet', 'roles' => ['student'], 'keywords' => 'fees receipts dues payment'],
            ['label' => 'Collect fees', 'route' => 'fees.collect', 'icon' => 'wallet', 'permissions' => ['finance.payments.collect', 'finance.reports.view'], 'keywords' => 'fees payment receipt counter'],
            ['label' => 'Fee reports', 'route' => 'fees.reports', 'icon' => 'chart-column', 'permissions' => ['finance.reports.view'], 'keywords' => 'dues defaulters collections'],
            ['label' => 'Fee concessions', 'route' => 'fees.concessions', 'icon' => 'badge-percent', 'permissions' => ['finance.concessions.approve', 'finance.demands.manage'], 'keywords' => 'scholarship discount'],
            ['label' => 'Fee setup', 'route' => 'fees.setup', 'icon' => 'settings-2', 'permissions' => ['finance.structures.manage'], 'keywords' => 'fee heads structures'],
            ['label' => 'My payslips', 'route' => 'my-payslips.index', 'icon' => 'banknote', 'roles' => ['faculty', 'staff'], 'keywords' => 'salary pay'],
            ['label' => 'Payroll', 'route' => 'payroll-runs.index', 'icon' => 'banknote', 'permissions' => ['payroll.reports.view'], 'keywords' => 'salary monthly run payslips'],
            ['label' => 'Salaries', 'route' => 'payroll.salaries', 'icon' => 'hand-coins', 'permissions' => ['payroll.reports.view'], 'keywords' => 'pay components basic hra pf'],
            ['label' => 'My leave', 'route' => 'my-leave.show', 'icon' => 'calendar-x', 'roles' => ['faculty', 'staff'], 'keywords' => 'apply leave balance'],
            ['label' => 'Staff leave', 'route' => 'leave.approvals', 'icon' => 'calendar-check-2', 'permissions' => ['leave.approve', 'leave.reports.view'], 'keywords' => 'approve leave who is away'],
            ['label' => 'Leave setup', 'route' => 'leave.setup', 'icon' => 'settings-2', 'permissions' => ['leave.manage'], 'keywords' => 'leave types allot balances'],
            ['label' => 'Give feedback', 'route' => 'my-surveys.index', 'icon' => 'message-square-heart', 'roles' => ['student', 'faculty', 'staff'], 'keywords' => 'survey course feedback'],
            ['label' => 'My feedback', 'route' => 'teaching-feedback.show', 'icon' => 'star', 'roles' => ['faculty'], 'keywords' => 'student feedback ratings'],
            ['label' => 'Feedback surveys', 'route' => 'surveys.index', 'icon' => 'clipboard-list', 'permissions' => ['feedback.surveys.manage', 'feedback.results.view'], 'keywords' => 'survey results'],
            ['label' => 'Feedback mood', 'route' => 'feedback.mood', 'icon' => 'smile', 'permissions' => ['feedback.results.view'], 'keywords' => 'ai sentiment nlp mood topics comments kannada'],
            ['label' => 'My complaints', 'route' => 'my-complaints.index', 'icon' => 'megaphone', 'roles' => ['student', 'faculty', 'staff'], 'keywords' => 'grievance complaint'],
            ['label' => 'Complaints', 'route' => 'complaints.index', 'icon' => 'megaphone', 'permissions' => ['feedback.complaints.handle', 'feedback.complaints.restricted'], 'keywords' => 'grievance redressal'],
            ['label' => 'My mentees', 'route' => 'my-mentees.index', 'icon' => 'heart-handshake', 'permissions' => ['mentoring.mentor'], 'hidden_for' => ['institution_admin'], 'keywords' => 'mentor counselling at risk'],
            ['label' => 'My mentor', 'route' => 'my-mentor.show', 'icon' => 'user-check', 'roles' => ['student'], 'keywords' => 'mentor counsellor meeting'],
            ['label' => 'Mentoring', 'route' => 'mentoring.allocation', 'icon' => 'handshake', 'permissions' => ['mentoring.allocate', 'mentoring.reports.view'], 'hidden_for' => ['institution_admin'], 'keywords' => 'allocate mentors at risk'],
            ['label' => 'Maintenance', 'route' => 'maintenance.index', 'icon' => 'wrench', 'roles' => ['faculty', 'staff'], 'keywords' => 'fault repair'],
            ['label' => 'Assets', 'route' => 'assets.index', 'icon' => 'package', 'permissions' => ['assets.reports.view'], 'keywords' => 'equipment inventory warranty'],
            ['label' => 'Room bookings', 'route' => 'room-bookings.index', 'icon' => 'calendar-range', 'permissions' => ['assets.rooms.book', 'assets.reports.view'], 'keywords' => 'lab book seminar hall'],
            ['label' => 'Library', 'route' => 'library.catalogue', 'icon' => 'library-big', 'keywords' => 'books catalogue search'],
            ['label' => 'My library', 'route' => 'my-library.show', 'icon' => 'book-open', 'roles' => ['student', 'faculty', 'staff'], 'keywords' => 'loans renew fines'],
            ['label' => 'Circulation', 'route' => 'library.desk', 'icon' => 'book-up', 'permissions' => ['library.circulation.manage', 'library.reports.view'], 'keywords' => 'issue return overdue fines'],
            ['label' => 'Revaluation', 'route' => 'revaluations.index', 'icon' => 'refresh-cw', 'permissions' => ['exams.revaluation.manage'], 'keywords' => 'revaluation exam marks'],
            ['label' => 'Attendance shortage', 'route' => 'attendance-shortage.index', 'icon' => 'triangle-alert', 'permissions' => ['attendance.reports.view'], 'keywords' => 'condonation percentage'],
            ['label' => 'Timetables', 'route' => 'timetables.index', 'icon' => 'table', 'permissions' => ['timetable.view'], 'keywords' => 'schedule periods substitute'],
            ['label' => 'Term registration', 'route' => 'my-registration.show', 'icon' => 'clipboard-check', 'roles' => ['student'], 'keywords' => 'register electives semester'],
            ['label' => 'Term registrations', 'route' => 'term-registrations.index', 'icon' => 'clipboard-check', 'permissions' => ['academics.registrations.approve'], 'keywords' => 'approve registration electives'],
            ['label' => 'Courses', 'route' => 'courses.index', 'icon' => 'library', 'permissions' => ['academics.catalogue.view'], 'keywords' => 'subjects syllabus'],
            ['label' => 'Curricula', 'route' => 'curricula.index', 'icon' => 'scroll-text', 'permissions' => ['academics.catalogue.view'], 'keywords' => 'scheme regulation'],
            ['label' => 'Course offerings', 'route' => 'course-offerings.index', 'icon' => 'clipboard-list', 'permissions' => ['academics.catalogue.view'], 'keywords' => 'allocation faculty workload'],
            ['label' => 'Academic years', 'route' => 'academic-years.index', 'icon' => 'calendar-check', 'permissions' => ['institution.calendar.manage'], 'keywords' => 'terms semesters'],
        ],
    ],

    [
        'label' => 'Admissions',
        'items' => [
            ['label' => 'My applications', 'route' => 'my-applications.index', 'icon' => 'file-pen', 'roles' => ['applicant'], 'keywords' => 'apply admission'],
            ['label' => 'Applications', 'route' => 'applications.index', 'icon' => 'inbox', 'permissions' => ['admissions.applications.view'], 'keywords' => 'admissions desk verification'],
            ['label' => 'Admission cycles', 'route' => 'admission-cycles.index', 'icon' => 'calendar-range', 'permissions' => ['admissions.cycles.manage'], 'keywords' => 'seats quota intake'],
        ],
    ],

    [
        'label' => 'Students',
        'items' => [
            ['label' => 'My student record', 'route' => 'my-record.show', 'icon' => 'id-card', 'roles' => ['student'], 'keywords' => 'profile register number documents'],
            ['label' => 'Students', 'route' => 'students.index', 'icon' => 'graduation-cap', 'permissions' => ['students.records.view'], 'keywords' => 'usn register roll section'],
            ['label' => 'Correction requests', 'route' => 'student-change-requests.index', 'icon' => 'file-pen', 'permissions' => ['students.changes.approve'], 'keywords' => 'profile changes'],
        ],
    ],

    [
        'label' => 'People',
        'items' => [
            ['label' => 'Staff', 'route' => 'staff.index', 'icon' => 'briefcase', 'permissions' => ['hr.employees.view'], 'keywords' => 'employees faculty'],
            ['label' => 'Designations', 'route' => 'designations.index', 'icon' => 'award', 'permissions' => ['hr.designations.manage']],
            ['label' => 'Users', 'route' => 'users.index', 'icon' => 'users', 'permissions' => ['identity.users.view'], 'keywords' => 'accounts'],
            ['label' => 'Roles & permissions', 'route' => 'roles.index', 'icon' => 'shield', 'permissions' => ['identity.roles.view']],
        ],
    ],

    [
        'label' => 'Campus',
        'items' => [
            ['label' => 'Rooms', 'route' => 'rooms.index', 'icon' => 'door-open', 'roles' => ['institution_admin', 'institution_head', 'hod', 'admin_staff'], 'permissions' => ['institution.rooms.manage'], 'keywords' => 'labs halls'],
        ],
    ],

    [
        'label' => 'Administration',
        'items' => [
            ['label' => 'Institution profile', 'route' => 'institution.edit', 'icon' => 'school', 'permissions' => ['institution.profile.manage']],
            ['label' => 'Settings', 'route' => 'settings.index', 'icon' => 'settings', 'permissions' => ['admin.settings.view']],
            ['label' => 'Notification templates', 'route' => 'templates.index', 'icon' => 'mail', 'permissions' => ['communication.templates.manage']],
            ['label' => 'Audit log', 'route' => 'audit.index', 'icon' => 'scroll-text', 'permissions' => ['admin.audit.view', 'identity.security_events.view']],
            ['label' => 'AI usage', 'route' => 'ai.usage', 'icon' => 'sparkles', 'permissions' => ['ai.usage.view'], 'keywords' => 'ai groq gemini tokens'],
            ['label' => 'Imports', 'route' => 'imports.index', 'icon' => 'file-up', 'permissions' => ['identity.users.import', 'hr.employees.import', 'students.records.import', 'library.catalogue.manage']],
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
