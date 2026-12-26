<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookEdition;
use App\Models\Pdf;
use App\Models\StudyMaterial;
use App\Support\BookPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookPdfTest extends TestCase
{
    use RefreshDatabase;

    private function book(string $access): Book
    {
        $book = Book::create(['slug' => 'tac-examination-book', 'title' => 'TAC Book', 'status' => 'published', 'published_at' => now(), 'pdf_access' => $access]);
        BookEdition::create(['book_id' => $book->id, 'edition_name' => '2026', 'price_paise' => 149900, 'is_default' => true]);

        return $book;
    }

    public function test_buyers_only_pdf_goes_to_study_material_locked_to_the_edition(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        Storage::disk('public')->put('pdfs/book.pdf', '%PDF-1.4 test');
        $book = $this->book(BookPdf::ACCESS_BUYERS);

        BookPdf::sync($book, 'pdfs/book.pdf');

        $book->refresh();
        $this->assertSame(Pdf::DISK_PRIVATE, $book->pdf->disk);
        $m = StudyMaterial::where('slug', 'book-'.$book->id)->first();
        $this->assertSame(StudyMaterial::STATUS_PUBLISHED, $m->status);
        $this->assertSame($book->defaultEdition()->id, $m->book_edition_id);
        $this->get('/pdfs/'.$book->pdf_id)->assertForbidden();
        // The paid book is not left in the web-reachable public folder.
        Storage::disk('public')->assertMissing('pdfs/book.pdf');
        Storage::disk('private')->assertExists('pdfs/book.pdf');
        $this->get('/books/tac-examination-book')->assertOk()->assertDontSee('Read free sample');
    }

    public function test_public_pdf_shows_free_sample_button_and_is_not_in_study_material(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        Storage::disk('public')->put('pdfs/book.pdf', '%PDF-1.4 test');
        $book = $this->book(BookPdf::ACCESS_BUYERS);
        BookPdf::sync($book, 'pdfs/book.pdf');

        // Switch to public: Study Material copy is withdrawn, file becomes public.
        $book->update(['pdf_access' => BookPdf::ACCESS_PUBLIC]);
        BookPdf::sync($book->fresh(), null);

        $book->refresh();
        $this->assertSame(Pdf::DISK_PUBLIC, $book->pdf->disk);
        Storage::disk('public')->assertExists('pdfs/book.pdf');
        Storage::disk('private')->assertMissing('pdfs/book.pdf');
        $this->assertSame(StudyMaterial::STATUS_DRAFT, StudyMaterial::where('slug', 'book-'.$book->id)->value('status'));
        $this->get('/books/tac-examination-book')->assertOk()->assertSee('Read free sample');
    }
}
