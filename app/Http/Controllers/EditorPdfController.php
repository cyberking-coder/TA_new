<?php

namespace App\Http\Controllers;

use App\Models\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/** "Add PDF" in the on-page editor: upload a public PDF and get its link. */
class EditorPdfController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()?->canAccessPanel(Filament::getPanel('admin')), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            // Same checks as Admin → PDFs: real PDF content, max 25 MB.
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:25600'],
        ], ['file.max' => 'The PDF must be 25 MB or smaller.', 'file.mimes' => 'Please choose a PDF file.', 'file.mimetypes' => 'Please choose a PDF file.']);

        $file = $request->file('file');
        // A real PDF starts with "%PDF-"; reject renamed web pages and other files.
        $fh = fopen($file->getRealPath(), 'rb');
        $head = $fh ? (string) fread($fh, 5) : '';
        if ($fh) fclose($fh);
        if ($head !== '%PDF-') {
            return response()->json(['message' => 'Please choose a PDF file.', 'errors' => ['file' => ['Please choose a PDF file.']]], 422);
        }
        $path = $file->store('pdfs', 'public');

        $pdf = Pdf::create([
            'title' => trim($data['title']),
            'disk' => Pdf::DISK_PUBLIC,
            'path' => $path,
            'size_bytes' => (int) $file->getSize(),
            'mime' => 'application/pdf',
            'category' => Pdf::CATEGORY_GENERAL,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json(['id' => $pdf->id, 'title' => $pdf->title, 'url' => '/pdfs/'.$pdf->id]);
    }
}
