<?php

namespace Tests\Feature\Ui;

use App\Livewire\Home;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    public function test_hod_home_shows_attention_quick_actions_and_today(): void
    {
        $this->signIn(['roles' => ['hod'], 'permissions' => ['assessment.marks.verify', 'mentoring.reports.view', 'feedback.results.view', 'timetable.manage', 'leave.approve']]);
        $this->fakeShell([
            self::API.'me/attention' => Http::response(['data' => ['items' => [
                ['key' => 'complaints', 'label' => 'Open complaints', 'count' => 5, 'urgent' => true, 'hint' => '2 past the deadline', 'link' => 'complaints'],
                ['key' => 'marks-to-verify', 'label' => 'Internal marks to verify', 'count' => 3, 'urgent' => false, 'hint' => null, 'link' => 'marks-approvals'],
            ]]]),
            self::API.'me/timetable*' => Http::response(['data' => ['as' => 'teacher', 'date' => now()->toDateString(), 'week' => null, 'today' => [
                ['entry_id' => 'e1', 'adjustment_id' => null, 'slot_id' => 's1', 'slot' => 'P1', 'starts_at' => '09:00', 'ends_at' => '10:00', 'class_id' => 'c1', 'course' => ['code' => '22CS51', 'title' => 'DBMS'], 'section' => '2025 A', 'teacher' => 'Dr. Rao', 'room' => 'B-101', 'status' => 'regular', 'reason' => null],
            ]]]),
        ]);

        Livewire::test(Home::class)
            ->assertSee('Needs your attention')->assertSee('Open complaints')->assertSee('2 past the deadline')->assertSee(route('assessment.approvals'))
            ->assertSee('Quick actions')->assertSee('Internal marks')->assertSee('Feedback mood')
            ->assertSee('Today')->assertSee('22CS51')->assertSee('B-101');
    }

    public function test_sidebar_shows_approval_counts(): void
    {
        $this->signIn(['roles' => ['hod'], 'permissions' => ['assessment.marks.verify', 'leave.approve']]);
        $this->fakeShell([
            self::API.'me/attention' => Http::response(['data' => ['items' => [['key' => 'leave-to-approve', 'label' => 'Leave to approve', 'count' => 7, 'urgent' => false, 'hint' => null, 'link' => 'leave-approvals']]]]),
            self::API.'me/timetable*' => Http::response(['data' => ['today' => []]]),
        ]);

        $this->get(route('notifications.index'))->assertOk()->assertSeeInOrder(['Staff leave', '7']);
    }
}
