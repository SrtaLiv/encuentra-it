<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\ProQuizSession;
use App\Models\QuizResult;
use App\Models\User;
use App\Services\ProQuizAdvisor;
use App\Services\ProQuizAdvisorException;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class ProQuizTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->user = User::factory()->create();
    }

    private function question(string $type = 'choice'): array
    {
        return [
            'question' => '¿Qué disfrutás más?',
            'type' => $type,
            'options' => $type === 'choice' ? ['Construir cosas', 'Corregir lo que está mal'] : [],
            'answer' => null,
        ];
    }

    private function step(bool $done = false, string $type = 'choice'): array
    {
        return [
            'done' => $done,
            'question' => $done ? null : $this->question($type),
            'assessment' => [
                'scores' => [Career::where('slug', 'backend-developer')->value('id') => 90],
                'niche' => 'fintech',
                'explanation' => 'Te gustan los números y construir sistemas.',
            ],
        ];
    }

    private function fakeAdvisor(array ...$steps): void
    {
        $this->mock(ProQuizAdvisor::class)->shouldReceive('next')->andReturn(...$steps);
    }

    private function proSession(array $turns = []): ProQuizSession
    {
        return ProQuizSession::create([
            'user_id' => $this->user->id,
            'turns' => $turns ?: [$this->question()],
        ]);
    }

    public function test_guest_sees_intro_but_must_log_in_to_start()
    {
        $this->get('/test/pro')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('quiz/pro/intro')
            ->where('hasQuickResult', false)
        );

        $this->post('/test/pro')->assertRedirect(route('login'));
    }

    public function test_starting_creates_a_session_with_the_first_question()
    {
        $this->fakeAdvisor($this->step());

        $this->actingAs($this->user)->post('/test/pro');

        $session = ProQuizSession::sole();
        $this->assertSame($this->user->id, $session->user_id);
        $this->assertSame('¿Qué disfrutás más?', $session->currentTurn()['question']);

        $this->actingAs($this->user)->get(route('quiz.pro.show', $session))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('quiz/pro/show')
            ->where('number', 1)
            ->has('question.options', 2)
        );
    }

    public function test_quick_result_is_used_only_when_requested()
    {
        $quick = QuizResult::create(['user_id' => $this->user->id, 'answers' => [], 'scores' => [1 => 80]]);

        $this->mock(ProQuizAdvisor::class)->shouldReceive('next')
            ->once()
            ->withArgs(fn (array $turns, ?QuizResult $base) => $base?->is($quick))
            ->andReturn($this->step());

        $this->actingAs($this->user)->post('/test/pro', ['use_quick_result' => true]);

        $this->assertSame($quick->id, ProQuizSession::sole()->base_result_id);
    }

    public function test_choice_answer_stores_the_option_text_and_asks_the_next_question()
    {
        $session = $this->proSession();
        $this->fakeAdvisor($this->step(type: 'open'));

        $this->actingAs($this->user)
            ->post(route('quiz.pro.answer', $session), ['number' => 1, 'option' => 1])
            ->assertRedirect(route('quiz.pro.show', $session));

        $turns = $session->fresh()->turns;
        $this->assertSame('Corregir lo que está mal', $turns[0]['answer']);
        $this->assertSame('open', $turns[1]['type']);
    }

    public function test_invalid_answers_are_rejected()
    {
        $session = $this->proSession();

        $this->actingAs($this->user)->post(route('quiz.pro.answer', $session), ['number' => 1, 'option' => 5])->assertSessionHasErrors('option');

        $open = $this->proSession([$this->question('open')]);
        $this->actingAs($this->user)->post(route('quiz.pro.answer', $open), ['number' => 1, 'text' => ''])->assertSessionHasErrors('text');
        $this->actingAs($this->user)->post(route('quiz.pro.answer', $open), ['number' => 1, 'text' => str_repeat('a', 501)])->assertSessionHasErrors('text');

        $this->assertNull($session->fresh()->turns[0]['answer']);
    }

    public function test_stale_answers_are_ignored()
    {
        $session = $this->proSession();
        $this->mock(ProQuizAdvisor::class)->shouldNotReceive('next');

        $this->actingAs($this->user)->post(route('quiz.pro.answer', $session), ['number' => 3, 'option' => 0]);

        $this->assertNull($session->fresh()->turns[0]['answer']);
    }

    public function test_finishing_creates_a_pro_result_with_niche_and_explanation()
    {
        $session = $this->proSession();
        $this->fakeAdvisor($this->step(done: true));

        $this->actingAs($this->user)->post(route('quiz.pro.answer', $session), ['number' => 1, 'option' => 0]);

        $result = QuizResult::sole();
        $this->assertSame('pro', $result->mode);
        $this->assertSame($result->id, $session->fresh()->quiz_result_id);
        $this->assertSame('Construir cosas', $result->answers[0]['answer']);

        $this->get(route('quiz.result', $result))->assertInertia(fn (Assert $page) => $page
            ->where('mode', 'pro')
            ->where('niche', 'Fintech')
            ->where('explanation', 'Te gustan los números y construir sistemas.')
            ->where('careers.0.slug', 'backend-developer')
        );

        $this->actingAs($this->user)->get(route('quiz.pro.show', $session))->assertRedirect(route('quiz.result', $result));
    }

    public function test_ai_failure_keeps_the_question_unanswered()
    {
        $session = $this->proSession();
        $this->mock(ProQuizAdvisor::class)->shouldReceive('next')->andThrow(new ProQuizAdvisorException('down'));

        $this->actingAs($this->user)
            ->post(route('quiz.pro.answer', $session), ['number' => 1, 'option' => 0])
            ->assertSessionHas('error');

        $this->assertNull($session->fresh()->turns[0]['answer']);
    }

    public function test_users_cannot_see_or_answer_other_sessions()
    {
        $session = $this->proSession();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('quiz.pro.show', $session))->assertNotFound();
        $this->actingAs($other)->post(route('quiz.pro.answer', $session), ['number' => 1, 'option' => 0])->assertNotFound();
    }

    public function test_daily_limit_blocks_new_sessions()
    {
        $this->proSession();
        $this->proSession();
        $this->proSession();
        $this->mock(ProQuizAdvisor::class)->shouldNotReceive('next');

        $this->actingAs($this->user)->post('/test/pro')->assertSessionHas('error');
        $this->assertSame(3, ProQuizSession::count());
    }

    public function test_advisor_drops_unknown_careers_and_respects_the_minimum()
    {
        $advisor = Mockery::mock(ProQuizAdvisor::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $advisor->shouldReceive('ask')->andReturn([
            'done' => true,
            'next_question' => ['text' => '¿Y los números?', 'type' => 'choice', 'options' => ['Sí']],
            'careers' => [
                ['slug' => 'inventada', 'score' => 99],
                ['slug' => 'backend-developer', 'score' => 140],
            ],
            'niche' => 'no-existe',
            'explanation' => 'Porque sí.',
        ]);

        $step = $advisor->next([]);

        // done is ignored before the minimum, and a choice with one option becomes open
        $this->assertFalse($step['done']);
        $this->assertSame('open', $step['question']['type']);
        $this->assertSame([Career::where('slug', 'backend-developer')->value('id') => 100], $step['assessment']['scores']);
        $this->assertSame('general', $step['assessment']['niche']);
    }

    public function test_advisor_finishes_at_the_maximum()
    {
        $advisor = Mockery::mock(ProQuizAdvisor::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $advisor->shouldReceive('ask')->andReturn([
            'done' => false,
            'next_question' => ['text' => 'Otra más', 'type' => 'open', 'options' => []],
            'careers' => [['slug' => 'backend-developer', 'score' => 80]],
            'niche' => 'fintech',
            'explanation' => 'Listo.',
        ]);

        $turns = array_fill(0, ProQuizSession::MAX_QUESTIONS, [...$this->question(), 'answer' => 'Construir cosas']);

        $this->assertTrue($advisor->next($turns)['done']);
    }
}
