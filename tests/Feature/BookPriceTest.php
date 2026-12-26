<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Support\BookEditionForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_rupee_input_converts_to_exact_paise(): void
    {
        $this->assertSame(149900, BookEditionForm::paise('1499'));
        $this->assertSame(149950, BookEditionForm::paise('1,499.5'));
        $this->assertSame(19905, BookEditionForm::paise('₹199.05'));
        $this->assertNull(BookEditionForm::paise('abc'));
        $this->assertNull(BookEditionForm::paise('-5'));
        $this->assertSame('1499.50', BookEditionForm::rupees(149950));
    }

    public function test_saving_price_creates_then_updates_default_edition_and_shows_on_book_page(): void
    {
        $book = Book::create(['slug' => 'tac-examination-book', 'title' => 'TAC Book', 'status' => 'published', 'published_at' => now()]);

        BookEditionForm::save($book, ['_price' => '1499', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        $this->assertSame(149900, $book->defaultEdition()->price_paise);

        BookEditionForm::save($book, ['_price' => '1299', '_edition_name' => '2027', '_stock_state' => 'low_stock']);
        $this->assertSame(1, $book->editions()->count());
        $this->assertSame(129900, $book->defaultEdition()->price_paise);

        $this->get('/books/tac-examination-book')->assertOk()->assertSee('1,299')->assertSee('Low stock');
    }
}
