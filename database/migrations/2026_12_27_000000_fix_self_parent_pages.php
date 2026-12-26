<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // A page set as its own parent showed up twice in the menu.
    public function up(): void
    {
        DB::table('pages')->whereColumn('parent_id', 'id')->update(['parent_id' => null]);
    }

    public function down(): void {}
};
