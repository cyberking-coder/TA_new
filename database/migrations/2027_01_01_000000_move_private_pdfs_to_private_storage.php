<?php

use App\Models\Pdf;
use Illuminate\Database\Migrations\Migration;

// Private PDFs (buyer-only book and study material) were stored in the public
// storage folder. Move them to private storage; downloads already check both.
return new class extends Migration
{
    public function up(): void
    {
        Pdf::query()->where('disk', Pdf::DISK_PRIVATE)->whereNotNull('path')
            ->each(fn (Pdf $pdf) => $pdf->moveFileToItsDisk());
    }

    public function down(): void
    {
        // Files stay where they are; both locations are read.
    }
};
