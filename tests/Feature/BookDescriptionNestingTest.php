<?php

namespace Tests\Feature;

use App\Filament\Resources\Books\Pages\EditBook;
use App\Models\Book;
use App\Models\User;
use App\Support\BookEditionForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The description editor sends nested blocks (list → item → paragraph → text).
 * Livewire's default limit of 10 levels refused them ("Error while loading page").
 */
class BookDescriptionNestingTest extends TestCase
{
    use RefreshDatabase;

    public function test_deeply_nested_description_can_be_edited_and_saved(): void
    {
        $b = Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now(),
            'description' => '<ul><li><p>Level one</p><ul><li><p>Level two</p><ul><li><p>Level three</p></li></ul></li></ul></li></ul>']);
        BookEditionForm::save($b, ['_price' => '1998', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        $this->actingAs(User::create(['name' => 'A', 'email' => 'a@t.local', 'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN]));

        // The exact kind of path from the live error log (12 levels deep).
        Livewire::test(EditBook::class, ['record' => $b->id])
            ->set('data.description.content.17.content.2.content.0.content.0.text', 'x')
            ->assertOk();
    }
}
