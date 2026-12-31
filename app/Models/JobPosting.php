<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class JobPosting extends Model
{
    public const SOURCES = [
        'getonbrd' => 'Get on Board',
        'remoteok' => 'Remote OK',
        'weworkremotely' => 'We Work Remotely',
    ];

    protected $fillable = [
        'source',
        'external_id',
        'title',
        'company',
        'url',
        'location',
        'is_remote',
        'is_junior',
        'published_at',
    ];

    protected $appends = ['source_label'];

    protected function casts(): array
    {
        return [
            'is_remote' => 'boolean',
            'is_junior' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected function sourceLabel(): Attribute
    {
        return Attribute::get(fn () => self::SOURCES[$this->source] ?? $this->source);
    }

    public function scopeJuniorFirst(Builder $query): void
    {
        $query->orderByDesc('is_junior')->latest('published_at');
    }

    public function careers(): BelongsToMany
    {
        return $this->belongsToMany(Career::class);
    }
}
