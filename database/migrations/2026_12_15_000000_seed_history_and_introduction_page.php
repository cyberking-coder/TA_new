<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pages')->where('slug', 'history-and-introduction')->exists()) {
            return;
        }

        DB::table('pages')->insert([
            'slug'            => 'history-and-introduction',
            'menu_label'      => 'History & Introduction',
            'title'           => 'History & Introduction',
            'body'            => '', // rendered by resources/views/pages/custom/history-and-introduction.blade.php
            'seo_title'       => 'History & Introduction of the Territorial Army',
            'seo_description' => 'The genesis, raising and evolution of the Territorial Army — from the Volunteer Force of 1857 to the present day.',
            'status'          => 'published',
            'published_at'    => now(),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'history-and-introduction')->delete();
    }
};
