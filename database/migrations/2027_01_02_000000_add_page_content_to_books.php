<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $t) {
            // Editable book-page text ("What you get", "Why candidates choose it", format, language).
            $t->json('page_content')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', fn (Blueprint $t) => $t->dropColumn('page_content'));
    }
};
