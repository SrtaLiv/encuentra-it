<?php

namespace App\Http\Controllers;

use App\Models\ProQuizSession;
use App\Models\QuizResult;
use App\Models\User;
use App\Services\ProQuizAdvisor;
use App\Services\ProQuizAdvisorException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProQuizController extends Controller
{
    // each pro test costs real api calls, so a user can only start a few per day
    private const DAILY_LIMIT = 3;

    private const MAX_ANSWER_LENGTH = 500;

    private const UNAVAILABLE = 'La IA no pudo responder en este momento. Probá de nuevo en unos segundos.';

    public function intro(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('quiz/pro/intro', [
            'hasQuickResult' => $user && $this->latestQuickResult($user) !== null,
            'openSession' => $user ? ProQuizSession::query()->whereBelongsTo($user)->open()->latest()->value('uuid') : null,
            'limitReached' => $user && $this->startedToday($user) >= self::DAILY_LIMIT,
            'maxQuestions' => ProQuizSession::MAX_QUESTIONS,
        ]);
    }

    public function start(Request $request, ProQuizAdvisor $advisor): RedirectResponse
    {
        $validated = $request->validate(['use_quick_result' => ['sometimes', 'boolean']]);
        $user = $request->user();

        if ($this->startedToday($user) >= self::DAILY_LIMIT) {
            return back()->with('error', 'Llegaste al límite de tests Pro por hoy. Volvé mañana.');
        }

        $baseResult = ($validated['use_quick_result'] ?? false) ? $this->latestQuickResult($user) : null;

        try {
            $step = $advisor->next([], $baseResult);
        } catch (ProQuizAdvisorException) {
            return back()->with('error', self::UNAVAILABLE);
        }

        if ($step['question'] === null) {
            return back()->with('error', self::UNAVAILABLE);
        }

        $session = ProQuizSession::create([
            'user_id' => $user->id,
            'base_result_id' => $baseResult?->id,
            'turns' => [$step['question']],
            'assessment' => $step['assessment'],
        ]);

        return to_route('quiz.pro.show', $session);
    }

    public function show(Request $request, ProQuizSession $proQuiz): Response|RedirectResponse
    {
        $this->ensureOwner($request, $proQuiz);

        if ($proQuiz->isFinished()) {
            return to_route('quiz.result', $proQuiz->result);
        }

        $turn = $proQuiz->currentTurn();

        if ($turn === null) {
            return to_route('quiz.pro.intro')->with('error', 'Este test quedó incompleto. Empezá uno nuevo.');
        }

        return Inertia::render('quiz/pro/show', [
            'uuid' => $proQuiz->uuid,
            'number' => count($proQuiz->turns),
            'question' => [
                'text' => $turn['question'],
                'type' => $turn['type'],
                'options' => $turn['options'],
            ],
            'minQuestions' => ProQuizSession::MIN_QUESTIONS,
            'maxQuestions' => ProQuizSession::MAX_QUESTIONS,
            'maxAnswerLength' => self::MAX_ANSWER_LENGTH,
        ]);
    }

    public function answer(Request $request, ProQuizSession $proQuiz, ProQuizAdvisor $advisor): RedirectResponse
    {
        $this->ensureOwner($request, $proQuiz);

        $turn = $proQuiz->currentTurn();

        if ($proQuiz->isFinished() || $turn === null) {
            return to_route('quiz.pro.show', $proQuiz);
        }

        $answer = $this->validatedAnswer($request, $turn);

        // a double click must not answer the same question twice or pay for two api calls
        $lock = Cache::lock("pro-quiz:{$proQuiz->id}", 120);

        if (! $lock->get()) {
            return to_route('quiz.pro.show', $proQuiz);
        }

        try {
            $proQuiz->refresh();

            if ($proQuiz->isFinished() || (int) $request->input('number') !== count($proQuiz->turns)) {
                return to_route('quiz.pro.show', $proQuiz);
            }

            $turns = $proQuiz->turns;
            $turns[array_key_last($turns)]['answer'] = $answer;
            $proQuiz->turns = $turns;

            try {
                $step = $advisor->next($proQuiz->answeredTurns(), $proQuiz->baseResult);
            } catch (ProQuizAdvisorException) {
                return back()->with('error', self::UNAVAILABLE);
            }

            if ($step['done']) {
                return to_route('quiz.result', $this->finish($proQuiz, $step['assessment']));
            }

            $proQuiz->update([
                'turns' => [...$turns, $step['question']],
                'assessment' => $step['assessment'],
            ]);

            return to_route('quiz.pro.show', $proQuiz);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{question: string, type: string, options: array<int, string>, answer: ?string}  $turn
     */
    private function validatedAnswer(Request $request, array $turn): string
    {
        $request->validate(['number' => ['required', 'integer']]);

        if ($turn['type'] === 'choice') {
            $validated = $request->validate(
                ['option' => ['required', 'integer', 'min:0', 'max:'.(count($turn['options']) - 1)]],
                ['option.*' => 'Elegí una de las opciones.'],
            );

            return $turn['options'][(int) $validated['option']];
        }

        $validated = $request->validate(
            ['text' => ['required', 'string', 'min:2', 'max:'.self::MAX_ANSWER_LENGTH]],
            [
                'text.required' => 'Contanos algo antes de seguir.',
                'text.min' => 'Contanos un poco más.',
                'text.max' => 'Usá menos de '.self::MAX_ANSWER_LENGTH.' caracteres.',
            ],
        );

        return trim($validated['text']);
    }

    /**
     * @param  array{scores: array<int, int>, niche: string, explanation: string}  $assessment
     */
    private function finish(ProQuizSession $session, array $assessment): QuizResult
    {
        return DB::transaction(function () use ($session, $assessment) {
            $result = QuizResult::create([
                'user_id' => $session->user_id,
                'mode' => 'pro',
                'answers' => array_map(
                    fn (array $turn) => ['question' => $turn['question'], 'answer' => $turn['answer']],
                    $session->answeredTurns(),
                ),
                'scores' => $assessment['scores'],
                'niche' => $assessment['niche'],
                'explanation' => $assessment['explanation'],
            ]);

            $session->update(['quiz_result_id' => $result->id, 'assessment' => $assessment]);

            return $result;
        });
    }

    private function ensureOwner(Request $request, ProQuizSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id, 404);
    }

    private function latestQuickResult(User $user): ?QuizResult
    {
        return $user->quizResults()->quick()->latest()->first();
    }

    private function startedToday(User $user): int
    {
        return ProQuizSession::query()->whereBelongsTo($user)->where('created_at', '>=', today())->count();
    }
}
