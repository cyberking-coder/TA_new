<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $t) {
            // Content of a designed page as edited in the on-page editor (null = original design).
            $t->longText('designed_html')->nullable();
        });
        // The admin now offers only Publish / Hide.
        \Illuminate\Support\Facades\DB::table('pages')->where('status', 'withdrawn')->update(['status' => 'draft']);
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $t) => $t->dropColumn('designed_html'));
    }
};
