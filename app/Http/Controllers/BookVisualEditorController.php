<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Books\BookResource;
use App\Models\Book;
use App\Support\VisualPage;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

// "Edit page content" for the book page: the admin sees the real page, clicks any text and
// types. Price, stock, cover, Buy box, Book details and reviews stay live (data-ve-keep).
class BookVisualEditorController extends Controller
{
    private function book(Request $request, int $id): Book
    {
        abort_unless($request->user()?->canAccessPanel(Filament::getPanel('admin')), 403);

        return Book::query()->findOrFail($id);
    }

    public function show(Request $request, int $id)
    {
        $book = $this->book($request, $id);
        $html = BookController::renderPage($book, forEditor: true);

        $config = json_encode(\App\Support\VisualPage::editorExtras() + [
            'saveUrl'  => route('admin.books.visual.save', $book->id),
            'resetUrl' => route('admin.books.visual.reset', $book->id),
            'backUrl'  => BookResource::getUrl('edit', ['record' => $book->id]),
            'liveUrl'  => route('books.show', $book->slug),
            'title'    => $book->title,
            'edited'   => filled($book->designed_html),
            'mode'     => 'design',
            'csrf'     => csrf_token(),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $v = @filemtime(public_path('js/visual-editor.js')) ?: 1;
        $inject = '<link rel="stylesheet" href="'.asset('css/visual-editor.css').'?v='.$v.'">'
            .'<script>window.VE_CONFIG='.$config.';</script>'
            .'<script src="'.asset('js/visual-editor.js').'?v='.$v.'" defer></script>';
        $html = str_ireplace('</body>', $inject.'</body>', $html);

        return response($html)->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }

    public function save(Request $request, int $id)
    {
        $book = $this->book($request, $id);
        $data = $request->validate(['html' => ['required', 'string', 'max:600000']]);
        $book->forceFill(['designed_html' => VisualPage::sanitize($data['html'])])->save();

        return response()->json(['ok' => true]);
    }

    public function reset(Request $request, int $id)
    {
        $book = $this->book($request, $id);
        $book->forceFill(['designed_html' => null])->save();

        return response()->json(['ok' => true]);
    }
}
