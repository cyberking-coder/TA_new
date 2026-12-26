<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\VisualPage;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

// "Edit on page": the admin sees the real page, clicks any text and types.
class VisualEditorController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->canAccessPanel(Filament::getPanel('admin')), 403);
    }

    private function page(int $id): Page
    {
        $page = Page::query()->findOrFail($id);
        abort_unless(VisualPage::canEdit($page->slug), 404);

        return $page;
    }

    public function show(Request $request, int $id)
    {
        $this->authorizeAdmin($request);
        $page = $this->page($id);
        $page->content_source = 'designed';

        $html = PagesController::renderHtml($page, forEditor: true);

        $config = json_encode([
            'saveUrl'  => route('admin.pages.visual.save', $page->id),
            'resetUrl' => route('admin.pages.visual.reset', $page->id),
            'backUrl'  => \App\Filament\Resources\Pages\PageResource::getUrl('edit', ['record' => $page->id]),
            'liveUrl'  => url('/pages/'.$page->slug),
            'title'    => $page->title,
            'edited'   => filled($page->designed_html),
            'csrf'     => csrf_token(),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $v = @filemtime(public_path('js/visual-editor.js')) ?: 1;
        $inject = '<link rel="stylesheet" href="'.asset('css/visual-editor.css').'?v='.$v.'">'
            .'<script>window.VE_CONFIG='.$config.';</script>'
            .'<script src="'.asset('js/visual-editor.js').'?v='.$v.'" defer></script>';
        $html = str_ireplace('</body>', $inject.'</body>', $html);
        $html = str_ireplace('<meta name="robots"', '<meta name="x-robots-old"', $html);

        return response($html)->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }

    public function save(Request $request, int $id)
    {
        $this->authorizeAdmin($request);
        $page = $this->page($id);
        $data = $request->validate(['html' => ['required', 'string', 'max:600000']]);

        $page->forceFill([
            'designed_html'  => VisualPage::sanitize($data['html']),
            'content_source' => 'designed',
        ])->save();

        return response()->json(['ok' => true]);
    }

    public function reset(Request $request, int $id)
    {
        $this->authorizeAdmin($request);
        $page = $this->page($id);
        $page->forceFill(['designed_html' => null, 'content_source' => 'designed'])->save();

        return response()->json(['ok' => true]);
    }
}
