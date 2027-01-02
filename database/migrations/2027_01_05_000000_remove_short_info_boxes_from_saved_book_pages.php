<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The book page no longer has short-info boxes (summary line, trust strip,
 * "What you get", "Why candidates choose it", "Book details"). Remove them from
 * book pages already saved with "Edit page content" too, keeping everything else.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('books')->whereNotNull('designed_html')->get(['id', 'designed_html']) as $row) {
            $clean = self::clean((string) $row->designed_html);
            if ($clean !== null && $clean !== $row->designed_html) {
                DB::table('books')->where('id', $row->id)->update(['designed_html' => $clean]);
            }
        }
    }

    public function down(): void
    {
        // Nothing to restore: the template no longer has these boxes.
    }

    private static function clean(string $html): ?string
    {
        $doc = new DOMDocument();
        $ok = @$doc->loadHTML('<?xml encoding="utf-8"?><div id="ve-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        if (! $ok) {
            return null;
        }
        $xp = new DOMXPath($doc);
        $root = $xp->query('//*[@id="ve-root"]')->item(0);
        if (! $root) {
            return null;
        }
        $has = fn (string $cls) => "contains(concat(' ', normalize-space(@class), ' '), ' $cls ')";

        // Keep the "Already bought it?" note: move it under the description.
        $note = $xp->query('.//*[@data-ve-keep="buyernote"]', $root)->item(0);
        $desc = $xp->query('.//*[@data-ve-keep="description"]', $root)->item(0);
        if ($note && $desc && $desc->parentNode) {
            $desc->parentNode->insertBefore($note, $desc->nextSibling);
        }

        $remove = [
            './/p['.$has('bk-summary').']',
            './/ul['.$has('bk-trust').']',
            './/section[.//*['.$has('bk-features').']]',
            './/h3['.$has('bk-h3').'][following-sibling::*[1][self::ul['.$has('bk-why').']]]',
            './/ul['.$has('bk-why').']',
            './/aside['.$has('bk-details').']',
        ];
        foreach ($remove as $q) {
            foreach (iterator_to_array($xp->query($q, $root)) as $el) {
                $el->parentNode?->removeChild($el);
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }
};
