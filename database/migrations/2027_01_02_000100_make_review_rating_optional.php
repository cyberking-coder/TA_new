<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The review form no longer asks for stars; older reviews keep theirs.
    public function up(): void
    {
        Schema::table('reviews', fn (Blueprint $t) => $t->unsignedTinyInteger('rating')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $t) => $t->unsignedTinyInteger('rating')->nullable(false)->default(5)->change());
    }
};
