<?php

namespace App\Http\Controllers;

use App\Enums\FeedbackType;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(FeedbackType::class)],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            // internal paths only, so the admin inbox never links somewhere else
            'page_url' => ['nullable', 'string', 'max:500', 'regex:#^/(?!/)#'],
            'subject_type' => ['nullable', Rule::in(['career', 'challenge', 'resources'])],
            'subject_id' => ['nullable', 'integer'],
            'subject_label' => ['nullable', 'string', 'max:255'],
            // honeypot: invisible to people, bots fill it in
            'website' => ['prohibited'],
        ], attributes: [
            'message' => 'mensaje',
        ]);

        $user = $request->user();

        Feedback::create([
            ...$validated,
            'message' => trim($validated['message']),
            'user_id' => $user?->id,
            'email' => $user ? null : ($validated['email'] ?? null),
        ]);

        return back();
    }
}
