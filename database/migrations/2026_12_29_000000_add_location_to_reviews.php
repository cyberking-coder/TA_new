<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $t) {
            $t->string('city', 80)->nullable()->after('author_name');
            $t->string('district', 80)->nullable()->after('city');
            $t->string('state', 60)->nullable()->after('district');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn(['city', 'district', 'state']));
    }
};
