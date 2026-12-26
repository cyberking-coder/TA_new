<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $t) {
            // Flat shipping per order for this book, in paise. 0 = free.
            $t->unsignedInteger('shipping_paise')->default(0)->after('pdf_access');
        });
    }

    public function down(): void
    {
        Schema::table('books', fn (Blueprint $t) => $t->dropColumn('shipping_paise'));
    }
};
