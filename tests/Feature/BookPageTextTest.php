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

    public function test_book_page_shows_the_full_description_without_short_info_boxes(): void
    {
        $this->book(['description' => '<p>Title: TAC Examination</p><p>Pages: 636 pages</p>']);
        $this->get('/books/tac-book')->assertOk()
            ->assertSee('About this book')->assertSee('Pages: 636 pages')->assertSee('Buy now')
            ->assertDontSee('What you get')->assertDontSee('Why candidates choose it')
            ->assertDontSee('Book details')->assertDontSee('Secure payment')->assertDontSee('ready to dispatch');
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
