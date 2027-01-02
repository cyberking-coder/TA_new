<?php

namespace Tests\Feature;

use App\Filament\Resources\Books\Pages\EditBook;
use App\Models\Book;
use App\Models\User;
use App\Support\BookEditionForm;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BookSaveResilienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failing_pdf_step_does_not_block_saving_and_says_why(): void
    {
        // Like the live server (R2): storage errors are raised, not ignored.
        Storage::fake('public', ['throw' => true]);
        $b = Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now(), 'description' => '<p>x</p>']);
        BookEditionForm::save($b, ['_price' => '1998', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        $this->actingAs(User::create(['name' => 'A', 'email' => 'a@t.local', 'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN]));

        $page = Livewire::test(EditBook::class, ['record' => $b->id])
            ->fillForm(['title' => 'TAC Book v2', '_price' => '1499'])
            ->set('data._pdf_upload', ['missing' => 'pdfs/not-there.pdf']) // file can't be read
            ->call('save');

        $page->assertHasNoFormErrors();
        $this->assertSame('TAC Book v2', $b->fresh()->title);           // main changes kept
        $this->assertSame(149900, $b->fresh()->defaultEdition()->price_paise); // price kept
        Notification::assertNotified('Book saved, but the book PDF could not be saved');
    }
}
