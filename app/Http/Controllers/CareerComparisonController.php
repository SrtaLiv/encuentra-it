<?php

namespace App\Http\Controllers;

use App\Models\Career;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CareerComparisonController extends Controller
{
    private const MAX_CAREERS = 3;

    public function __invoke(Request $request): Response
    {
        $filters = $request->validate(['carreras' => ['nullable', 'string', 'max:300']]);

        $slugs = collect(explode(',', $filters['carreras'] ?? ''))->filter()->unique()->values();

        $careers = Career::query()
            ->published()
            ->whereIn('slug', $slugs)
            ->with([
                'area:id,name,slug,icon',
                'steps',
                'jobPostings' => fn ($query) => $query->juniorFirst()->limit(3),
            ])
            ->withCount('jobPostings')
            ->get()
            ->sortBy(fn (Career $career) => $slugs->search($career->slug))
            ->take(self::MAX_CAREERS)
            ->values();

        return Inertia::render('careers/compare', [
            'careers' => $careers,
            'options' => Career::query()->published()->orderBy('name')->get(['name', 'slug']),
            'maxCareers' => self::MAX_CAREERS,
        ]);
    }
}
