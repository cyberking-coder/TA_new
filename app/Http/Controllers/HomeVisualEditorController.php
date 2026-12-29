<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Pages\PageResource;
use App\Models\AppSetting;
use App\Support\VisualPage;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

// "Edit page content" for the homepage. Hero photos, the featured book's title/price/cover,
// the news ticker, the notice list and the popup stay live (data-ve-keep).
class HomeVisualEditorController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->canAccessPanel(Filament::getPanel('admin')), 403);
    }

    public function show(Request $request)
    {
        $this->authorizeAdmin($request);
        $html = HomeController::renderPage(forEditor: true);

        $config = json_encode(\App\Support\VisualPage::editorExtras() + [
            'saveUrl'  => route('admin.home.visual.save'),
            'resetUrl' => route('admin.home.visual.reset'),
            'backUrl'  => PageResource::getUrl('index'),
            'liveUrl'  => url('/'),
            'title'    => 'Homepage',
            'edited'   => filled(AppSetting::get(HomeController::DESIGN_KEY)),
            'mode'     => 'design',
            'csrf'     => csrf_token(),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $v = @filemtime(public_path('js/visual-editor.js')) ?: 1;
        $inject = '<link rel="stylesheet" href="'.asset('css/visual-editor.css').'?v='.$v.'">'
            .'<script>window.VE_CONFIG='.$config.';</script>'
            .'<script src="'.asset('js/visual-editor.js').'?v='.$v.'" defer></script>';
        // Keep the book popup closed while editing.
        $inject .= '<style>#book-popup{display:none !important}</style>';

        return response(str_ireplace('</body>', $inject.'</body>', $html))
            ->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }

    public function save(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['html' => ['required', 'string', 'max:600000']]);
        AppSetting::set(HomeController::DESIGN_KEY, VisualPage::sanitize($data['html']), $request->user()?->id);

        return response()->json(['ok' => true]);
    }

    public function reset(Request $request)
    {
        $this->authorizeAdmin($request);
        AppSetting::set(HomeController::DESIGN_KEY, null, $request->user()?->id);

        return response()->json(['ok' => true]);
    }
}
