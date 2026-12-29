<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Pdf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorLinksPdfTest extends TestCase
{
    use RefreshDatabase;

    private function pdfFile(string $name = 'notice.pdf'): UploadedFile
    {
        $bytes = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    public function test_admin_can_upload_a_pdf_from_the_editor(): void
    {
        Storage::fake('public');
        $url = '/'.config('app.admin_path').'/editor/pdf';

        $this->post($url, ['title' => 'X', 'file' => $this->pdfFile()])->assertForbidden();

        $admin = User::create(['name' => 'A', 'email' => 'a@t.local', 'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN]);
        $res = $this->actingAs($admin)->postJson($url, ['title' => 'TA Notification 2027', 'file' => $this->pdfFile()])->assertOk();
        $pdf = Pdf::firstOrFail();
        $this->assertSame('public', $pdf->disk);
        $res->assertJson(['id' => $pdf->id, 'title' => 'TA Notification 2027', 'url' => '/pdfs/'.$pdf->id]);
        Storage::disk('public')->assertExists($pdf->path);

        $this->actingAs($admin)->postJson($url, ['title' => 'Bad', 'file' => UploadedFile::fake()->createWithContent('x.pdf', '<html>no</html>')])
            ->assertStatus(422);
    }

    public function test_pdf_picked_for_a_built_in_page_is_shown(): void
    {
        $pdf = Pdf::create(['title' => 'Jawan Rally Notice', 'disk' => 'public', 'path' => 'pdfs/x.pdf', 'mime' => 'application/pdf', 'size_bytes' => 100]);
        Page::create(['title' => 'Join as a Jawan', 'slug' => 'join-as-jawan', 'status' => 'published', 'published_at' => now(), 'content_source' => 'designed', 'pdf_id' => $pdf->id]);
        $this->get('/pages/join-as-jawan')->assertOk()->assertSee('Jawan Rally Notice')->assertSee('/pdfs/'.$pdf->id, false);
    }
}
