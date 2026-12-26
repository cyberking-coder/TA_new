<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\NavChildren;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavChildrenTest extends TestCase
{
    use RefreshDatabase;

    private function page(string $slug, string $title, ?int $parent = null, ?string $menu = null): Page
    {
        return Page::query()->updateOrCreate(['slug' => $slug], [
            'title' => $title, 'menu_label' => $menu, 'parent_id' => $parent,
            'body' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subMinute(),
            'content_source' => 'editor',
        ]);
    }

    public function test_page_under_an_old_duplicate_shows_under_the_built_in_link(): void
    {
        // Live situation: built-in page, an older imported "Civilian Candidates" page under it,
        // and the new page placed under that older page.
        $builtIn = $this->page('officer-civilian-candidates', 'For Civilian Candidates', null, 'For Civilian Candidates');
        $legacy  = $this->page('civilian-candidates', 'Civilian Candidates', $builtIn->id);
        $this->page('new-army-form', 'new army form', $legacy->id, 'Army army');

        $items = NavChildren::build()['officer-civilian-candidates'] ?? [];

        $this->assertSame(['Army army'], array_column($items, 'label'));
        $this->assertSame(0, $items[0]['depth']);
    }

    public function test_built_in_and_self_parented_pages_are_never_repeated(): void
    {
        $builtIn = $this->page('officer-civilian-candidates', 'For Civilian Candidates');
        $builtIn->update(['parent_id' => $builtIn->id]);
        $this->page('officer-syllabus', 'Syllabus', $builtIn->id);
        $this->page('extra-notes', 'Extra notes', $builtIn->id);

        $items = NavChildren::build()['officer-civilian-candidates'] ?? [];

        $this->assertSame(['Extra notes'], array_column($items, 'label'));
    }

    public function test_menu_html_shows_the_new_page_once(): void
    {
        $builtIn = $this->page('officer-civilian-candidates', 'For Civilian Candidates');
        $legacy  = $this->page('civilian-candidates', 'Civilian Candidates', $builtIn->id);
        $this->page('new-army-form', 'new army form', $legacy->id, 'Army army');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '>Army army'));
        $this->assertStringNotContainsString('/pages/civilian-candidates"', $html);
    }
}
