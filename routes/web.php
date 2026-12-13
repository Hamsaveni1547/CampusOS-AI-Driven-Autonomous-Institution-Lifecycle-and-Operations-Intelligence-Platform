<?php

use App\Http\Controllers\AuditExportController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\VerifyDocumentController;
use App\Livewire\Academic;
use App\Livewire\Academics;
use App\Livewire\Account\NotificationPreferences;
use App\Livewire\Account\Profile;
use App\Livewire\Account\Security;
use App\Livewire\Account\StaffProfile;
use App\Livewire\Admin;
use App\Livewire\Admissions;
use App\Livewire\Admissions\Apply;
use App\Livewire\Ai\Assistant;
use App\Livewire\Ai\Knowledge;
use App\Livewire\Ai\KnowledgeDocument;
use App\Livewire\Ai\TextInsights;
use App\Livewire\Ai\Usage;
use App\Livewire\Announcements\Compose;
use App\Livewire\Announcements\Feed;
use App\Livewire\Announcements\Manage;
use App\Livewire\Announcements\Show;
use App\Livewire\Assessment;
use App\Livewire\Assets;
use App\Livewire\Attendance;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\RequiredPasswordChange;
use App\Livewire\Auth\RequiredTwoStepSetup;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\SetupAccount;
use App\Livewire\Auth\TwoStepChallenge;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Calendar;
use App\Livewire\Exams;
use App\Livewire\Feedback;
use App\Livewire\Fees;
use App\Livewire\Home;
use App\Livewire\Hr;
use App\Livewire\Learning\ClassLearning;
use App\Livewire\Learning\MyLearning;
use App\Livewire\Learning\StudentLearning;
use App\Livewire\Leave;
use App\Livewire\Library;
use App\Livewire\Mentoring\Allocation;
use App\Livewire\Mentoring\MenteeShow;
use App\Livewire\Mentoring\MyMentees;
use App\Livewire\Mentoring\MyMentor;
use App\Livewire\Notifications;
use App\Livewire\PaperSetting;
use App\Livewire\Payroll;
use App\Livewire\Platform;
use App\Livewire\QuestionBank;
use App\Livewire\Reports\Index;
use App\Livewire\Students;
use App\Livewire\Timetable;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CampusOS web routes
|--------------------------------------------------------------------------
| Guests: sign-in and recovery. Signed in: required account steps, then
| everything else behind campus.ready (no pending requirement).
*/

// Public: check a printed document by its verification code (works signed in or not).
Route::get('verify/{code}', VerifyDocumentController::class)->where('code', '[A-Za-z0-9-]{4,16}')->middleware('throttle:30,1')->name('documents.verify');

// Public: a college's open programmes and how to apply.
Route::livewire('apply/{institution?}', Apply::class)->where('institution', '[A-Za-z0-9_-]{2,32}')->name('apply');

Route::middleware('campus.guest')->group(function (): void {
    Route::livewire('login', Login::class)->name('login');
    Route::livewire('login/verify', TwoStepChallenge::class)->name('login.verify');
    Route::livewire('forgot-password', ForgotPassword::class)->name('password.forgot');
    Route::livewire('reset-password', ResetPassword::class)->name('password.reset');
    Route::livewire('setup-account', SetupAccount::class)->name('account.setup');
    Route::livewire('register/{institution}', Register::class)->where('institution', '[A-Za-z0-9_-]{2,32}')->name('register');
});

