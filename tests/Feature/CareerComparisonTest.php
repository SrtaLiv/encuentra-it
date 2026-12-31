<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\JobPosting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CareerComparisonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_page_loads_without_careers()
    {
        $this->get('/comparar')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('careers/compare')
            ->has('careers', 0)
            ->has('options', Career::published()->count())
        );
    }

    public function test_careers_keep_the_requested_order_and_bring_their_data()
    {
        $career = Career::where('slug', 'qa-manual')->first();

        foreach (range(1, 4) as $day) {
            $career->jobPostings()->attach(JobPosting::create([
                'source' => 'getonbrd',
                'external_id' => "qa-{$day}",
                'title' => "QA {$day}",
                'url' => "https://www.getonbrd.com/jobs/qa-{$day}",
                'published_at' => now()->subDays($day),
            ]));
        }

        $this->get('/comparar?carreras=qa-manual,frontend-developer')->assertInertia(fn (Assert $page) => $page
            ->has('careers', 2)
            ->where('careers.0.slug', 'qa-manual')
            ->where('careers.0.job_postings_count', 4)
            ->has('careers.0.job_postings', 3)
            ->where('careers.0.job_postings.0.title', 'QA 1')
            ->has('careers.0.steps.0')
            ->where('careers.1.slug', 'frontend-developer')
            ->where('careers.1.job_postings_count', 0)
        );
    }

    public function test_repeated_unknown_unpublished_and_extra_careers_are_ignored()
    {
        Career::where('slug', 'pentester')->update(['is_published' => false]);

        $this->get('/comparar?carreras=nope,pentester,qa-manual,qa-manual,frontend-developer,backend-developer,devops-engineer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('careers', 3)
                ->where('careers.2.slug', 'backend-developer')
            );
    }

    public function test_invalid_input_does_not_crash()
    {
        $this->get('/comparar?carreras[]=qa-manual')->assertRedirect();
    }
}
