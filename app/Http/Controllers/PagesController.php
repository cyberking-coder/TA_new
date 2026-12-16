<?php

namespace App\Http\Controllers;

use App\Models\Page;

class PagesController extends Controller
{
    public function show(string $slug)
    {
        $hasCustom = preg_match('/^[a-z0-9-]+$/', $slug) && view()->exists("pages.custom.$slug");

        $page = Page::query()->published()->where('slug', $slug)->first();

        // Bespoke blades carry their own content, so they render even when
        // no DB row has been seeded for the slug yet.
        if (!$page && $hasCustom) {
            $page = new Page([
                'slug'  => $slug,
                'title' => \Illuminate\Support\Str::title(str_replace('-', ' ', $slug)),
                'body'  => '',
            ]);
        }
        abort_unless($page, 404);

        $template = $hasCustom ? "pages.custom.$slug" : 'pages.show';

        return view($template, [
            'title' => ($page->seo_title ?: $page->title).' — Territorial Army exam guide',
            'description' => $page->seo_description ?: \Str::limit(strip_tags($page->body ?? ''), 160),
            'canonical' => url()->current(),
            'page' => $page,
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $page->title, 'item' => url()->current()],
                ],
            ],
        ]);
    }
}
