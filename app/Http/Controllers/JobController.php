<?php

namespace App\Http\Controllers;

use App\Enums\ResourceType;
use App\Models\Career;
use App\Models\JobPosting;
use App\Models\Resource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JobController extends Controller
{
    public function index(Request $request, string $tab = 'avisos'): Response
    {
        $filters = $request->validate([
            'carrera' => ['nullable', 'string', 'max:100'],
            'plataforma' => ['nullable', Rule::in(array_keys(JobPosting::SOURCES))],
            'junior' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $postings = JobPosting::query()
            ->when($filters['carrera'] ?? null, fn ($query, $slug) => $query->whereRelation('careers', 'slug', $slug))
            ->when($filters['plataforma'] ?? null, fn ($query, $source) => $query->where('source', $source))
            ->when($request->boolean('junior'), fn ($query) => $query->where('is_junior', true))
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(
                fn ($query) => $query->whereLike('title', "%{$search}%")->orWhereLike('company', "%{$search}%")
            ))
            ->juniorFirst()
            ->orderBy('id')
            ->paginate(24)
            ->withQueryString();

        return Inertia::render('jobs/index', [
            'tab' => $tab,
            'postings' => $postings,
            'postingsCount' => JobPosting::count(),
            'boards' => Resource::query()->published()->where('type', ResourceType::JobBoard)->orderBy('title')->get(),
            'careers' => Career::query()->published()->withCount('jobPostings')->orderBy('name')->get(['id', 'name', 'slug', 'job_titles']),
            'sources' => JobPosting::SOURCES,
            'filters' => $filters,
        ]);
    }
}
