<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookShortInfoCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_book_pages_lose_the_short_info_boxes_but_keep_the_rest(): void
    {
        $saved = '<section class="frame bk-hero"><div class="bk-info"><h1 class="bk-title">My edited title</h1>'
            .'<p class="bk-summary">Short summary</p><ul class="bk-trust"><li>Secure payment</li></ul></div></section>'
            .'<section class="bk-band" data-ve-box><div class="frame"><h2>What you get</h2><div class="bk-features"><div class="bk-feature">Printed book</div></div></div></section>'
            .'<section class="frame bk-split"><div class="bk-about"><h2>About this book</h2><div data-ve-keep="description"></div>'
            .'<h3 class="bk-h3">Why candidates choose it</h3><ul class="bk-why"><li>Written for TA</li></ul></div>'
            .'<aside class="bk-details"><h2>Book details</h2><dl data-ve-keep="specs"></dl><div data-ve-keep="buyernote"></div></aside></section>'
            .'<section class="bk-band bk-reviews" id="reviews"><h2>Reader reviews</h2></section>';
        $book = Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now()]);
        $book->forceFill(['designed_html' => $saved])->save();

        (require database_path('migrations/2027_01_05_000000_remove_short_info_boxes_from_saved_book_pages.php'))->up();

        $html = $book->fresh()->designed_html;
        foreach (['Short summary', 'Secure payment', 'What you get', 'Printed book', 'Why candidates', 'Book details', 'data-ve-keep="specs"'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }
        foreach (['My edited title', 'About this book', 'data-ve-keep="description"', 'Reader reviews'] as $kept) {
            $this->assertStringContainsString($kept, $html);
        }
        // "Already bought it?" note moved under the description.
        $this->assertMatchesRegularExpression('/data-ve-keep="description"><\/div><div data-ve-keep="buyernote">/', $html);
    }
}
