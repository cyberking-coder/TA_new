<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildPagesListTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_page_lists_its_published_sub_pages(): void
    {
        $parent = Page::create(['title' => 'Contact Us', 'slug' => 'contact-us', 'status' => 'published', 'published_at' => now(), 'body' => 'x']);
        Page::create(['title' => 'Recruitment Helpline', 'slug' => 'helpline', 'status' => 'published', 'published_at' => now(), 'parent_id' => $parent->id, 'body' => '<p>a</p>']);
        Page::create(['title' => 'Secret Draft', 'slug' => 'secret', 'status' => 'draft', 'parent_id' => $parent->id, 'body' => '<p>b</p>']);

        $this->get('/pages/contact-us')->assertOk()
            ->assertSee('More in Contact Us')->assertSee('/pages/helpline', false)
            ->assertDontSee('Secret Draft');
    }
}
