<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\DesignedPage;
use App\Support\VisualPage;
use Illuminate\Support\Str;

class PagesController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::query()->published()->where('slug', $slug)->first();

        // Bespoke blades carry their own content, so they render even when
        // no DB row has been seeded for the slug yet.
        if (! $page && DesignedPage::exists($slug)) {
            $page = self::stub($slug);
        }
        abort_unless($page, 404);

        return response(self::renderHtml($page));
    }

    public static function stub(string $slug): Page
    {
        return new Page([
            'slug'  => $slug,
            'title' => Str::title(str_replace('-', ' ', $slug)),
            'body'  => '',
        ]);
    }

    // Full HTML of a page as visitors see it. $forEditor marks the editable area.
    public static function renderHtml(Page $page, bool $forEditor = false): string
    {
        $slug = $page->slug;
        $designed = DesignedPage::exists($slug) && (! $page->exists || DesignedPage::usesDesign($page));
        $template = $designed ? "pages.custom.$slug" : 'pages.show';

        $html = view($template, [
            'title' => ($page->seo_title ?: $page->title).' — Territorial Army exam guide',
            'description' => $page->seo_description ?: Str::limit(strip_tags($page->body ?? ''), 160),
            'canonical' => url('/pages/'.$slug),
            'page' => $page,
            'veRegion' => $forEditor && ! $designed,
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $page->title, 'item' => url('/pages/'.$slug)],
                ],
            ],
        ])->render();

        if ($designed && VisualPage::canEdit($slug)) {
            $html = VisualPage::apply($html, $page->designed_html, $forEditor);
        }

        // Built-in pages: show the PDF picked under "PDF download on this page".
        // (Pages made in the admin and TA Policies already show it in their own layout.)
        if (! $forEditor && $designed && $slug !== 'ta-policies' && $page->pdf && ! $page->pdf->isPrivate()) {
            $block = view('partials.page-pdf-block', ['pdf' => $page->pdf])->render();
            $pos = strripos($html, '</main>');
            if ($pos !== false) {
                $html = substr_replace($html, $block, $pos, 0);
            }
        }

        // List this page's sub-pages at the bottom, so a page placed under one that
        // only sits in the footer (Contact Us, About Us, Privacy…) can still be found.
        if (! $forEditor && $page->exists) {
            $children = Page::query()->published()->where('parent_id', $page->id)->where('id', '!=', $page->id)
                ->get(['id', 'slug', 'title', 'menu_label', 'new_until'])
                ->sortBy(fn ($p) => mb_strtolower($p->menu_label ?: $p->title));
            if ($children->isNotEmpty()) {
                $block = view('partials.child-pages', ['page' => $page, 'children' => $children])->render();
                $pos = strripos($html, '</main>');
                if ($pos !== false) {
                    $html = substr_replace($html, $block, $pos, 0);
                }
            }
        }

        return $html;
    }
}
