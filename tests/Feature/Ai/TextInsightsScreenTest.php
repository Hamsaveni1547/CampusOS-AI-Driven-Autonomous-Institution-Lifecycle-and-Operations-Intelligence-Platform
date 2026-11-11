<?php

namespace Tests\Feature\Ai;

use App\Livewire\Ai\TextInsights;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

class TextInsightsScreenTest extends TestCase
{
    public function test_mood_page_shows_trend_topics_and_runs_analysis(): void
    {
        view()->share('errors', new ViewErrorBag);
        $this->signIn(['permissions' => ['feedback.results.view'], 'roles' => ['principal']]);
        $mood = fn (int $p, int $u, int $n) => ['positive' => $p, 'neutral' => $u, 'negative' => $n, 'total' => $p + $u + $n];
        Http::fake([
            self::API.'ai/insights/text/analyse' => Http::response(['data' => ['tagged' => 3, 'pending' => 0]]),
            self::API.'ai/insights/text*' => Http::response(['data' => [
                'months' => 3, 'pending' => 3, 'totals' => $mood(6, 1, 3), 'languages' => ['en' => 8, 'kn' => 2], 'teacher_minimum' => 5,
                'trend' => [['month' => now()->subMonths(2)->format('Y-m'), ...$mood(1, 0, 1)], ['month' => now()->subMonth()->format('Y-m'), ...$mood(2, 1, 0)], ['month' => now()->format('Y-m'), ...$mood(3, 0, 2)]],
                'departments' => [['name' => 'Computer Science', ...$mood(4, 1, 1)]],
                'topics' => [['topic' => 'lab equipment', 'mentions' => 4, 'positive' => 0, 'negative' => 3], ['topic' => 'teaching examples', 'mentions' => 3, 'positive' => 3, 'negative' => 0]],
                'complaints' => [['category' => 'Infrastructure', ...$mood(0, 0, 2)]],
                'teachers' => [],
            ]]),
            self::API.'departments*' => Http::response(['data' => [['id' => 'd1', 'code' => 'CSE', 'name' => 'Computer Science']], 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 100, 'total' => 1]]),
        ]);

        Livewire::test(TextInsights::class)
            ->assertSee('Analyse 3 new')
            ->assertSee('60%')
            ->assertSee('Lab equipment')
            ->assertSee('Infrastructure')
            ->assertSee('Teachers appear once they have 5 or more comments.')
            ->call('analyse')
            ->set('months', 3);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'ai/insights/text?months=3'));
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), 'ai/insights/text/analyse'));
    }
}
