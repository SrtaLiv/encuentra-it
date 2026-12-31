<?php

namespace App\Http\Controllers;

use App\Services\Cv\CvAiException;
use App\Services\Cv\CvAssistant;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// DESHABILITADO: la generación por api se reemplazó por un prompt que la persona pega en claude (sin costo de api).
// se deja como referencia; sus rutas están comentadas en routes/web.php.
class CvAiController extends Controller
{
    public function __construct(private CvAssistant $assistant) {}

    public function improve(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kind' => ['required', Rule::in(['resumen', 'objetivo', 'proyecto', 'experiencia'])],
            'text' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return $this->run(fn () => [
            'text' => $this->assistant->improve($validated['kind'], $validated['text']),
        ]);
    }

    public function draft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'objetivo' => ['nullable', 'string', 'max:200'],
            'skills' => ['array', 'max:30'],
            'skills.*' => ['string', 'max:60'],
            'proyectos' => ['array', 'max:20'],
            'proyectos.*.title' => ['nullable', 'string', 'max:150'],
            'proyectos.*.description' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->run(fn () => $this->assistant->draft(
            $validated['objetivo'] ?? '',
            $validated['skills'] ?? [],
            $validated['proyectos'] ?? [],
        ));
    }

    private function run(Closure $callback): JsonResponse
    {
        try {
            return response()->json($callback());
        } catch (CvAiException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
