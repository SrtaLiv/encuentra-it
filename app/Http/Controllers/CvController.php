<?php

namespace App\Http\Controllers;

use App\Services\Cv\CvProfileBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CvController extends Controller
{
    public function edit(Request $request, CvProfileBuilder $builder): Response
    {
        $user = $request->user();
        $profile = $user->cvProfile;

        return Inertia::render('cv/editor', [
            // an existing cv, or a first draft seeded from the portfolio
            'cv' => $profile?->data ?? $builder->seed($user),
            'saved' => $profile !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'data' => ['required', 'array'],
            'data.contact' => ['required', 'array'],
            'data.contact.name' => ['nullable', 'string', 'max:120'],
            'data.contact.email' => ['nullable', 'string', 'max:190'],
            'data.contact.phone' => ['nullable', 'string', 'max:60'],
            'data.contact.location' => ['nullable', 'string', 'max:120'],
            'data.contact.linkedin' => ['nullable', 'string', 'max:200'],
            'data.contact.github' => ['nullable', 'string', 'max:200'],
            'data.objetivo' => ['nullable', 'string', 'max:200'],
            'data.resumen' => ['nullable', 'string', 'max:1500'],
            'data.skills' => ['array', 'max:30'],
            'data.skills.*' => ['string', 'max:60'],
            'data.proyectos' => ['array', 'max:20'],
            'data.proyectos.*.title' => ['nullable', 'string', 'max:150'],
            'data.proyectos.*.description' => ['nullable', 'string', 'max:1000'],
            'data.proyectos.*.url' => ['nullable', 'string', 'max:300'],
            'data.proyectos.*.tech' => ['nullable', 'string', 'max:200'],
            'data.experiencia' => ['array', 'max:20'],
            'data.experiencia.*.role' => ['nullable', 'string', 'max:150'],
            'data.experiencia.*.org' => ['nullable', 'string', 'max:150'],
            'data.experiencia.*.period' => ['nullable', 'string', 'max:60'],
            'data.experiencia.*.description' => ['nullable', 'string', 'max:1000'],
            'data.formacion' => ['array', 'max:20'],
            'data.formacion.*.title' => ['nullable', 'string', 'max:150'],
            'data.formacion.*.org' => ['nullable', 'string', 'max:150'],
            'data.formacion.*.period' => ['nullable', 'string', 'max:60'],
        ]);

        $request->user()->cvProfile()->updateOrCreate([], ['data' => $validated['data']]);

        return back();
    }
}
