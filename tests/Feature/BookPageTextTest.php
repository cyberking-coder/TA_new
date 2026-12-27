<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookPageTextTest extends TestCase
{
    use RefreshDatabase;

    private function book(array $extra = []): Book
    {
        return Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now()] + $extra);
    }

    public function test_book_page_uses_defaults_then_admin_text(): void
    {
        $book = $this->book();
        $this->get('/books/tac-book')->assertOk()->assertSee('Solved previous papers')->assertSee('Paperback');

        $book->update(['page_content' => [
            'included' => [['title' => 'Mock tests', 'body' => 'Ten full papers.']],
            'why' => [['title' => 'Used by toppers', 'body' => 'Trusted.']],
            'format' => 'Hardcover', 'language' => 'Hindi',
        ]]);
        $this->get('/books/tac-book')->assertOk()
            ->assertSee('Mock tests')->assertSee('Used by toppers')->assertSee('Hardcover')->assertSee('Hindi')
            ->assertDontSee('Solved previous papers');
    }

    public function test_reviews_without_stars_show_and_do_not_count_in_average(): void
    {
        $book = $this->book();
        Review::create(['book_id' => $book->id, 'author_name' => 'Starred', 'rating' => 4, 'body' => 'Good book overall really.', 'moderation_state' => 'approved']);
        Review::create(['book_id' => $book->id, 'author_name' => 'NoStars', 'rating' => null, 'body' => 'Helpful for the written exam.', 'moderation_state' => 'approved']);

        $this->get('/books/tac-book')->assertOk()
            ->assertSee('NoStars')->assertSee('4.0')->assertDontSee('Based on 1 rating')->assertDontSee('(2 reviews)');
    }
}