Route::middleware(['campus.auth'])->group(function (): void {
    Route::post('logout', [SessionController::class, 'logout'])->name('logout');
    Route::post('institution/switch', [SessionController::class, 'switchInstitution'])->name('institution.switch');

    // Steps that must be completed before using the app (see EnsureAccountReady).
    Route::livewire('required/email', VerifyEmail::class)->name('required.email');
    Route::livewire('required/password', RequiredPasswordChange::class)->name('required.password');
    Route::livewire('required/two-step', RequiredTwoStepSetup::class)->name('required.two-step');

    Route::middleware('campus.ready')->group(function (): void {
        Route::livewire('/', Home::class)->name('home');
        Route::livewire('notifications', Notifications::class)->name('notifications.index');
        Route::livewire('assistant', Assistant::class)->middleware('permission:ai.assistant.use')->name('assistant');
        Route::livewire('knowledge/{document}', KnowledgeDocument::class)->middleware('permission:ai.assistant.use')->name('knowledge.show');
        Route::livewire('calendar', Calendar::class)->name('calendar.index');
        Route::livewire('announcements', Feed::class)->name('announcements.index');
        Route::livewire('announcements/manage', Manage::class)->middleware('permission:communication.announcements.publish,communication.announcements.publish_all')->name('announcements.manage');
        Route::livewire('announcements/new', Compose::class)->middleware('permission:communication.announcements.publish,communication.announcements.publish_all')->name('announcements.create');
        Route::livewire('announcements/{announcement}/edit', Compose::class)->middleware('permission:communication.announcements.publish,communication.announcements.publish_all')->name('announcements.edit');
        Route::livewire('announcements/{announcement}', Show::class)->name('announcements.show');
        Route::livewire('reports', Index::class)->name('reports.index');
        Route::livewire('reports/{key}', App\Livewire\Reports\Show::class)->name('reports.show');

        Route::prefix('account')->name('account.')->group(function (): void {
            Route::livewire('/', Profile::class)->name('profile');
            Route::livewire('security', Security::class)->name('security');
            Route::livewire('notifications', NotificationPreferences::class)->name('notifications');
            Route::livewire('staff-record', StaffProfile::class)->name('staff-profile');
        });

        Route::get('files/{file}/download', FileDownloadController::class)->where('file', '[0-9A-Za-z]{26}')->name('files.download');
        Route::get('documents/{type}/{id}.pdf', DocumentDownloadController::class)->where(['type' => 'receipt|payslip|hall-ticket|grade-card|offer-letter|question-paper|answer-key|exam-timetable', 'id' => '[0-9A-Za-z]{26}'])->name('documents.pdf');
        Route::get('documents/{type}.pdf', DocumentDownloadController::class)->where('type', 'student-list|timetable')->name('documents.list-pdf');

        // Academic structure: lists are open to members; changes need the manage permission.
        Route::livewire('departments', Academic\Departments\Index::class)->name('departments.index');
        Route::livewire('programmes', Academic\Programmes\Index::class)->name('programmes.index');
        Route::livewire('batches', Academic\Batches\Index::class)->name('batches.index');
        Route::livewire('rooms', Academic\Rooms\Index::class)->name('rooms.index');
        Route::livewire('academic-years', Academic\AcademicYears\Index::class)->middleware('permission:institution.calendar.manage')->name('academic-years.index');

        // Staff
        Route::middleware('permission:hr.employees.view')->group(function (): void {
            Route::livewire('staff', Hr\Staff\Index::class)->name('staff.index');
            Route::livewire('staff/{employee}', Hr\Staff\Show::class)->name('staff.show');
        });
        Route::livewire('designations', Hr\Designations\Index::class)->middleware('permission:hr.designations.manage')->name('designations.index');

        // Admissions: applicants see only their own applications (checked by the API).
        Route::livewire('my-applications', Admissions\MyApplications\Index::class)->name('my-applications.index');
        Route::livewire('my-applications/{application}', Admissions\MyApplications\Show::class)->name('my-applications.show');
        Route::middleware('permission:admissions.applications.view')->group(function (): void {
            Route::livewire('applications', Admissions\Applications\Index::class)->name('applications.index');
            Route::livewire('applications/{application}', Admissions\Applications\Show::class)->name('applications.show');
        });
        Route::middleware('permission:admissions.cycles.manage')->group(function (): void {
            Route::livewire('admission-cycles', Admissions\Cycles\Index::class)->name('admission-cycles.index');
            Route::livewire('admission-cycles/{cycle}', Admissions\Cycles\Show::class)->name('admission-cycles.show');
        });

        // Curriculum and teaching (class pages check access in the API)
        Route::livewire('my-classes', Academics\MyClasses::class)->name('my-classes.index');
        Route::livewire('classes/{class}', Academics\ClassShow::class)->name('classes.show');
        Route::livewire('my-registration', Academics\MyRegistration::class)->name('my-registration.show');
        Route::livewire('term-registrations', Academics\Registrations::class)->middleware('permission:academics.registrations.approve')->name('term-registrations.index');
        Route::middleware('permission:academics.catalogue.view')->group(function (): void {
            Route::livewire('courses', Academics\Courses\Index::class)->name('courses.index');
            Route::livewire('courses/{course}/co-po', Academics\Courses\CoPoMatrix::class)->name('courses.co-po');
            Route::livewire('courses/{course}', Academics\Courses\Show::class)->name('courses.show');
            Route::livewire('curricula', Academics\Curricula\Index::class)->name('curricula.index');
            Route::livewire('curricula/{curriculum}', Academics\Curricula\Show::class)->name('curricula.show');
            Route::livewire('course-offerings', Academics\Offerings\Index::class)->name('course-offerings.index');
            Route::livewire('faculty-workload', Academics\Workload::class)->name('faculty-workload.index');
            Route::livewire('faculty-allocation', Academics\FacultyAllocation::class)->middleware('permission:academics.allocations.manage')->name('faculty-allocation.index');
            Route::livewire('section-plan', Academics\SectionPlan::class)->middleware('permission:academics.allocations.manage')->name('section-plan.index');
            Route::livewire('syllabus', Academics\Syllabus\Index::class)->name('syllabus.index');
            Route::livewire('syllabus/upload', Academics\Syllabus\Upload::class)->middleware('permission:academics.courses.manage')->name('syllabus.upload');
            Route::livewire('syllabus/{document}', Academics\Syllabus\Show::class)->name('syllabus.show');
        });
        Route::livewire('my-syllabus', Academics\MySyllabus::class)->name('my-syllabus.show');

        // Attendance (class pages check access in the API)
        Route::livewire('attendance', Attendance\Take::class)->middleware('permission:attendance.records.mark,attendance.records.edit')->name('attendance.take');
        Route::livewire('attendance/classes/{class}', Attendance\ClassAttendance::class)->name('attendance.class');
        Route::livewire('my-attendance', Attendance\MyAttendance::class)->name('my-attendance.show');
        Route::livewire('attendance-shortage', Attendance\Shortage::class)->middleware('permission:attendance.reports.view')->name('attendance-shortage.index');
        Route::livewire('attendance-corrections', Attendance\Corrections::class)->middleware('permission:attendance.corrections.approve')->name('attendance-corrections.index');

        // Assessment (class pages check access in the API)
        Route::livewire('marks/classes/{class}', Assessment\ClassMarks::class)->name('assessment.class');
        Route::livewire('marks/classes/{class}/assignments', Assessment\ClassAssignments::class)->name('assessment.assignments');
        Route::livewire('internal-marks-approval', Assessment\Approvals::class)->middleware('permission:assessment.marks.verify,assessment.marks.lock,assessment.corrections.approve')->name('assessment.approvals');
        Route::livewire('my-marks', Assessment\MyMarks::class)->name('my-marks.show');
        Route::livewire('my-assignments', Assessment\MyAssignments::class)->name('my-assignments.index');

        // Examinations (cycle pages check access in the API)
        Route::livewire('exam-cycles', Exams\Cycles::class)->middleware('permission:exams.cycles.manage,exams.reports.view,exams.evaluation.enter,exams.results.process,exams.results.verify,exams.results.publish')->name('exam-cycles.index');
        Route::livewire('exam-cycles/{cycle}/timetable', Exams\TimetableGenerator::class)->middleware('permission:exams.cycles.manage')->name('exam-cycles.timetable');
        Route::livewire('exam-cycles/{cycle}', Exams\CycleShow::class)->name('exam-cycles.show');
        Route::livewire('exam-marks/{schedule}', Exams\MarksEntry::class)->middleware('permission:exams.evaluation.enter')->name('exam-marks.edit');
        Route::livewire('revaluation', Exams\Revaluations::class)->middleware('permission:exams.revaluation.manage')->name('revaluations.index');
        Route::livewire('my-exams', Exams\MyExams::class)->name('my-exams.index');
        Route::livewire('my-exams/{cycle}/hall-ticket', Exams\HallTicket::class)->name('hall-ticket.show');
        Route::livewire('my-results', Exams\MyResults::class)->name('my-results.show');

        // Question bank and papers
        Route::livewire('question-bank', QuestionBank\Questions::class)->middleware('permission:qbank.questions.contribute,qbank.questions.manage,qbank.papers.set,qbank.papers.review')->name('question-bank.index');
        Route::livewire('question-bank/{course}/questions/new', QuestionBank\QuestionEditor::class)->middleware('permission:qbank.questions.contribute,qbank.questions.manage')->name('question-bank.create');
        Route::livewire('question-bank/{course}/questions/{question}/edit', QuestionBank\QuestionEditor::class)->middleware('permission:qbank.questions.contribute,qbank.questions.manage')->name('question-bank.edit');
        Route::livewire('paper-setting', PaperSetting\Index::class)->name('paper-setting.index');
        Route::livewire('paper-setting/new', PaperSetting\NewRequest::class)->middleware('permission:qbank.requests.manage')->name('paper-setting.create');
        Route::livewire('paper-setting/{request}/compare', PaperSetting\Compare::class)->middleware('permission:qbank.requests.manage')->name('paper-setting.compare');
        Route::livewire('paper-setting/{request}/compose', PaperSetting\Composer::class)->middleware('permission:qbank.requests.manage')->name('paper-setting.compose');
        Route::livewire('paper-setting/{request}', PaperSetting\Board::class)->middleware('permission:qbank.requests.manage')->name('paper-setting.show');
        Route::livewire('paper-setting/{request}/mine', PaperSetting\Mine::class)->name('paper-setting.mine');
        Route::livewire('paper-setting/{request}/mine/questions/new', PaperSetting\SetterQuestion::class)->name('paper-setting.questions.create');
        Route::livewire('paper-setting/{request}/mine/questions/{question}/edit', PaperSetting\SetterQuestion::class)->name('paper-setting.questions.edit');
        Route::livewire('paper-patterns/new', QuestionBank\PatternBuilder::class)->middleware('permission:qbank.papers.set,qbank.requests.manage')->name('paper-patterns.create');
        Route::livewire('paper-patterns/{pattern}/edit', QuestionBank\PatternBuilder::class)->middleware('permission:qbank.papers.set,qbank.requests.manage')->name('paper-patterns.edit');
        Route::livewire('question-papers', QuestionBank\Papers::class)->middleware('permission:qbank.papers.set,qbank.papers.review,qbank.papers.seal,qbank.papers.release,qbank.logs.view,qbank.papers.view')->name('question-papers.index');
        Route::livewire('question-papers/{paper}', QuestionBank\PaperShow::class)->middleware('permission:qbank.papers.set,qbank.papers.review,qbank.papers.seal,qbank.papers.release,qbank.logs.view,qbank.papers.view')->name('question-papers.show');

        // Fees (receipts check access in the API: staff, or the student who paid)
        Route::livewire('fees/collect', Fees\Collect::class)->middleware('permission:finance.payments.collect,finance.reports.view')->name('fees.collect');
        Route::livewire('fees/reports', Fees\Reports::class)->middleware('permission:finance.reports.view')->name('fees.reports');
        Route::livewire('fees/concessions', Fees\Concessions::class)->middleware('permission:finance.concessions.approve,finance.demands.manage')->name('fees.concessions');
        Route::livewire('fees/setup', Fees\Setup::class)->middleware('permission:finance.structures.manage')->name('fees.setup');
        Route::livewire('fees/receipts/{payment}', Fees\Receipt::class)->name('fee-receipts.show');
        Route::livewire('my-fees', Fees\MyFees::class)->name('my-fees.show');
        Route::livewire('my-fees/pay/{payment}', Fees\PayOnline::class)->name('fees.pay');

        // Payroll (payslips check access in the API: payroll staff, or the employee once finalised)
        Route::livewire('payroll', Payroll\Runs::class)->middleware('permission:payroll.reports.view')->name('payroll-runs.index');
        Route::livewire('payroll/runs/{run}', Payroll\RunShow::class)->middleware('permission:payroll.reports.view')->name('payroll-runs.show');
        Route::livewire('payroll/salaries', Payroll\Salaries::class)->middleware('permission:payroll.reports.view')->name('payroll.salaries');
        Route::livewire('payslips/{payslip}', Payroll\PayslipShow::class)->name('payslips.show');
        Route::livewire('my-payslips', Payroll\MyPayslips::class)->name('my-payslips.index');

        // Leave
        Route::livewire('my-leave', Leave\MyLeave::class)->name('my-leave.show');
        Route::livewire('leave/approvals', Leave\Approvals::class)->middleware('permission:leave.approve,leave.reports.view')->name('leave.approvals');
        Route::livewire('leave/setup', Leave\Setup::class)->middleware('permission:leave.manage')->name('leave.setup');

        // Labs and assets
        Route::livewire('assets', Assets\Register::class)->middleware('permission:assets.reports.view')->name('assets.index');
        Route::livewire('maintenance', Assets\Maintenance::class)->name('maintenance.index');
        Route::livewire('room-bookings', Assets\Bookings::class)->middleware('permission:assets.rooms.book,assets.reports.view')->name('room-bookings.index');

        // Feedback and complaints (complaint pages check access in the API)
        Route::livewire('surveys', Feedback\Surveys::class)->middleware('permission:feedback.surveys.manage,feedback.results.view')->name('surveys.index');
        Route::livewire('feedback-mood', TextInsights::class)->middleware('permission:feedback.results.view')->name('feedback.mood');
        Route::livewire('surveys/{survey}/results', Feedback\SurveyResults::class)->middleware('permission:feedback.results.view')->name('surveys.results');
        Route::livewire('give-feedback', Feedback\MySurveys::class)->name('my-surveys.index');
        Route::livewire('my-feedback', Feedback\TeachingFeedback::class)->name('teaching-feedback.show');
        Route::livewire('complaints', Feedback\Complaints::class)->middleware('permission:feedback.complaints.handle,feedback.complaints.restricted')->name('complaints.index');
        Route::livewire('complaints/{complaint}', Feedback\ComplaintShow::class)->name('complaints.show');
        Route::livewire('my-complaints', Feedback\MyComplaints::class)->name('my-complaints.index');

        // Mentoring (mentee pages check access in the API)
        Route::livewire('mentoring', Allocation::class)->middleware('permission:mentoring.allocate,mentoring.reports.view')->name('mentoring.allocation');
        Route::livewire('my-mentees', MyMentees::class)->middleware('permission:mentoring.mentor')->name('my-mentees.index');
        Route::livewire('mentees/{student}', MenteeShow::class)->name('mentees.show');
        Route::livewire('my-learning', MyLearning::class)->middleware('permission:learning.pathway.use')->name('learning.mine');
        Route::livewire('learning/classes/{class}', ClassLearning::class)->middleware('permission:learning.insights.view')->name('learning.class');
        Route::livewire('learning/students/{student}', StudentLearning::class)->middleware('permission:learning.insights.view')->name('learning.student');
        Route::livewire('my-mentor', MyMentor::class)->name('my-mentor.show');

        // Library (the catalogue is open to every signed-in member)
        Route::livewire('library', Library\Catalogue::class)->name('library.catalogue');
        Route::livewire('library/desk', Library\Desk::class)->middleware('permission:library.circulation.manage,library.reports.view')->name('library.desk');
        Route::livewire('my-library', Library\MyLibrary::class)->name('my-library.show');

        // Timetable
        Route::livewire('my-timetable', Timetable\MyTimetable::class)->name('my-timetable.show');
        Route::middleware('permission:timetable.view')->group(function (): void {
            Route::livewire('timetables', Timetable\Index::class)->name('timetables.index');
            Route::livewire('timetables/{timetable}', Timetable\Builder::class)->name('timetables.show');
            Route::livewire('timetable-view', Timetable\Viewer::class)->name('timetable-view.index');
        });
        Route::livewire('periods', Timetable\Periods::class)->middleware('permission:timetable.manage')->name('periods.index');
        Route::livewire('timetables-generate', Timetable\Generate::class)->middleware('permission:timetable.manage')->name('timetables.generate');

        // Students
        Route::livewire('my-record', Students\MyRecord::class)->name('my-record.show');
        Route::middleware('permission:students.records.view')->group(function (): void {
            Route::livewire('students', Students\Index::class)->name('students.index');
            Route::livewire('students/{student}', Students\Show::class)->name('students.show');
        });
        Route::livewire('student-change-requests', Students\ChangeRequests::class)->middleware('permission:students.changes.approve')->name('student-change-requests.index');

        // Administration
        Route::prefix('admin')->group(function (): void {
            Route::middleware('permission:identity.users.view')->group(function (): void {
                Route::livewire('users', Admin\Users\Index::class)->name('users.index');
                Route::livewire('users/{user}', Admin\Users\Show::class)->name('users.show');
            });
            Route::livewire('roles', Admin\Roles\Index::class)->middleware('permission:identity.roles.view')->name('roles.index');
            Route::livewire('roles/new', Admin\Roles\Editor::class)->middleware('permission:identity.roles.manage')->name('roles.create');
            Route::livewire('roles/{role}', Admin\Roles\Editor::class)->middleware('permission:identity.roles.view')->name('roles.edit');
            Route::livewire('institution', Admin\Institution\Edit::class)->middleware('permission:institution.profile.manage')->name('institution.edit');
            Route::livewire('settings', Admin\Settings\Index::class)->middleware('permission:admin.settings.view')->name('settings.index');
            Route::livewire('templates', Admin\Templates\Index::class)->middleware('permission:communication.templates.manage,communication.deliveries.view')->name('templates.index');
            Route::livewire('audit', Admin\Audit\Index::class)->middleware('permission:admin.audit.view,identity.security_events.view')->name('audit.index');
            Route::get('audit/export', AuditExportController::class)->middleware('permission:admin.audit.export')->name('audit.export');
            Route::livewire('imports', Admin\Imports\Index::class)->middleware('permission:identity.users.import,hr.employees.import,students.records.import,library.catalogue.manage')->name('imports.index');
            Route::livewire('ai-usage', Usage::class)->middleware('permission:ai.usage.view')->name('ai.usage');
            Route::livewire('knowledge', Knowledge::class)->middleware('permission:ai.knowledge.manage')->name('knowledge.index');
            Route::livewire('health', Admin\Health\Index::class)->middleware('permission:admin.monitoring.view')->name('health.index');
        });

        // Platform administrators only
        Route::prefix('platform')->name('platform.')->middleware('permission:platform')->group(function (): void {
            Route::livewire('institutions', Platform\Institutions\Index::class)->name('institutions.index');
            Route::livewire('settings', Platform\Settings::class)->name('settings.index');
            Route::livewire('monitoring', Platform\Monitoring::class)->name('monitoring.index');
            Route::livewire('modules', Platform\Access\Modules::class)->name('access.modules');
            Route::livewire('permissions', Platform\Access\Permissions::class)->name('access.permissions');
            Route::livewire('roles', Platform\Access\Roles::class)->name('access.roles');
            Route::livewire('roles/{role}', Platform\Access\RoleShow::class)->name('access.roles.show');
        });
    });
});

// Local component catalogue (never in production).
if (config('campusos.style_guide')) {
    Route::view('_ui', 'pages.style-guide')->name('style-guide');
}
