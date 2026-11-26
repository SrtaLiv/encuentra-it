<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\QuizResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MetricsController extends Controller
{
    private const RANGES = ['7', '30', '90', 'all'];

    private const WEEKS = 12;

    // a user "came back" if they were seen at least this many days after signing up
    private const RETURN_AFTER_DAYS = 7;

    public function __invoke(Request $request): Response
    {
        $range = $request->validate(['range' => ['nullable', Rule::in(self::RANGES)]])['range'] ?? '30';
        $since = $range === 'all' ? null : now()->subDays((int) $range)->startOfDay();

        return Inertia::render('admin/metrics', [
            'range' => $range,
            'quiz' => $this->quiz($since),
            'users' => $this->users($since),
            'weekly' => $this->weekly(),
            'topCareers' => $this->topCareers($since),
            'challengesByCareer' => $this->challengesByCareer($since),
        ]);
    }

    private function since(Builder $query, ?Carbon $since, string $column = 'created_at'): Builder
    {
        return $since ? $query->where($column, '>=', $since) : $query;
    }

    private function quiz(?Carbon $since): array
    {
        $attempts = $this->since(QuizAttempt::query(), $since);
        $started = (clone $attempts)->where('answered', '>=', 1)->count();
        $finished = (clone $attempts)->whereNotNull('quiz_result_id')->count();

        $answeredCounts = (clone $attempts)->where('answered', '>=', 1)->pluck('answered');
        $funnel = QuizQuestion::query()->orderBy('position')->pluck('text')->values()
            ->map(fn (string $text, int $index) => [
                'question' => $index + 1,
                'text' => Str::limit($text, 60),
                'reached' => $answeredCounts->filter(fn (int $answered) => $answered >= $index + 1)->count(),
            ]);

        return [
            'opened' => (clone $attempts)->count(),
            'started' => $started,
            'finished' => $finished,
            'completionRate' => $this->percent($finished, $started),
            'funnel' => $funnel,
        ];
    }

    private function users(?Carbon $since): array
    {
        $registered = $this->since(User::query(), $since);
        $count = (clone $registered)->count();
        $withChallenge = (clone $registered)->has('completedChallenges')->count();

        // only users old enough to have had the chance to come back count for retention
        $cutoff = now()->subDays(self::RETURN_AFTER_DAYS);
        $eligible = (clone $registered)->where('created_at', '<=', $cutoff)->get(['created_at', 'last_seen_at']);
        $returned = $eligible->filter(
            fn (User $user) => $user->last_seen_at?->gte($user->created_at->copy()->addDays(self::RETURN_AFTER_DAYS))
        )->count();

        return [
            'registered' => $count,
            'withChallenge' => $withChallenge,
            'challengeRate' => $this->percent($withChallenge, $count),
            'eligibleForReturn' => $eligible->count(),
            'returned' => $returned,
            'returnRate' => $this->percent($returned, $eligible->count()),
        ];
    }

    private function weekly(): Collection
    {
        $start = now()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $tests = QuizResult::query()->where('created_at', '>=', $start)->pluck('created_at');
        $signups = User::query()->where('created_at', '>=', $start)->pluck('created_at');

        $countIn = fn (Collection $dates, Carbon $weekStart) => $dates
            ->filter(fn (Carbon $date) => $date->gte($weekStart) && $date->lt($weekStart->copy()->addWeek()))
            ->count();

        return collect(range(0, self::WEEKS - 1))->map(function (int $offset) use ($start, $tests, $signups, $countIn) {
            $weekStart = $start->copy()->addWeeks($offset);

            return [
                'week' => $weekStart->toDateString(),
                'tests' => $countIn($tests, $weekStart),
                'signups' => $countIn($signups, $weekStart),
            ];
        });
    }

    private function topCareers(?Carbon $since): Collection
    {
        // the first recommended career of each finished quiz
        $topIds = $this->since(QuizResult::query(), $since)->pluck('scores')
            ->map(function (array $scores) {
                arsort($scores);

                return array_key_first($scores);
            })
            ->filter()
            ->countBy();

        return $this->namedCounts($topIds);
    }

    private function challengesByCareer(?Carbon $since): Collection
    {
        $query = DB::table('challenge_user')
            ->join('challenges', 'challenges.id', '=', 'challenge_user.challenge_id')
            ->select('challenges.career_id', DB::raw('count(*) as total'))
            ->groupBy('challenges.career_id');

        if ($since) {
            $query->where('challenge_user.created_at', '>=', $since);
        }

        return $this->namedCounts($query->pluck('total', 'career_id'));
    }

    /**
     * @param  Collection<int, int>  $counts  career id => count
     */
    private function namedCounts(Collection $counts): Collection
    {
        $names = Career::query()->whereIn('id', $counts->keys())->pluck('name', 'id');

        return $counts
            ->map(fn ($total, $careerId) => ['name' => $names[$careerId] ?? 'Carrera eliminada', 'total' => (int) $total])
            ->sortByDesc('total')
            ->take(8)
            ->values();
    }

    private function percent(int $part, int $total): ?int
    {
        return $total > 0 ? (int) round($part / $total * 100) : null;
    }
}
