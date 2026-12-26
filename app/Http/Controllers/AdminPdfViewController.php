<?php

namespace App\Http\Controllers;

use App\Models\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Lets a signed-in admin open any uploaded PDF (private ones included) to check it.
class AdminPdfViewController extends Controller
{
    public function __invoke(Request $request, int $id)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPanel(Filament::getPanel('admin')), 403);

        $pdf = Pdf::query()->findOrFail($id);
        foreach (['private', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($pdf->path)) {
                return Storage::disk($disk)->response($pdf->path, ($pdf->download_label ?: $pdf->title).'.pdf', [
                    'Content-Type' => 'application/pdf',
                    'Cache-Control' => 'no-store, private',
                    'X-Robots-Tag' => 'noindex',
                ]);
            }
        }
        abort(404, 'file missing');
    }
}
