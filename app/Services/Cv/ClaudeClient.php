<?php

namespace App\Services\Cv;

use Illuminate\Support\Facades\Http;

// DESHABILITADO: el cv ahora genera un prompt para pegar en claude (sin costo de api). se deja como referencia.
// thin wrapper over the anthropic messages api. one text-in, text-out call
class ClaudeClient
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    public function configured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    public function complete(string $system, string $prompt, int $maxTokens = 1500): string
    {
        if (! $this->configured()) {
            throw CvAiException::notConfigured();
        }

        $response = Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout(60)->post(self::ENDPOINT, [
            'model' => config('services.anthropic.model'),
            'max_tokens' => $maxTokens,
            'system' => $system,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        if ($response->failed()) {
            throw CvAiException::requestFailed($response->status());
        }

        // ignore any thinking blocks, keep the first text block
        $text = collect($response->json('content', []))
            ->firstWhere('type', 'text')['text'] ?? null;

        if (! is_string($text) || trim($text) === '') {
            throw CvAiException::emptyResponse();
        }

        return trim($text);
    }
}
