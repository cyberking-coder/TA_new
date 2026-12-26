<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        $this->book = Book::create([
            'slug' => 'tac-examination-book',
            'title' => 'TAC Book',
            'status' => Book::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function test_get_form_renders(): void
    {
        $this->get('/books/tac-examination-book/review')
            ->assertStatus(200)
            ->assertSee('Write a review');
    }

    public function test_submits_as_pending_with_valid_challenge(): void
    {
        $this->get('/books/tac-examination-book/review');
        $challenge = session('review_challenge_answer');
        $this->assertNotNull($challenge);

        $this->post('/books/tac-examination-book/review', [
            'author_name' => 'Sita Candidate',
            'city' => 'Pune',
            'district' => 'Pune',
            'state' => 'Maharashtra',
            'rating' => 5,
            'body' => 'Really useful book for TAC prep. Lots of practice questions.',
            'challenge_answer' => $challenge,
            'website' => '',
        ])->assertRedirect('/books/tac-examination-book/review/thanks');

        $this->assertSame(1, Review::count());
        $this->assertSame(Review::STATE_PENDING, Review::first()->moderation_state);
        $this->assertSame('Pune, Maharashtra', Review::first()->locationLabel());
    }

    public function test_city_district_and_state_are_required(): void
    {
        $this->get('/books/tac-examination-book/review');
        $challenge = session('review_challenge_answer');

        $this->post('/books/tac-examination-book/review', [
            'author_name' => 'No Place',
            'rating' => 5,
            'body' => 'Useful book for preparation with good practice sets.',
            'state' => 'Atlantis',
            'challenge_answer' => $challenge,
            'website' => '',
        ])->assertSessionHasErrors(['city', 'district', 'state']);

        $this->assertSame(0, Review::count());
    }

    private function postPlace(array $place): \Illuminate\Testing\TestResponse
    {
        $this->get('/books/tac-examination-book/review');

        return $this->post('/books/tac-examination-book/review', $place + [
            'author_name' => 'Place Test',
            'rating' => 4,
            'body' => 'Useful book for preparation with good practice sets.',
            'challenge_answer' => session('review_challenge_answer'),
            'website' => '',
        ]);
    }

    public function test_district_must_belong_to_state_and_city_to_district(): void
    {
        // Pune is a Maharashtra district, not a Haryana one.
        $this->postPlace(['state' => 'Haryana', 'district' => 'Pune', 'city' => 'Pune'])
            ->assertSessionHasErrors(['district', 'city']);
        // Hansi is in Hisar district, not Rohtak.
        $this->postPlace(['state' => 'Haryana', 'district' => 'Rohtak', 'city' => 'Hansi'])
            ->assertSessionHasErrors(['city'])->assertSessionDoesntHaveErrors(['district']);

        $this->assertSame(0, Review::count());
    }

    public function test_listed_town_and_typed_other_town_are_saved(): void
    {
        $this->postPlace(['state' => 'Haryana', 'district' => 'Hisar', 'city' => 'Hansi'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Hansi, Hisar, Haryana', Review::latest('id')->first()->locationLabel());

        $this->postPlace(['state' => 'Haryana', 'district' => 'Hisar', 'city' => \App\Support\IndiaLocations::OTHER])
            ->assertSessionHasErrors(['city_other']);
    }

    public function test_locations_data_endpoint_lists_districts_and_towns(): void
    {
        $res = $this->get('/data/india-locations.json')->assertOk();
        $json = json_decode(file_get_contents($res->baseResponse->getFile()->getPathname()), true);
        $this->assertCount(36, $json);
        $this->assertContains('Hansi', $json['Haryana']['Hisar']);
        $this->assertContains('Pune', $json['Maharashtra']['Pune']);
    }

    public function test_approved_review_shows_city_district_and_state(): void
    {
        Review::create([
            'book_id' => $this->book->id,
            'author_name' => 'Ravi Kumar',
            'city' => 'Hisar', 'district' => 'Hisar District', 'state' => 'Haryana',
            'rating' => 5,
            'body' => 'Excellent book, cleared the written exam on first attempt.',
            'moderation_state' => Review::STATE_APPROVED,
        ]);

        $this->get('/books/tac-examination-book')
            ->assertStatus(200)
            ->assertSee('Ravi Kumar')
            ->assertSee('Hisar, Hisar District, Haryana');
    }

    public function test_honeypot_blocks_bot_filling_website_field(): void
    {
        $this->get('/books/tac-examination-book/review');
        $challenge = session('review_challenge_answer');

        $this->post('/books/tac-examination-book/review', [
            'author_name' => 'Spam Bot',
            'city' => 'Pune',
            'district' => 'Pune',
            'state' => 'Maharashtra',
            'rating' => 5,
            'body' => 'http://buy-cheap-pills.example free viagra buy here now today only',
            'challenge_answer' => $challenge,
            'website' => 'https://evil.example',
        ])->assertSessionHasErrors('website');

        $this->assertSame(0, Review::count());
    }

    public function test_wrong_challenge_answer_is_refused(): void
    {
        $this->get('/books/tac-examination-book/review');
        $correct = session('review_challenge_answer');

        $this->post('/books/tac-examination-book/review', [
            'author_name' => 'Ada',
            'city' => 'Pune',
            'district' => 'Pune',
            'state' => 'Maharashtra',
            'rating' => 4,
            'body' => 'Good book. Pages are clean and the layout is readable overall.',
            'challenge_answer' => (int) $correct + 1,
            'website' => '',
        ])->assertSessionHasErrors('challenge_answer');

        $this->assertSame(0, Review::count());
    }

    public function test_pending_review_not_shown_on_public_book_page(): void
    {
        Review::create([
            'book_id' => $this->book->id,
            'author_name' => 'PendingPerson',
            'rating' => 5,
            'body' => 'This is a pending review nobody should see yet.',
            'moderation_state' => Review::STATE_PENDING,
        ]);

        $this->get('/books/tac-examination-book')
            ->assertStatus(200)
            ->assertDontSee('PendingPerson');
    }
}
