<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New "100% Secure Payment Gateway" box under Buy now. Book pages already saved
 * with "Edit page content" keep their own copy of the buy box, so add the box there.
 */
return new class extends Migration
{
    private const BOX = '<div class="bk-secure" data-ve-box>'
        .'<p class="bk-secure-title"><span aria-hidden="true">🔒</span> 100% Secure Payment Gateway</p>'
        .'<p class="bk-secure-methods"><span>UPI</span><span>RuPay</span><span>Visa</span><span>Mastercard</span><span>Net Banking</span></p>'
        .'<p class="bk-secure-note">Your payment details are encrypted and never stored on our website.</p>'
        .'</div>';

    public function up(): void
    {
        foreach (DB::table('books')->whereNotNull('designed_html')->get(['id', 'designed_html']) as $row) {
            $html = (string) $row->designed_html;
            if (str_contains($html, 'bk-secure')) {
                continue;
            }
            // Right after the Buy now button inside the buy box.
            $new = preg_replace('#(<a\b[^>]*data-bk-main-cta[^>]*>.*?</a>)#s', '$1'.self::BOX, $html, 1, $count);
            if ($count === 0) {
                $new = preg_replace('#(<a\b[^>]*\bbk-btn--primary\b[^>]*>.*?</a>)#s', '$1'.self::BOX, $html, 1, $count);
            }
            if ($count > 0 && $new !== null) {
                DB::table('books')->where('id', $row->id)->update(['designed_html' => $new]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('books')->whereNotNull('designed_html')->get(['id', 'designed_html']) as $row) {
            DB::table('books')->where('id', $row->id)->update(['designed_html' => str_replace(self::BOX, '', (string) $row->designed_html)]);
        }
    }
};
