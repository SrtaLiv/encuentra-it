<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_include_security_headers()
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_registration_is_rate_limited()
    {
        foreach (range(1, 6) as $attempt) {
            $this->post('/register', ['name' => '', 'email' => "spam{$attempt}@example.com"])->assertStatus(302);
        }

        $this->post('/register', ['name' => '', 'email' => 'spam7@example.com'])->assertStatus(429);
    }

    public function test_password_reset_requests_are_rate_limited()
    {
        foreach (range(1, 6) as $attempt) {
            $this->post('/forgot-password', ['email' => "nadie{$attempt}@example.com"])->assertStatus(302);
        }

        $this->post('/forgot-password', ['email' => 'nadie7@example.com'])->assertStatus(429);
    }
}
