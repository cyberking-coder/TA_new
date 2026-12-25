<?php

namespace App\Support;

use App\Models\Page;

class DesignedPage
{
    // Pages whose template carries a working form; editing them as rich text would break it.
    public const LOCKED = ['contact-us'];

    public static function exists(?string $slug): bool
    {
        return is_string($slug)
            && preg_match('/^[a-z0-9-]+$/', $slug)
            && view()->exists("pages.custom.$slug");
    }

    public static function editable(?string $slug): bool
    {
        return self::exists($slug) && !in_array($slug, self::LOCKED, true);
    }

    public static function usesDesign(Page $page): bool
    {
        return self::exists($page->slug)
            && ($page->content_source !== 'editor' || in_array($page->slug, self::LOCKED, true));
    }

    // The visible article content of the designed template, as plain HTML for the editor.
    public static function extract(Page $page): ?string
    {
        if (!self::exists($page->slug)) return null;

        try {
            $html = view("pages.custom.{$page->slug}", ['page' => $page])->render();
        } catch (\Throwable $e) {
            report($e);
            return null;
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xp = new \DOMXPath($dom);

        $main = $xp->query('//main')->item(0);
        if (!$main) return null;

        $drop = [
            './/script', './/style', './/form', './/button', './/input', './/select', './/textarea', './/svg',
            './/*[contains(concat(" ", normalize-space(@class), " "), " pagehead ")]',
            './/*[contains(concat(" ", normalize-space(@class), " "), " flash ")]',
            './/*[contains(concat(" ", normalize-space(@class), " "), " legal-toc ")]',
            './/*[contains(concat(" ", normalize-space(@class), " "), " page-doc-glance ")]',
            './/*[@aria-hidden="true"]',
        ];
        foreach ($drop as $q) {
            foreach (iterator_to_array($xp->query($q, $main)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $out = '';
        foreach ($main->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        $out = trim(preg_replace('/\n\s*\n+/', "\n", $out));
        return $out !== '' ? $out : null;
    }
}
