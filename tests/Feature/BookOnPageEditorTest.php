<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use App\Support\BookEditionForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookOnPageEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_edited_book_page_keeps_live_price_and_hides_removed_sections(): void
    {
        $book = Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now()]);
        BookEditionForm::save($book, ['_price' => '1499', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        $admin = User::create(['name' => 'A', 'email' => 'a@t.local', 'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN]);
        $url = '/'.config('app.admin_path').'/books/'.$book->id.'/edit-on-page';

        $this->get($url)->assertForbidden();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('data-ve-region', false);

        // The browser sends the edited page: new eyebrow text, "What you get" removed, price block emptied.
        $this->actingAs($admin)->postJson($url, ['html' =>
            '<p class="bk-eyebrow">Best seller</p><div data-ve-keep="buy">old ₹1</div><script>x</script>',
        ])->assertOk();

        BookEditionForm::save($book->fresh(), ['_price' => '1299', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        $this->get('/books/tac-book')->assertOk()
            ->assertSee('Best seller')->assertDontSee('What you get')
            ->assertSee('1,299')->assertDontSee('old ₹1', false);

        $this->actingAs($admin)->postJson($url.'/reset')->assertOk();
        $this->get('/books/tac-book')->assertSee('What you get');
    }
}
