<?php

namespace App\Enums;

enum FeedbackStatus: string
{
    use HasOptions;

    case New = 'new';
    case Reviewing = 'reviewing';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nuevo',
            self::Reviewing => 'En revisión',
            self::Resolved => 'Resuelto',
        };
    }
}
