<?php

namespace App\Services\Jobs;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * reads real job postings from the public feeds of each job board and returns them in one shape:
 * source, external_id, title, company, url, location, is_remote, published_at,
 * and seniority (junior, senior or null) when the board tells it.
 * a board that fails is logged and skipped, so the others still sync.
 */
class JobFeeds
{
    private const GET_ON_BOARD = 'https://www.getonbrd.com/api/v0/categories';

    private const MAX_PAGES = 10;

    // their seniority ids: 1 no experience, 2 junior, 3 semi senior, 4 senior, 5 expert
    private const GET_ON_BOARD_SENIORITIES = [1 => 'junior', 2 => 'junior', 4 => 'senior', 5 => 'senior'];

    private const REMOTE_OK = 'https://remoteok.com/api';

    private const WE_WORK_REMOTELY = 'https://weworkremotely.com/remote-jobs.rss';

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function fetch(): Collection
    {
        $sources = [
            'getonbrd' => fn () => $this->getOnBoard(),
            'remoteok' => fn () => $this->remoteOk(),
            'weworkremotely' => fn () => $this->weWorkRemotely(),
        ];

        return collect($sources)
            ->flatMap(function (callable $read, string $source) {
                try {
                    return $read();
                } catch (Throwable $exception) {
                    Log::warning("Job feed {$source} failed: {$exception->getMessage()}");

                    return [];
                }
            })
            ->filter(fn (array $posting) => $this->isValid($posting))
            ->unique(fn (array $posting) => "{$posting['source']}:{$posting['external_id']}")
            ->values();
    }

    private function getOnBoard(): array
    {
        $categories = $this->http()->get(self::GET_ON_BOARD, ['per_page' => 100])->throw()->json('data', []);

        return collect($categories)->pluck('id')->flatMap(fn (string $category) => $this->getOnBoardCategory($category))->all();
    }

    private function getOnBoardCategory(string $category): array
    {
        $postings = [];
        $page = 1;

        do {
            $response = $this->http()->get(self::GET_ON_BOARD."/{$category}/jobs", ['per_page' => 100, 'page' => $page, 'expand' => '["company"]']);

            // keep what was already read instead of losing every category for one bad answer
            if ($response->failed()) {
                Log::warning("Get on Board category {$category} stopped at page {$page} with status {$response->status()}");

                break;
            }

            foreach ($response->json('data', []) as $job) {
                $attributes = $job['attributes'] ?? [];

                $postings[] = [
                    'source' => 'getonbrd',
                    'external_id' => $job['id'] ?? null,
                    'title' => $attributes['title'] ?? null,
                    'company' => data_get($attributes, 'company.data.attributes.name'),
                    'url' => data_get($job, 'links.public_url'),
                    'location' => implode(', ', (array) ($attributes['countries'] ?? [])),
                    'is_remote' => (bool) ($attributes['remote'] ?? false),
                    'seniority' => self::GET_ON_BOARD_SENIORITIES[(int) data_get($attributes, 'seniority.data.id')] ?? null,
                    'published_at' => $this->date($attributes['published_at'] ?? null),
                ];
            }

            // go easy on their api
            Sleep::for(250)->milliseconds();
        } while ($page++ < min((int) $response->json('meta.total_pages', 1), self::MAX_PAGES));

        return $postings;
    }

    private function remoteOk(): array
    {
        $jobs = $this->http()->get(self::REMOTE_OK)->throw()->json();

        // the first element is a legal notice, not a job
        return collect($jobs)
            ->filter(fn ($job) => is_array($job) && isset($job['id'], $job['position']))
            ->map(fn (array $job) => [
                'source' => 'remoteok',
                'external_id' => $job['id'],
                'title' => $job['position'],
                'company' => $job['company'] ?? null,
                'url' => $job['url'] ?? null,
                'location' => $job['location'] ?? null,
                'is_remote' => true,
                'published_at' => $this->date($job['epoch'] ?? null),
            ])
            ->all();
    }

    private function weWorkRemotely(): array
    {
        $body = $this->http()->get(self::WE_WORK_REMOTELY)->throw()->body();
        $feed = simplexml_load_string($body, options: LIBXML_NOCDATA | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        if ($feed === false) {
            throw new \RuntimeException('the rss feed is not valid xml');
        }

        $postings = [];

        foreach ($feed->channel->item ?? [] as $item) {
            // titles come as "Company: Job title"
            [$company, $title] = array_pad(explode(': ', (string) $item->title, 2), -2, null);
            $url = (string) ($item->guid ?: $item->link);

            $postings[] = [
                'source' => 'weworkremotely',
                'external_id' => basename((string) parse_url($url, PHP_URL_PATH)),
                'title' => $title,
                'company' => $company,
                'url' => $url,
                'location' => (string) $item->region,
                'is_remote' => true,
                'published_at' => $this->date((string) $item->pubDate),
            ];
        }

        return $postings;
    }

    private function http(): PendingRequest
    {
        return Http::timeout(20)
            ->retry(2, 1000, throw: false)
            ->withUserAgent('Mozilla/5.0 (compatible; job-feed-sync)')
            ->acceptJson();
    }

    // unix timestamp or date string => date, null when it cannot be read
    private function date(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return is_numeric($value) ? Carbon::createFromTimestamp((int) $value) : Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function isValid(array $posting): bool
    {
        return filled($posting['external_id'])
            && filled($posting['title'])
            && $posting['published_at'] !== null
            && is_string($posting['url'])
            && strlen($posting['url']) <= 500
            && preg_match('#^https://#i', $posting['url']) === 1;
    }
}
