<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * each turn is ['question' => string, 'type' => 'choice'|'open', 'options' => string[], 'answer' => ?string].
 * the last turn without answer is the question the user is looking at.
 */
class ProQuizSession extends Model
{
    public const MIN_QUESTIONS = 8;

    public const MAX_QUESTIONS = 15;

    protected $fillable = [
        'user_id',
        'base_result_id',
        'quiz_result_id',
        'turns',
        'assessment',
    ];

    protected function casts(): array
    {
        return [
            'turns' => 'array',
            'assessment' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProQuizSession $session) {
            $session->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('quiz_result_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function baseResult(): BelongsTo
    {
        return $this->belongsTo(QuizResult::class, 'base_result_id');
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(QuizResult::class, 'quiz_result_id');
    }

    public function isFinished(): bool
    {
        return $this->quiz_result_id !== null;
    }

    /**
     * @return array<int, array{question: string, type: string, options: array<int, string>, answer: ?string}>
     */
    public function answeredTurns(): array
    {
        return array_values(array_filter($this->turns, fn (array $turn) => $turn['answer'] !== null));
    }

    /**
     * @return array{question: string, type: string, options: array<int, string>, answer: ?string}|null
     */
    public function currentTurn(): ?array
    {
        $last = Arr::last($this->turns);

        return $last && $last['answer'] === null ? $last : null;
    }
}
