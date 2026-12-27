<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHoldTest extends TestCase
{
    use RefreshDatabase;

    public function test_hold_pauses_and_resume_restores_protections(): void
    {
        Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now()]);

        // Active: headers sent, math question shown, rate limit enforced.
        $this->get('/')->assertHeader('Content-Security-Policy');
        $this->get('/books/tac-book/review')->assertSee('challenge_answer', false);
        foreach (range(1, 3) as $i) $this->post('/alerts/otp/send', ['mobile' => '9876543210']);
        $this->post('/alerts/otp/send', ['mobile' => '9876543210'])->assertStatus(429);

        $this->artisan('security:hold on')->assertSuccessful();
        $this->get('/')->assertHeaderMissing('Content-Security-Policy');
        $this->get('/books/tac-book/review')->assertDontSee('challenge_answer', false);
        $this->assertNotSame(429, $this->post('/alerts/otp/send', ['mobile' => '9876543210'])->status());

        $this->artisan('security:hold off')->assertSuccessful();
        $this->get('/')->assertHeader('Content-Security-Policy');
        $this->get('/books/tac-book/review')->assertSee('challenge_answer', false);
        $this->post('/alerts/otp/send', ['mobile' => '9876543210'])->assertStatus(429);
    }
}
