<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function callbackAs(array $attributes = []): TestResponse
    {
        $raw = [
            'sub' => 'google-1',
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'email_verified' => true,
            ...$attributes,
        ];

        Socialite::fake('google', (new GoogleUser)->setRaw($raw)->map([
            'id' => $raw['sub'],
            'name' => $raw['name'],
            'email' => $raw['email'],
        ]));

        return $this->get('/auth/google/callback?code=abc');
    }

    public function test_redirect_sends_the_person_to_google()
    {
        config(['services.google.client_id' => 'client-id', 'services.google.client_secret' => 'secret']);

        $location = $this->get('/auth/google')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString(urlencode(url('/auth/google/callback')), $location);
    }

    public function test_new_person_gets_a_verified_account_without_password()
    {
        $this->callbackAs(['email' => 'Ana@Example.com'])->assertRedirect(route('dashboard', absolute: false));

        $user = User::firstWhere('email', 'ana@example.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-1', $user->google_id);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_returning_person_is_matched_by_google_id()
    {
        $user = User::factory()->create(['email' => 'otro@example.com']);
        $user->forceFill(['google_id' => 'google-1'])->save();

        $this->callbackAs();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public function test_verified_account_is_linked_and_keeps_its_password()
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->callbackAs();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-1', $user->fresh()->google_id);
        $this->assertNotNull($user->fresh()->password);
    }

    public function test_linking_an_unverified_account_revokes_previous_access()
    {
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com']);
        $oldToken = $user->remember_token;
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->callbackAs();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->password);
        $this->assertNotSame($oldToken, $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
    }

    public function test_unverified_google_email_is_rejected()
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->callbackAs(['email_verified' => false])->assertRedirect(route('login'))->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_account_linked_to_another_google_id_is_not_taken_over()
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $user->forceFill(['google_id' => 'google-2'])->save();

        $this->callbackAs()->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertSame('google-2', $user->fresh()->google_id);
    }

    public function test_cancelled_or_forged_callbacks_return_to_login()
    {
        config(['services.google.client_id' => 'client-id', 'services.google.client_secret' => 'secret']);

        $this->get('/auth/google/callback?error=access_denied')->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->get('/auth/google/callback?code=abc&state=forged')->assertRedirect(route('login'))->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_account_without_password_cannot_use_password_login()
    {
        User::factory()->create(['email' => 'ana@example.com', 'password' => null]);

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_account_without_password_can_set_one()
    {
        $user = User::factory()->create(['password' => null]);

        $this->actingAs($user)
            ->put('/settings/password', ['password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->password);
    }

    public function test_account_without_password_can_be_deleted()
    {
        $user = User::factory()->create(['password' => null]);

        $this->actingAs($user)->delete('/settings/profile')->assertRedirect('/');

        $this->assertNull($user->fresh());
    }
}
