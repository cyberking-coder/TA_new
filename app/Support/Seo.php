<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Str;

// Search-engine text for pages, worked out from the page itself so admins never have to.
class Seo
{
    public const DESCRIPTION_MAX = 155;

    // Meta description: the first real sentences of the page, cut cleanly at a word.
    public static function description(Page $page): string
    {
        $html = (string) ($page->designed_html ?: $page->body);
        // Headings, navigation-ish bits and scripts don't make good summaries.
        $html = preg_replace('#<(script|style|h1|h2|h3|h4|nav|figure|table|button)\b[^>]*>.*?</\1>#is', ' ', $html);
        $html = preg_replace('#<(br|/p|/li|/div|/dd|/dt)\b[^>]*>#i', ' $0 ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', preg_replace('/\[[^\]]{1,20}\]/', '', $text)));
        // Markdown bodies: drop markup characters.
        $text = trim(preg_replace('/[#*_>`]+/', '', $text));

        if ($text === '') {
            return Str::limit(trim($page->title.' — Territorial Army officer & jawan entry guide: eligibility, exams, SSB and joining.'), self::DESCRIPTION_MAX, '');
        }

        return self::cut($text, self::DESCRIPTION_MAX);
    }

    public static function cut(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $slice = mb_substr($text, 0, $max);
        // Prefer ending on a full sentence if one finishes in the second half.
        $dot = max(mb_strrpos($slice, '. ') ?: 0, mb_strrpos($slice, '.') === mb_strlen($slice) - 1 ? mb_strlen($slice) - 1 : 0);
        if ($dot > $max * 0.55) {
            return rtrim(mb_substr($slice, 0, $dot + 1));
        }
        $space = mb_strrpos($slice, ' ');

        return rtrim(mb_substr($slice, 0, $space ?: $max), " ,;:—-").'…';
    }

    // Web address from a title, unique among pages.
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'page';
        $slug = $base;
        for ($i = 2; Page::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
