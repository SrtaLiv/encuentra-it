<?php

namespace App\Models;

use App\Enums\Niche;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class QuizResult extends Model
{
    protected $fillable = [
        'user_id',
        'mode',
        'answers',
        'scores',
        'niche',
        'explanation',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'scores' => 'array',
            'niche' => Niche::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QuizResult $result) {
            $result->uuid ??= (string) Str::uuid();
        });
    }

    public function scopeQuick(Builder $query): void
    {
        $query->where('mode', 'quick');
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
