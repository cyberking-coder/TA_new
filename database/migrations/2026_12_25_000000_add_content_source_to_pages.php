<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $t) {
            // designed = render resources/views/pages/custom/{slug}.blade.php when it exists
            // editor   = render the body saved in the admin editor
            $t->string('content_source', 16)->default('designed')->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $t) {
            $t->dropColumn('content_source');
        });
    }
};
