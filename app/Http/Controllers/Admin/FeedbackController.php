<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(FeedbackType::class)],
            'status' => ['nullable', Rule::enum(FeedbackStatus::class)],
        ]);

        $feedback = Feedback::query()
            ->with('user:id,name,email')
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/feedback/index', [
            'feedback' => $feedback,
            'filters' => $filters,
            'types' => FeedbackType::options(),
            'statuses' => FeedbackStatus::options(),
        ]);
    }

    public function update(Request $request, Feedback $feedback): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(FeedbackStatus::class)]]);

        $feedback->update($validated);

        return back();
    }

    public function destroy(Feedback $feedback): RedirectResponse
    {
        $feedback->delete();

        return back()->with('success', 'Feedback eliminado.');
    }
}
