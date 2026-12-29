<?php

namespace App\Support;

use App\Models\Page;
use DOMDocument;
use DOMElement;
use DOMXPath;

// On-page ("click the text and type") editing of designed pages.
// The edited inner HTML of <main> is stored in pages.designed_html and swapped
// into the freshly rendered template, so header, footer and scripts stay live.
class VisualPage
{
    /**
     * Extra settings for the on-page editor's "Add link" and "Add PDF" buttons:
     * the website's pages and its public PDFs to pick from, and the upload URL.
     */
    public static function editorExtras(): array
    {
        $pages = [
            ['title' => 'Home', 'url' => '/'],
            ['title' => 'Notices', 'url' => parse_url(route('notices.index'), PHP_URL_PATH)],
            ['title' => 'Important downloads', 'url' => parse_url(route('downloads.index'), PHP_URL_PATH)],
        ];
        foreach (\App\Models\Book::query()->published()->orderBy('title')->get(['title', 'slug']) as $b) {
            $pages[] = ['title' => 'Book: '.$b->title, 'url' => '/books/'.$b->slug];
        }
        foreach (Page::query()->where('status', 'published')->orderBy('title')->get(['title', 'slug']) as $pg) {
            $pages[] = ['title' => $pg->title, 'url' => '/pages/'.$pg->slug];
        }

        $pdfs = \App\Models\Pdf::query()->where('disk', \App\Models\Pdf::DISK_PUBLIC)
            ->orderByDesc('updated_at')->limit(300)->get(['id', 'title'])
            ->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'url' => '/pdfs/'.$p->id])->all();

        return [
            'pages' => $pages,
            'pdfs' => $pdfs,
            'pdfUploadUrl' => route('admin.editor.pdf'),
        ];
    }

    private const ALLOWED_TAGS = [
        'a', 'abbr', 'article', 'aside', 'b', 'blockquote', 'br', 'caption', 'code', 'dd', 'div', 'dl', 'dt',
        'em', 'figcaption', 'figure', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'footer', 'hr', 'i', 'img',
        'li', 'mark', 'nav', 'ol', 'p', 'section', 'small', 'span', 'strong', 'sub', 'sup', 'table', 'tbody',
        'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul', 'iframe', 'svg', 'path', 'circle', 'rect', 'line',
        'polyline', 'polygon', 'g', 'details', 'summary', 'time', 'button', 'font',
    ];

    private const ALLOWED_ATTRS = [
        'class', 'id', 'href', 'target', 'rel', 'src', 'alt', 'title', 'width', 'height', 'loading', 'style',
        'colspan', 'rowspan', 'role', 'tabindex', 'type', 'datetime', 'color', 'allow', 'allowfullscreen',
        'frameborder', 'referrerpolicy', 'open',
        // svg
        'viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'd', 'cx', 'cy', 'r',
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'rx', 'ry', 'points', 'xmlns',
    ];

    // Any page can be edited on the page, except locked ones (Contact Us has its own form).
    public static function canEditPage(\App\Models\Page $page): bool
    {
        return ! in_array($page->slug, DesignedPage::LOCKED, true);
    }

    // Admin-made pages (and designed pages switched to the text editor) are edited
    // in place of their text, which saves straight back into pages.body.
    public static function editsBody(\App\Models\Page $page): bool
    {
        return ! (DesignedPage::exists($page->slug) && DesignedPage::usesDesign($page));
    }

    public static function canEdit(?string $slug): bool
    {
        return DesignedPage::exists($slug) && ! in_array($slug, DesignedPage::LOCKED, true);
    }

    // Swap the saved content into the rendered page, keeping the template's own scripts
    // and any live blocks (data-ve-keep) such as the attached-PDF card.
    public static function apply(string $rendered, ?string $saved, bool $forEditor = false): string
    {
        [$start, $end, $openTag] = self::mainBounds($rendered);
        if ($start === null) {
            return $rendered;
        }
        $original = substr($rendered, $start, $end - $start);

        $inner = $original;
        if (filled($saved)) {
            $inner = self::restoreKeepBlocks($saved, $original);
            preg_match_all('#<script\b[^>]*>.*?</script>#is', $original, $m);
            $inner .= "\n".implode("\n", $m[0]);
        }

        $prefix = substr($rendered, 0, $start - strlen($openTag));
        if ($forEditor) {
            $openTag = str_replace('<main', '<main data-ve-region', $openTag);
        }

        return $prefix.$openTag.$inner.substr($rendered, $end);
    }

    // Clean what the browser sent before it is stored.
    public static function sanitize(string $html): string
    {
        $html = preg_replace('#<(script|style|template|object|embed|form|input|textarea|select)\b[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<(script|style|object|embed|input|link|meta|base)\b[^>]*/?>#i', '', $html);

        [$doc, $root] = self::fragment($html);
        $xp = new DOMXPath($doc);

        foreach (iterator_to_array($xp->query('.//*', $root)) as $el) {
            /** @var DOMElement $el */
            $tag = strtolower($el->localName);
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Keep the text, drop the tag.
                while ($el->firstChild) {
                    $el->parentNode->insertBefore($el->firstChild, $el);
                }
                $el->parentNode->removeChild($el);
                continue;
            }
            if ($tag === 'iframe' && ! preg_match('#^https://(www\.)?(youtube-nocookie\.com|youtube\.com)/embed/#i', (string) $el->getAttribute('src'))) {
                $el->parentNode->removeChild($el);
                continue;
            }
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->name);
                $keep = in_array($name, self::ALLOWED_ATTRS, true)
                    || (str_starts_with($name, 'data-') && ! str_starts_with($name, 'data-ve-edit') && $name !== 'data-ve-region')
                    || str_starts_with($name, 'aria-');
                if ($name === 'data-ve-keep') {
                    $keep = true;
                }
                if (! $keep || str_starts_with($name, 'on') || $name === 'contenteditable' || $name === 'spellcheck') {
                    $el->removeAttribute($attr->name);
                    continue;
                }
                $value = (string) $attr->value;
                if ($name === 'class' && trim($value) === '') {
                    $el->removeAttribute($attr->name);
                    continue;
                }
                if (in_array($name, ['href', 'src'], true) && preg_match('#^\s*(javascript|vbscript|data):#i', $value)) {
                    $el->removeAttribute($attr->name);
                }
                if ($name === 'style') {
                    $el->setAttribute('style', self::cleanStyle($value));
                    if ($el->getAttribute('style') === '') {
                        $el->removeAttribute('style');
                    }
                }
            }
            // Empty out live blocks: they are re-rendered fresh on every view.
            if ($el->hasAttribute('data-ve-keep')) {
                while ($el->firstChild) {
                    $el->removeChild($el->firstChild);
                }
            }
        }

        return trim(self::innerHtml($root));
    }

    private static function cleanStyle(string $style): string
    {
        $out = [];
        foreach (explode(';', $style) as $decl) {
            [$prop, $val] = array_pad(array_map('trim', explode(':', $decl, 2)), 2, '');
            $prop = strtolower($prop);
            if ($val === '' || preg_match('/url\s*\(|expression|javascript|[<>]/i', $val)) {
                continue;
            }
            if (in_array($prop, ['color', 'background-color', 'font-weight', 'font-style', 'text-decoration', 'text-align', 'margin', 'margin-top', 'margin-bottom', 'font-size', 'line-height', 'max-width', 'width', 'grid-column', 'flex-basis', '--color', '--dark-color'], true)) {
                $out[] = "$prop: $val";
            }
        }

        return implode('; ', $out);
    }

    private static function restoreKeepBlocks(string $saved, string $original): string
    {
        if (! str_contains($saved, 'data-ve-keep') && ! str_contains($saved, 'data-ve-if')) {
            return $saved;
        }
        [$odoc, $oroot] = self::fragment($original);
        $fresh = [];
        foreach ((new DOMXPath($odoc))->query('.//*[@data-ve-keep]', $oroot) as $el) {
            $fresh[$el->getAttribute('data-ve-keep')] = $el;
        }
        // A block that used to be locked as a whole but is now editable: a page saved
        // earlier still has the old (empty) locked block, so put the fresh one there.
        foreach ((new DOMXPath($odoc))->query('.//*[@data-ve-legacy-keep]', $oroot) as $el) {
            $fresh[$el->getAttribute('data-ve-legacy-keep')] ??= $el;
        }
        // Blocks that only exist sometimes (e.g. the homepage book box needs a featured book).
        $present = [];
        foreach ((new DOMXPath($odoc))->query('.//*[@data-ve-if]', $oroot) as $el) {
            $present[$el->getAttribute('data-ve-if')] = true;
        }
        [$doc, $root] = self::fragment($saved);
        $xp = new DOMXPath($doc);
        foreach (iterator_to_array($xp->query('.//*[@data-ve-if]', $root)) as $el) {
            if (! isset($present[$el->getAttribute('data-ve-if')]) && $el->parentNode) {
                $el->parentNode->removeChild($el);
            }
        }
        foreach (iterator_to_array($xp->query('.//*[@data-ve-keep]', $root)) as $el) {
            if (! $el->parentNode) {
                continue;
            }
            $key = $el->getAttribute('data-ve-keep');
            if (isset($fresh[$key])) {
                $el->parentNode->replaceChild($doc->importNode($fresh[$key], true), $el);
            } else {
                // The live block isn't on the page any more (e.g. popup switched off): drop it.
                $el->parentNode->removeChild($el);
            }
        }

        return self::innerHtml($root);
    }

    private static function mainBounds(string $html): array
    {
        if (! preg_match('#<main\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return [null, null, null];
        }
        $start = $m[0][1] + strlen($m[0][0]);
        $end = strrpos($html, '</main>');

        return $end === false || $end < $start ? [null, null, null] : [$start, $end, $m[0][0]];
    }

    private static function fragment(string $html): array
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body><div id="ve-root">'.$html.'</div></body></html>', LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();

        return [$doc, $doc->getElementById('ve-root')];
    }

    private static function innerHtml(DOMElement $el): string
    {
        $out = '';
        foreach ($el->childNodes as $child) {
            $out .= $el->ownerDocument->saveHTML($child);
        }

        return $out;
    }
}
