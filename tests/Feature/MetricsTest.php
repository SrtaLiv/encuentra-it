<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function answers(): array
    {
        return QuizQuestion::with('options')->get()
            ->mapWithKeys(fn ($question) => [$question->id => $question->options->first()->id])
            ->all();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_quiz_attempt_is_tracked_from_open_to_finish()
    {
        $this->get('/test');
        $this->get('/test');
        $this->assertSame(1, QuizAttempt::count(), 'refreshing the quiz must not count as a new start');

        $this->post('/test/progreso', ['answered' => 3])->assertNoContent();
        $this->post('/test/progreso', ['answered' => 2]);
        $this->assertSame(3, QuizAttempt::sole()->answered, 'progress only moves forward');

        $this->post('/test/progreso', ['answered' => 99]);
        $this->assertSame(QuizQuestion::count(), QuizAttempt::sole()->answered, 'progress is capped at the question count');

        $this->post('/test', ['answers' => $this->answers()]);
        $this->assertNotNull(QuizAttempt::sole()->quiz_result_id);

        $this->get('/test');
        $this->assertSame(2, QuizAttempt::count(), 'a new visit after finishing is a new attempt');
    }

    public function test_progress_without_an_attempt_is_ignored()
    {
        $this->post('/test/progreso', ['answered' => 3])->assertNoContent();
        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_metrics_page_summarizes_quiz_and_users()
    {
        $this->get('/test');
        $this->post('/test/progreso', ['answered' => 2]);
        $this->post('/test', ['answers' => $this->answers()]);

        QuizAttempt::create(['answered' => 1]);
        QuizAttempt::create(['answered' => 0]);

        $learner = User::factory()->create();
        $learner->completedChallenges()->attach(Challenge::first()->id, ['reflection' => json_encode(['decision' => 'x', 'difficulty' => 'y'])]);

        $this->actingAs($this->admin())->get(route('admin.metrics', ['range' => 'all']))->assertInertia(fn (Assert $page) => $page
            ->component('admin/metrics')
            ->where('quiz.opened', 3)
            ->where('quiz.started', 2)
            ->where('quiz.finished', 1)
            ->where('quiz.completionRate', 50)
            ->where('quiz.funnel.0.reached', 2)
            ->where('quiz.funnel.1.reached', 1)
            ->where('users.withChallenge', 1)
            ->has('weekly', 12)
            ->where('topCareers.0.total', 1)
            ->has('challengesByCareer', 1)
        );
    }

    public function test_return_rate_counts_users_seen_a_week_after_signing_up()
    {
        User::factory()->create(['created_at' => now()->subDays(20)])->forceFill(['last_seen_at' => now()->subDays(5)])->save();
        User::factory()->create(['created_at' => now()->subDays(20)])->forceFill(['last_seen_at' => now()->subDays(19)])->save();
        User::factory()->create(['created_at' => now()->subDays(2)]);

        $this->actingAs($this->admin())->get(route('admin.metrics', ['range' => '30']))->assertInertia(fn (Assert $page) => $page
            ->where('users.eligibleForReturn', 2)
            ->where('users.returned', 1)
            ->where('users.returnRate', 50)
        );
    }

    public function test_last_seen_is_updated_once_per_day()
    {
        $this->travelTo(now()->setTime(10, 0));
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard');
        $first = $user->fresh()->last_seen_at;
        $this->assertNotNull($first);

        $this->travel(2)->hours();
        $this->actingAs($user)->get('/dashboard');
        $this->assertTrue($first->equalTo($user->fresh()->last_seen_at));
    }

    public function test_only_admins_see_metrics()
    {
        $this->get(route('admin.metrics'))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get(route('admin.metrics'))->assertForbidden();
    }
}
