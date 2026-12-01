<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * "The manufacturing opportunity" and "Industry Partner Profiles" are not part of the Corporate Partnerships
 * page, so they are deleted from the page and from the editor. A copy is kept in the release's database backup.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'partnerships/corporate')->first();

        $page?->sections()->get()
            ->filter(fn ($section): bool => in_array($section->data['heading'] ?? '', ['The manufacturing opportunity', 'Industry Partner Profiles'], true))
            ->each->delete();

        ContentCache::flush();
    }

    public function down(): void
    {
        // Deleted content is restored from the database backup taken before this release.
    }
};
