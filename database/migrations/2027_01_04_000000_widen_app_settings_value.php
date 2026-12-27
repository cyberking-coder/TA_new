<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The homepage's edited content is stored here; TEXT (64 KB) could be too small.
    public function up(): void
    {
        Schema::table('app_settings', fn (Blueprint $t) => $t->longText('value')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('app_settings', fn (Blueprint $t) => $t->text('value')->nullable()->change());
    }
};
