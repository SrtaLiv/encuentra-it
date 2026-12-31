<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\JobPosting;
use App\Models\Resource;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JobPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->posting('Frontend Developer', 'getonbrd', 'frontend-developer', false);
        $this->posting('React Trainee', 'remoteok', 'frontend-developer', true);
        $this->posting('QA Tester', 'getonbrd', 'qa-manual', false);
    }

    public function test_page_lists_postings_with_junior_first_and_boards_apart()
    {
        $this->get('/empleos')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('jobs/index')
            ->has('postings.data', 3)
            ->where('postings.data.0.title', 'React Trainee')
            ->has('boards', Resource::where('type', 'job_board')->count())
        );
    }

    public function test_each_tab_has_its_own_url()
    {
        $this->get('/empleos')->assertInertia(fn (Assert $page) => $page->where('tab', 'avisos')->where('postingsCount', 3));
        $this->get('/empleos/empresas')->assertInertia(fn (Assert $page) => $page->where('tab', 'empresas'));
        $this->get('/empleos/plataformas')->assertInertia(fn (Assert $page) => $page->where('tab', 'plataformas'));
        $this->get('/empleos/nope')->assertNotFound();
    }

    public function test_postings_can_be_filtered()
    {
        $this->assertSame(2, $this->total('carrera=frontend-developer'));
        $this->assertSame(1, $this->total('carrera=frontend-developer&plataforma=getonbrd'));
        $this->assertSame(1, $this->total('junior=1'));
        $this->assertSame(1, $this->total('q=qa'));
        $this->assertSame(0, $this->total('carrera=nope'));
    }

    public function test_invalid_filters_do_not_crash()
    {
        $this->get('/empleos?plataforma=linkedin&q[]=x')->assertRedirect();
    }

    public function test_job_boards_are_not_listed_as_learning_resources()
    {
        $this->get('/recursos?q=LinkedIn Empleos')->assertInertia(fn (Assert $page) => $page->has('resources.data', 0));
    }

    public function test_extra_job_titles_are_added_after_the_current_ones_and_only_once()
    {
        $career = Career::where('slug', 'qa-manual')->first();
        $career->update(['job_titles' => ['Mi puesto', 'analista qa']]);
        $migration = require database_path('migrations/2026_12_31_000002_add_more_job_titles_to_careers.php');

        $migration->up();
        $migration->up();

        $titles = $career->refresh()->job_titles;
        $this->assertSame(['Mi puesto', 'analista qa', 'QA Manual'], array_slice($titles, 0, 3));
        $this->assertSame($titles, array_values(array_unique($titles)));
    }

    private function total(string $query): int
    {
        return $this->get("/empleos?{$query}")->assertOk()->viewData('page')['props']['postings']['total'];
    }

    private function posting(string $title, string $source, string $career, bool $isJunior): void
    {
        $posting = JobPosting::create([
            'source' => $source,
            'external_id' => $title,
            'title' => $title,
            'url' => 'https://example.com/job',
            'is_junior' => $isJunior,
            'published_at' => now()->subDays($isJunior ? 5 : 1),
        ]);

        $posting->careers()->attach(Career::where('slug', $career)->value('id'));
    }
}
