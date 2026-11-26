<?php

namespace App\Enums;

enum FeedbackType: string
{
    use HasOptions;

    case General = 'general';
    case Bug = 'bug';
    case Content = 'content';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Comentario general',
            self::Bug => 'Algo no funciona',
            self::Content => 'Sugerencia o corrección de contenido',
        };
    }
}
