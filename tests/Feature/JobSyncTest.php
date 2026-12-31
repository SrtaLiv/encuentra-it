<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\JobPosting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JobSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Sleep::fake();
    }

    public function test_sync_stores_matching_postings_and_links_them_to_careers()
    {
        $this->fakeFeeds();

        $this->artisan('jobs:sync')->assertSuccessful();

        $frontend = Career::where('slug', 'frontend-developer')->first();

        $this->assertEqualsCanonicalizing(
            ['Frontend Developer Jr', 'React Developer'],
            $frontend->jobPostings()->pluck('title')->all(),
        );
        $this->assertDatabaseMissing('job_postings', ['title' => 'Chef de cocina']);
        $this->assertDatabaseMissing('job_postings', ['title' => 'Frontend Developer (old)']);
        $this->assertDatabaseHas('job_postings', ['source' => 'weworkremotely', 'company' => 'Acme', 'is_remote' => true]);
    }

    public function test_sync_matches_titles_written_with_hyphens_and_gender_suffixes()
    {
        Http::fake([
            'www.getonbrd.com/*' => Http::response(['data' => []]),
            'weworkremotely.com/*' => Http::response($this->rss(), 200),
            'remoteok.com/*' => Http::response([
                ['id' => '1', 'position' => 'Desarrollador/a Front-end (React)', 'url' => 'https://remoteok.com/1', 'epoch' => now()->timestamp],
                ['id' => '2', 'position' => 'Desarrollador(a) Front end', 'url' => 'https://remoteok.com/2', 'epoch' => now()->timestamp],
            ]),
        ]);

        $this->artisan('jobs:sync')->assertSuccessful();

        $titles = Career::where('slug', 'frontend-developer')->first()->jobPostings()->pluck('title');
        $this->assertContains('Desarrollador/a Front-end (React)', $titles);
        $this->assertContains('Desarrollador(a) Front end', $titles);
    }

    public function test_sync_hides_senior_postings_and_shows_junior_ones_first()
    {
        $getOnBoard = fn (string $id, string $title, int $seniority) => [
            'id' => $id,
            'attributes' => ['title' => $title, 'published_at' => now()->subDays(5)->timestamp, 'seniority' => ['data' => ['id' => $seniority]]],
            'links' => ['public_url' => "https://www.getonbrd.com/jobs/{$id}"],
        ];

        Http::fake([
            'www.getonbrd.com/*' => Http::response(['data' => [
                $getOnBoard('a', 'Frontend Developer', 2),
                $getOnBoard('b', 'Frontend Developer React', 4),
                $getOnBoard('c', 'Senior Frontend Developer', 3),
            ]]),
            'weworkremotely.com/*' => Http::response('', 500),
            'remoteok.com/*' => Http::response([
                ['id' => '1', 'position' => 'Frontend Developer Semi Senior', 'url' => 'https://remoteok.com/1', 'epoch' => now()->timestamp],
                ['id' => '2', 'position' => 'Sr. Frontend Developer', 'url' => 'https://remoteok.com/2', 'epoch' => now()->timestamp],
                ['id' => '3', 'position' => 'Lead Frontend Developer', 'url' => 'https://remoteok.com/3', 'epoch' => now()->timestamp],
            ]),
        ]);

        $this->artisan('jobs:sync')->assertSuccessful();

        $this->get('/carreras/frontend-developer')->assertInertia(fn (Assert $page) => $page
            ->has('career.job_postings', 2)
            ->where('career.job_postings.0.title', 'Frontend Developer')
            ->where('career.job_postings.0.is_junior', true)
            ->where('career.job_postings.1.title', 'Frontend Developer Semi Senior')
            ->where('career.job_postings.1.is_junior', false)
        );
    }

    public function test_sync_reads_every_page_of_each_get_on_board_category()
    {
        $page = fn (string $id, string $title) => Http::response([
            'data' => [[
                'id' => $id,
                'attributes' => ['title' => $title, 'published_at' => now()->timestamp],
                'links' => ['public_url' => "https://www.getonbrd.com/jobs/{$id}"],
            ]],
            'meta' => ['total_pages' => 2],
        ]);

        Http::fake([
            'www.getonbrd.com/api/v0/categories?*' => Http::response(['data' => [['id' => 'broken'], ['id' => 'programming']]]),
            'www.getonbrd.com/api/v0/categories/broken/*' => Http::response('down', 500),
            'www.getonbrd.com/api/v0/categories/programming/jobs?per_page=100&page=1*' => $page('one', 'Frontend Developer'),
            'www.getonbrd.com/api/v0/categories/programming/jobs?per_page=100&page=2*' => $page('two', 'React Developer'),
            '*' => Http::response('', 500),
        ]);

        $this->artisan('jobs:sync')->assertSuccessful();

        $this->assertEqualsCanonicalizing(['one', 'two'], JobPosting::pluck('external_id')->all());
    }

    public function test_sync_twice_does_not_duplicate_and_prunes_old_postings()
    {
        $this->fakeFeeds();
        $old = JobPosting::create([
            'source' => 'remoteok',
            'external_id' => 'gone',
            'title' => 'Frontend Developer',
            'url' => 'https://remoteok.com/remote-jobs/gone',
            'published_at' => now()->subDays(45),
        ]);

        $this->artisan('jobs:sync')->assertSuccessful();
        $count = JobPosting::count();
        $this->artisan('jobs:sync')->assertSuccessful();

        $this->assertSame($count, JobPosting::count());
        $this->assertModelMissing($old);
    }

    public function test_sync_survives_a_failing_feed()
    {
        Http::fake([
            'www.getonbrd.com/*' => Http::response('down', 500),
            'remoteok.com/*' => Http::response('not json', 200),
            'weworkremotely.com/*' => Http::response($this->rss(), 200),
        ]);

        $this->artisan('jobs:sync')->assertSuccessful();

        $this->assertSame(['weworkremotely'], JobPosting::pluck('source')->unique()->all());
    }

    public function test_career_page_shows_its_postings()
    {
        $this->fakeFeeds();
        $this->artisan('jobs:sync');

        $this->get('/carreras/frontend-developer')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('career.job_postings', 2)
            ->where('career.job_postings.0.source_label', 'Get on Board')
        );
    }

    private function fakeFeeds(): void
    {
        Http::fake([
            'www.getonbrd.com/*' => Http::response(['data' => [
                [
                    'id' => 'frontend-jr-1',
                    'attributes' => [
                        'title' => 'Frontend Developer Jr',
                        'remote' => false,
                        'countries' => ['Argentina'],
                        'published_at' => now()->timestamp,
                        'company' => ['data' => ['attributes' => ['name' => 'Empresa SA']]],
                    ],
                    'links' => ['public_url' => 'https://www.getonbrd.com/jobs/frontend-jr-1'],
                ],
                [
                    'id' => 'chef-1',
                    'attributes' => ['title' => 'Chef de cocina', 'published_at' => now()->timestamp],
                    'links' => ['public_url' => 'https://www.getonbrd.com/jobs/chef-1'],
                ],
            ]]),
            'remoteok.com/*' => Http::response([
                ['legal' => 'terms'],
                [
                    'id' => '10',
                    'position' => 'Senior Frontend Developer',
                    'company' => 'Remote Co',
                    'url' => 'https://remoteok.com/remote-jobs/10',
                    'location' => 'Worldwide',
                    'epoch' => now()->subDay()->timestamp,
                ],
                [
                    'id' => '11',
                    'position' => 'Frontend Developer (old)',
                    'url' => 'https://remoteok.com/remote-jobs/11',
                    'epoch' => now()->subDays(60)->timestamp,
                ],
                ['id' => '12', 'position' => 'Frontend Developer', 'url' => 'javascript:alert(1)', 'epoch' => now()->timestamp],
            ]),
            'weworkremotely.com/*' => Http::response($this->rss(), 200),
        ]);
    }

    private function rss(): string
    {
        $date = now()->subDays(2)->toRssString();

        return <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <rss version="2.0"><channel>
                <item>
                    <title>Acme: React Developer</title>
                    <region>Anywhere in the World</region>
                    <pubDate>{$date}</pubDate>
                    <guid>https://weworkremotely.com/remote-jobs/acme-react-developer</guid>
                    <link>https://weworkremotely.com/remote-jobs/acme-react-developer?utm_source=rss</link>
                </item>
            </channel></rss>
            XML;
    }
}
