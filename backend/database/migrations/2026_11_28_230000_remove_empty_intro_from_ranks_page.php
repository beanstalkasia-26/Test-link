<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Deletes the closing "Ranks & Accreditations — Content to be confirmed" block from that page and from the
 * editor. A copy is kept in the release's database backup.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'about/ranks-and-accreditations')->first();

        $page?->sections()->where('type', 'intro')->get()
            ->filter(fn ($section): bool => trim(strip_tags($section->data['body'] ?? '')) === 'Content to be confirmed.')
            ->each->delete();

        ContentCache::flush();
    }

    public function down(): void
    {
        // Deleted content is restored from the database backup taken before this release.
    }
};
