<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $t) {
            $t->foreignId('pdf_id')->nullable()->after('cover_path')->constrained('pdfs')->nullOnDelete();
            // buyers = only buyers (via Study Material); public = free sample on the book page
            $t->string('pdf_access', 16)->default('buyers')->after('pdf_id');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $t) {
            $t->dropConstrainedForeignId('pdf_id');
            $t->dropColumn('pdf_access');
        });
    }
};
