<?php

use App\Models\Page;
use App\Support\Seo;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Fill the Google description for every page that has none (the admin no longer asks for it).
    public function up(): void
    {
        Page::query()->each(function (Page $page) {
            $changes = [];
            if (blank($page->seo_description)) {
                $changes['seo_description'] = Seo::description($page);
            }
            if (filled($page->seo_title) && trim($page->seo_title) === trim($page->title)) {
                $changes['seo_title'] = null;
            }
            if ($changes) {
                Page::query()->whereKey($page->id)->update($changes);
            }
        });
    }

    public function down(): void {}
};
