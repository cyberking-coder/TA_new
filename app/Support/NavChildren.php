<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;

// Pages added in the admin, listed in the website menu under their parent page.
class NavChildren
{
    public const CACHE_KEY = 'nav.child_pages.v3';

    /** @return array<string, list<array{slug:string,label:string,new:bool,depth:int}>> keyed by built-in parent slug */
    public static function map(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, fn () => self::build());
    }

    public static function build(): array
    {
        $pages = Page::query()->published()
            ->get(['id', 'slug', 'title', 'menu_label', 'parent_id', 'new_until'])
            ->keyBy('id');
        $children = $pages->filter(fn ($p) => $p->parent_id && $p->parent_id !== $p->id)->groupBy('parent_id');

        $map = [];
        // Start from every page that has a fixed menu spot (built-in pages).
        foreach ($pages as $root) {
            if (! DesignedPage::exists($root->slug)) {
                continue;
            }
            $items = [];
            self::walk($root, $children, $items, 0, [$root->id => true]);
            if ($items) {
                $map[$root->slug] = $items;
            }
        }

        return $map;
    }

    private static function walk(Page $parent, $children, array &$items, int $depth, array $seen): void
    {
        foreach (($children[$parent->id] ?? collect())->sortBy(fn ($p) => mb_strtolower($p->menu_label ?: $p->title)) as $child) {
            if (isset($seen[$child->id]) || $depth > 3) {
                continue;
            }
            $seen[$child->id] = true;

            // Built-in pages have their own menu spot; an older page with the same name as its
            // parent (e.g. "Civilian Candidates" under "For Civilian Candidates") is a duplicate.
            // Neither is listed, but whatever sits under them is shown in their place.
            if (DesignedPage::exists($child->slug) || self::sameName($child, $parent)) {
                self::walk($child, $children, $items, $depth, $seen);
                continue;
            }

            $items[] = [
                'slug'  => $child->slug,
                'label' => $child->menu_label ?: $child->title,
                'new'   => $child->new_until && $child->new_until->isFuture(),
                'depth' => $depth,
            ];
            self::walk($child, $children, $items, $depth + 1, $seen);
        }
    }

    public static function sameName(Page $a, Page $b): bool
    {
        $norm = fn (?string $s) => rtrim(preg_replace('/[^a-z]/', '', preg_replace('/^\s*for\s+/i', '', mb_strtolower((string) $s))), 's');
        $na = array_filter([$norm($a->title), $norm($a->menu_label)]);
        $nb = array_filter([$norm($b->title), $norm($b->menu_label)]);

        return (bool) array_intersect($na, $nb);
    }
}
