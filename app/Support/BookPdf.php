<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Pdf;
use App\Models\StudyMaterial;
use Illuminate\Support\Facades\Storage;

// The book's own PDF: stored as a Pdf row; for buyers it is published in Study Material.
class BookPdf
{
    public const ACCESS_BUYERS = 'buyers';
    public const ACCESS_PUBLIC = 'public';

    public static function sync(Book $book, mixed $upload): void
    {
        if (is_array($upload)) {
            $upload = reset($upload) ?: null;
        }
        $access = $book->pdf_access === self::ACCESS_PUBLIC ? self::ACCESS_PUBLIC : self::ACCESS_BUYERS;
        $disk = $access === self::ACCESS_PUBLIC ? Pdf::DISK_PUBLIC : Pdf::DISK_PRIVATE;

        $pdf = $book->pdf;
        if (filled($upload) && $pdf && $pdf->path !== $upload) {
            self::deleteFile($pdf->path); // replaced: remove the old file
        }
        if (filled($upload)) {
            $attrs = [
                'title'          => $book->title.' (PDF)',
                'download_label' => $book->title,
                'path'           => $upload,
                'disk'           => $disk,
                'category'       => Pdf::CATEGORY_BOOK,
                'mime'           => 'application/pdf',
                'size_bytes'     => (int) (Storage::disk('public')->size($upload) ?: 0),
                'uploaded_by'    => auth()->id(),
            ];
            $pdf ? $pdf->update($attrs) : ($pdf = Pdf::create($attrs));
            $book->forceFill(['pdf_id' => $pdf->id])->saveQuietly();
        } elseif ($pdf && $pdf->disk !== $disk) {
            $pdf->update(['disk' => $disk]);
        }

        // Buyers-only copy lives in Study Material, locked to this book's edition.
        $material = StudyMaterial::query()->where('slug', 'book-'.$book->id)->first();
        if ($pdf && $access === self::ACCESS_BUYERS) {
            $data = [
                'title'           => $book->title.' — full book (PDF)',
                'description'     => 'The complete book as a PDF, for buyers of '.$book->title.'.',
                'pdf_id'          => $pdf->id,
                'book_edition_id' => $book->defaultEdition()?->id,
                'status'          => StudyMaterial::STATUS_PUBLISHED,
                'published_at'    => $material?->published_at ?? now(),
            ];
            $material ? $material->update($data) : StudyMaterial::create(['slug' => 'book-'.$book->id] + $data);
        } elseif ($material) {
            $material->update(['status' => StudyMaterial::STATUS_DRAFT, 'published_at' => null]);
        }
    }

    private static function deleteFile(string $path): void
    {
        foreach (['public', 'private'] as $d) {
            if (Storage::disk($d)->exists($path)) {
                Storage::disk($d)->delete($path);
            }
        }
    }
}
