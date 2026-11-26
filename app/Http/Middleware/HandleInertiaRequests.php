<?php

namespace App\Http\Middleware;

use App\Enums\AiMode;
use App\Enums\CodingLevel;
use App\Enums\FeedbackStatus;
use App\Enums\FeedbackType;
use App\Enums\Level;
use App\Enums\ResourceType;
use App\Models\Feedback;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return array_merge(parent::share($request), [
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
            ],
            // only admins need the inbox count, everyone else skips the query
            'adminCounts' => fn () => $request->user()?->is_admin
                ? ['newFeedback' => Feedback::query()->where('status', FeedbackStatus::New)->count()]
                : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'enums' => fn () => [
                'codingLevels' => CodingLevel::options(),
                'levels' => Level::options(),
                'resourceTypes' => ResourceType::options(),
                'aiModes' => AiMode::options(),
                'aiModeHints' => AiMode::hints(),
                'feedbackTypes' => FeedbackType::options(),
            ],
        ]);
    }
}
