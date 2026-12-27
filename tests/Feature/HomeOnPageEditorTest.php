<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Book;
use App\Models\User;
use App\Support\BookEditionForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeOnPageEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_can_be_edited_and_live_parts_stay_live(): void
    {
        $book = Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now()]);
        BookEditionForm::save($book, ['_price' => '1998', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        $admin = User::create(['name' => 'A', 'email' => 'a@t.local', 'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN]);
        $url = '/'.config('app.admin_path').'/homepage/edit-on-page';

        $this->get($url)->assertForbidden();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('data-ve-region', false);

        // What the browser sends: edited heading, emptied live blocks.
        $this->actingAs($admin)->postJson($url, ['html' =>
            '<div id="book-popup" data-ve-keep="popup"></div>'
            .'<aside class="hero-book-overlay" data-ve-if="book"><p class="hero-book-overlay-edition" data-ve-keep="hbprice"></p><a href="/books/tac-book">Order now</a></aside>'
            .'<h2>Prepare smarter</h2>',
        ])->assertOk();
        auth()->logout();

        BookEditionForm::save($book->fresh(), ['_price' => '1499', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        $this->get('/')->assertOk()->assertSee('Prepare smarter')->assertSee('Order now')
            ->assertSee('1,499')->assertSee('book-popup', false);

        // Popup switched off in settings: its block disappears from the edited page too.
        AppSetting::set('book_popup_enabled', '0');
        $this->get('/')->assertOk()->assertDontSee('id="book-popup"', false);

        // No featured book any more: the book box goes away instead of linking nowhere.
        $book->update(['status' => Book::STATUS_DRAFT]);
        $this->get('/')->assertOk()->assertDontSee('Order now');
    }
}
