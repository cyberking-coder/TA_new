<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Support\BookEditionForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookSecurePaymentBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_box_shows_under_buy_now_and_is_added_to_saved_pages(): void
    {
        $book = Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now()]);
        BookEditionForm::save($book, ['_price' => '1998', '_edition_name' => '2026', '_stock_state' => 'in_stock']);

        $html = $this->get('/books/tac-book')->assertOk()->assertSee('100% Secure Payment Gateway')->getContent();
        $this->assertTrue(strpos($html, 'data-bk-main-cta') < strpos($html, 'bk-secure'), 'box sits below Buy now');
        $this->assertStringContainsString('class="bk-secure" data-ve-box', $html); // movable in the editor

        // A page saved with "Edit page content" before the box existed.
        $book->forceFill(['designed_html' => '<div class="bk-buybox" data-ve-legacy-keep="buy"><span data-ve-keep="price"></span>'
            .'<a href="/checkout/tac-book" class="bk-btn bk-btn--primary" data-bk-main-cta>Order now</a></div><p>My edit</p>'])->save();
        (require database_path('migrations/2027_01_06_000000_add_secure_payment_box_to_saved_book_pages.php'))->up();
        (require database_path('migrations/2027_01_06_000000_add_secure_payment_box_to_saved_book_pages.php'))->up(); // runs once only

        $saved = $book->fresh()->designed_html;
        $this->assertSame(1, substr_count($saved, 'bk-secure"'));
        $this->get('/books/tac-book')->assertSee('Order now')->assertSee('My edit')->assertSee('100% Secure Payment Gateway');
    }
}
