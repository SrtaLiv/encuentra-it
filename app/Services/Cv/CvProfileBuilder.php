<?php

namespace App\Services\Cv;

use App\Models\Challenge;
use App\Models\User;

// builds a first cv draft from what the user already did on the platform
class CvProfileBuilder
{
    public function seed(User $user): array
    {
        $completed = $user->completedChallenges()
            ->with('career:id,name,skills')
            ->orderByPivot('created_at', 'desc')
            ->get();

        $proyectos = $completed->map(fn (Challenge $challenge) => [
            'title' => $challenge->title,
            'description' => $challenge->pivot->reflection['decision'] ?? '',
            'url' => $challenge->pivot->evidence_url ?? '',
            'tech' => '',
        ])->values()->all();

        $skills = $completed
            ->flatMap(fn (Challenge $challenge) => $challenge->career->skills ?? [])
            ->unique()
            ->take(12)
            ->values()
            ->all();

        return [
            'contact' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '',
                'location' => '',
                'linkedin' => '',
                'github' => '',
            ],
            'objetivo' => $completed->first()?->career?->name ?? '',
            'resumen' => '',
            'skills' => $skills,
            'proyectos' => $proyectos,
            'experiencia' => [],
            'formacion' => [],
        ];
    }
}
