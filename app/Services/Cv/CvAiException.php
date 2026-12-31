<?php

namespace App\Services\Cv;

use RuntimeException;

class CvAiException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('El asistente de IA todavía no está configurado.');
    }

    public static function requestFailed(int $status): self
    {
        return new self("La IA no respondió (código {$status}). Probá de nuevo en un momento.");
    }

    public static function emptyResponse(): self
    {
        return new self('La IA devolvió una respuesta vacía. Probá de nuevo.');
    }

    public static function badFormat(): self
    {
        return new self('La IA devolvió un formato inesperado. Probá de nuevo.');
    }
}
