<?php

namespace App\Console\Commands;

use App\Models\Career;
use App\Models\JobPosting;
use App\Services\Jobs\JobFeeds;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * pulls the postings of every job board and links each one to the careers whose job titles
 * appear in the posting title. postings that match no career or ask for a senior are not stored.
 */
class SyncJobPostings extends Command
{
    private const KEEP_DAYS = 30;

    // "semi senior" is not senior
    private const SENIOR_TITLE = '/(?<!semi[ -])\b(senior|sr|staff|principal|lead|lider|head|director|expert|iii|iv)\b/';

    private const JUNIOR_TITLE = '/\b(junior|jr|trainee|intern|internship|pasante|pasantia|practicante|graduate|entry[ -]level)\b/';

    protected $signature = 'jobs:sync';

    protected $description = 'Fetch real job postings and link them to the careers they match';

    public function handle(JobFeeds $feeds): int
    {
        $careers = Career::query()->published()->get(['id', 'job_titles']);
        $oldest = now()->subDays(self::KEEP_DAYS);
        $stored = 0;

        foreach ($feeds->fetch() as $posting) {
            $careerIds = $this->matchingCareerIds($careers, $posting['title']);

            $seniority = $this->seniority($posting);

            if ($careerIds === [] || $seniority === 'senior' || $posting['published_at']->lt($oldest)) {
                continue;
            }

            $jobPosting = JobPosting::updateOrCreate(
                ['source' => $posting['source'], 'external_id' => (string) $posting['external_id']],
                [
                    'title' => Str::limit($posting['title'], 250, ''),
                    'company' => filled($posting['company']) ? Str::limit($posting['company'], 250, '') : null,
                    'url' => $posting['url'],
                    'location' => filled($posting['location']) ? Str::limit($posting['location'], 250, '') : null,
                    'is_remote' => $posting['is_remote'],
                    'is_junior' => $seniority === 'junior',
                    'published_at' => $posting['published_at'],
                ],
            );

            $jobPosting->careers()->sync($careerIds);
            $stored++;
        }

        $deleted = JobPosting::query()->where('published_at', '<', $oldest)->delete();

        $this->info("Avisos guardados: {$stored}. Avisos viejos borrados: {$deleted}.");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Career>  $careers
     * @return array<int, int>
     */
    private function matchingCareerIds(Collection $careers, string $title): array
    {
        $title = $this->normalize($title);

        return $careers
            ->filter(fn (Career $career) => collect($career->job_titles)
                ->contains(fn ($jobTitle) => filled($jobTitle) && str_contains($title, $this->normalize($jobTitle))))
            ->pluck('id')
            ->all();
    }

    // the title wins over the board when it says senior, null means the level is not known or is in between
    private function seniority(array $posting): ?string
    {
        $title = Str::lower(Str::ascii($posting['title']));

        if (preg_match(self::SENIOR_TITLE, $title)) {
            return 'senior';
        }

        return preg_match(self::JUNIOR_TITLE, $title) ? 'junior' : ($posting['seniority'] ?? null);
    }

    // letters and numbers only, so "Desarrollador/a Front-end" matches "Desarrollador Frontend"
    private function normalize(string $text): string
    {
        $text = preg_replace('#(/a|\(a\))(?![a-z])#', '', Str::lower(Str::ascii($text)));

        return preg_replace('/[^a-z0-9]/', '', $text);
    }
}
