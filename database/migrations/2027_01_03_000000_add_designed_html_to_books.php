<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Text edited on the book page itself ("Edit page content"); null = original layout.
        Schema::table('books', fn (Blueprint $t) => $t->longText('designed_html')->nullable());
    }

    public function down(): void
    {
        Schema::table('books', fn (Blueprint $t) => $t->dropColumn('designed_html'));
    }
};
