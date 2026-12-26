<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnPageEditorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN]);
    }

    private function url(Page $page, string $suffix = ''): string
    {
        return '/'.config('app.admin_path').'/pages/'.$page->id.'/edit-on-page'.$suffix;
    }

    public function test_admin_made_page_can_be_edited_on_the_page_and_saves_into_its_text(): void
    {
        $page = Page::create(['title' => 'Physical Standards', 'slug' => 'physical-standards', 'status' => 'published',
            'published_at' => now(), 'content_source' => 'editor', 'body' => '<h2>Height</h2><p>Old text.</p>']);
        $admin = $this->admin();

        // Editor shows the stored text as-is (no auto eyebrow labels) inside the editable area.
        $this->actingAs($admin)->get($this->url($page))->assertOk()
            ->assertSee('data-ve-region', false)->assertDontSee('doc-eyebrow', false);

        $this->actingAs($admin)->postJson($this->url($page), [
            'html' => '<h2 class="">Height</h2><p contenteditable="true" data-ve-edit="">New text.</p><script>alert(1)</script>',
        ])->assertOk();

        $page->refresh();
        $this->assertSame('<h2>Height</h2><p>New text.</p>', $page->body);
        $this->assertNull($page->designed_html);
        $this->assertSame('editor', $page->content_source);
        $this->get('/pages/physical-standards')->assertOk()->assertSee('New text.');

        // There is no "restore original" for a text page.
        $this->actingAs($admin)->postJson($this->url($page, '/reset'))->assertNotFound();
    }

    public function test_contact_us_stays_on_its_own_form_and_guests_are_blocked(): void
    {
        $contact = Page::create(['title' => 'Contact Us', 'slug' => 'contact-us', 'status' => 'published', 'body' => 'x']);
        $other = Page::create(['title' => 'Other', 'slug' => 'other-page', 'status' => 'published', 'body' => '<p>x</p>']);

        $this->actingAs($this->admin())->get($this->url($contact))->assertNotFound();
        auth()->logout();
        $this->get($this->url($other))->assertForbidden();
    }
}
