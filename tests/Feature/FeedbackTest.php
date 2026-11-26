<?php

namespace Tests\Feature;

use App\Enums\FeedbackStatus;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'type' => 'content',
            'message' => 'El paso 3 de la ruta de QA tiene un link roto.',
            'page_url' => '/carreras/qa-manual',
            'subject_type' => 'career',
            'subject_id' => 1,
            'subject_label' => 'QA Manual Tester',
            ...$overrides,
        ];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_guest_can_send_feedback_with_optional_email()
    {
        $this->post('/feedback', $this->payload(['email' => 'ana@example.com']))->assertSessionHasNoErrors();

        $feedback = Feedback::sole();
        $this->assertSame('ana@example.com', $feedback->email);
        $this->assertNull($feedback->user_id);
        $this->assertSame(FeedbackStatus::New, $feedback->fresh()->status);
        $this->assertSame('QA Manual Tester', $feedback->subject_label);
    }

    public function test_logged_in_feedback_is_linked_to_the_user_and_ignores_email()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/feedback', $this->payload(['email' => 'otro@example.com']));

        $this->assertSame($user->id, Feedback::sole()->user_id);
        $this->assertNull(Feedback::sole()->email);
    }

    public function test_message_must_be_meaningful()
    {
        $this->post('/feedback', $this->payload(['message' => 'ok']))->assertSessionHasErrors('message');
        $this->post('/feedback', $this->payload(['type' => 'spam']))->assertSessionHasErrors('type');
        $this->assertSame(0, Feedback::count());
    }

    public function test_bots_filling_the_honeypot_are_rejected()
    {
        $this->post('/feedback', $this->payload(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
        $this->assertSame(0, Feedback::count());
    }

    public function test_only_internal_page_urls_are_accepted()
    {
        $this->post('/feedback', $this->payload(['page_url' => 'https://evil.example/login']))->assertSessionHasErrors('page_url');
        $this->post('/feedback', $this->payload(['page_url' => '//evil.example']))->assertSessionHasErrors('page_url');
        $this->assertSame(0, Feedback::count());
    }

    public function test_feedback_is_rate_limited()
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/feedback', $this->payload())->assertStatus(302);
        }

        $this->post('/feedback', $this->payload())->assertStatus(429);
    }

    public function test_admin_can_list_filter_and_resolve_feedback()
    {
        $this->post('/feedback', $this->payload());
        $this->post('/feedback', $this->payload(['type' => 'bug', 'message' => 'No me carga el test en el celular.']));
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.feedback.index', ['type' => 'bug']))->assertInertia(fn (Assert $page) => $page
            ->component('admin/feedback/index')
            ->has('feedback.data', 1)
            ->where('feedback.data.0.type', 'bug')
        );

        $this->actingAs($admin)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('adminCounts.newFeedback', 2));

        $bug = Feedback::where('type', 'bug')->sole();
        $this->actingAs($admin)->patch(route('admin.feedback.update', $bug), ['status' => 'resolved'])->assertRedirect();
        $this->assertSame(FeedbackStatus::Resolved, $bug->fresh()->status);

        $this->actingAs($admin)->delete(route('admin.feedback.destroy', $bug))->assertRedirect();
        $this->assertSame(1, Feedback::count());
    }

    public function test_non_admins_cannot_see_the_inbox_or_the_count()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.feedback.index'))->assertForbidden();
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('adminCounts', null));
    }
}
