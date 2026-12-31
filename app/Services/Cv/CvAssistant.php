<?php

namespace App\Services\Cv;

// DESHABILITADO: reemplazado por un prompt que la persona pega en claude (sin costo de api). se deja como referencia.
// turns raw portfolio notes into professional cv copy. never invents facts
class CvAssistant
{
    private const SYSTEM = <<<'TXT'
        Sos un redactor profesional de CVs para personas que buscan su primer trabajo en tecnología.
        Escribís en español neutro-profesional, claro y conciso. Usás verbos de acción.
        Reglas estrictas:
        - No inventes datos, tecnologías, métricas ni logros que no estén en el texto del usuario.
        - Si falta información, escribí con lo que hay; no rellenes con suposiciones.
        - Nada de superlativos vacíos ("apasionado", "experto") ni clichés.
        - Primera persona implícita, sin pronombres ni "yo".
        TXT;

    private array $kinds = [
        'resumen' => 'Reescribí este resumen profesional en 2 o 3 oraciones.',
        'objetivo' => 'Reescribí este objetivo laboral en una sola línea breve.',
        'proyecto' => 'Reescribí la descripción de este proyecto en 1 o 2 oraciones, destacando qué construyó y con qué tecnologías.',
        'experiencia' => 'Reescribí esta experiencia laboral en 1 o 2 oraciones orientadas a logros.',
    ];

    public function __construct(private ClaudeClient $claude) {}

    public function configured(): bool
    {
        return $this->claude->configured();
    }

    public function improve(string $kind, string $text): string
    {
        $instruction = $this->kinds[$kind] ?? $this->kinds['resumen'];

        $prompt = <<<TXT
            {$instruction}
            Devolvé únicamente el texto mejorado, sin comillas ni comentarios.

            Texto original:
            {$text}
            TXT;

        return $this->claude->complete(self::SYSTEM, $prompt, 600);
    }

    /**
     * Writes a professional summary and polishes each project description from the portfolio seed.
     *
     * @return array{resumen: string, proyectos: array<int, array{title: string, description: string}>}
     */
    public function draft(string $objetivo, array $skills, array $proyectos): array
    {
        $payload = json_encode([
            'objetivo' => $objetivo,
            'skills' => $skills,
            'proyectos' => array_map(fn (array $p) => [
                'title' => $p['title'] ?? '',
                'notas' => $p['description'] ?? '',
            ], $proyectos),
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $prompt = <<<TXT
            A partir de este perfil, escribí un CV profesional.
            Devolvé SOLO un objeto JSON válido con esta forma exacta:
            {"resumen": "string", "proyectos": [{"title": "string", "description": "string"}]}

            - "resumen": 2 o 3 oraciones que resuman el perfil para un primer trabajo en tecnología.
            - "proyectos": uno por cada proyecto de entrada, mismo "title", con "description" reescrita en 1 o 2 oraciones profesionales a partir de sus notas.
            No agregues texto fuera del JSON.

            Perfil:
            {$payload}
            TXT;

        $raw = $this->claude->complete(self::SYSTEM, $prompt, 2000);
        $decoded = $this->decodeJson($raw);

        if (! isset($decoded['resumen']) || ! isset($decoded['proyectos']) || ! is_array($decoded['proyectos'])) {
            throw CvAiException::badFormat();
        }

        return [
            'resumen' => (string) $decoded['resumen'],
            'proyectos' => array_values(array_map(fn ($p) => [
                'title' => (string) ($p['title'] ?? ''),
                'description' => (string) ($p['description'] ?? ''),
            ], $decoded['proyectos'])),
        ];
    }

    private function decodeJson(string $raw): array
    {
        // models sometimes wrap json in a markdown fence
        $clean = trim(preg_replace('/^```(?:json)?|```$/m', '', $raw));
        $decoded = json_decode($clean, true);

        if (! is_array($decoded)) {
            throw CvAiException::badFormat();
        }

        return $decoded;
    }
}
