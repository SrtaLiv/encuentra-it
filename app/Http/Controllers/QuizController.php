<?php

namespace App\Http\Controllers;

use App\Enums\Niche;
use App\Http\Requests\StoreQuizResultRequest;
use App\Models\Career;
use App\Models\QuizAttempt;
use App\Models\QuizResult;
use App\Services\QuizScorer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class QuizController extends Controller
{
    private const ATTEMPT_KEY = 'quiz_attempt';

    public function show(Request $request, QuizScorer $scorer): Response
    {
        $this->currentAttempt($request);

        $questions = $scorer->questions()->map(fn ($question) => [
            'id' => $question->id,
            'text' => $question->text,
            'options' => $question->options->map->only('id', 'text')->values(),
        ]);

        return Inertia::render('quiz/show', [
            'questions' => $questions,
        ]);
    }

    public function store(StoreQuizResultRequest $request, QuizScorer $scorer): RedirectResponse
    {
        $result = QuizResult::create([
            'user_id' => $request->user()?->id,
            'answers' => $request->optionIds(),
            'scores' => $scorer->score($request->optionIds()),
        ]);

        $request->session()->put('quiz_result', $result->uuid);

        $this->currentAttempt($request)?->update([
            'answered' => count($request->optionIds()),
            'quiz_result_id' => $result->id,
        ]);
        $request->session()->forget(self::ATTEMPT_KEY);

        return to_route('quiz.result', $result);
    }

    public function result(QuizResult $result): Response
    {
        $scores = $result->scores;

        $careers = Career::query()
            ->published()
            ->with('area:id,name,slug,icon')
            ->whereIn('id', array_keys($scores))
            ->get(['id', 'area_id', 'name', 'slug', 'summary', 'coding_level'])
            ->map(fn (Career $career) => [...$career->toArray(), 'score' => $scores[$career->id]])
            ->sortByDesc('score')
            ->values();

        $niche = $result->niche === Niche::General ? null : $result->niche;

        return Inertia::render('quiz/result', [
            'uuid' => $result->uuid,
            'mode' => $result->mode,
            'careers' => $careers,
            'niche' => $niche?->label(),
            'explanation' => $result->explanation,
        ]);
    }

    // called by the quiz page after each answer; only ever moves forward
    public function progress(Request $request, QuizScorer $scorer): HttpResponse
    {
        $validated = $request->validate(['answered' => ['required', 'integer', 'min:1', 'max:100']]);
        $attempt = $this->currentAttempt($request, create: false);

        if ($attempt) {
            $answered = min($validated['answered'], $scorer->questions()->count());
            $attempt->update(['answered' => max($attempt->answered, $answered)]);
        }

        return response()->noContent();
    }

    // reuses the open attempt of this session so refreshing the page doesn't count as a new start
    private function currentAttempt(Request $request, bool $create = true): ?QuizAttempt
    {
        $attempt = QuizAttempt::query()
            ->whereKey($request->session()->get(self::ATTEMPT_KEY))
            ->whereNull('quiz_result_id')
            ->first();

        if ($attempt || ! $create) {
            return $attempt;
        }

        $attempt = QuizAttempt::create(['user_id' => $request->user()?->id]);
        $request->session()->put(self::ATTEMPT_KEY, $attempt->id);

        return $attempt;
    }
}
