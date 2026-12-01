<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Publishes the School of Technical Education Outreach page again; it had been set back to draft.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education/outreach')->first();
        if ($page && ($page->status->value ?? $page->status) === 'draft') {
            $page->forceFill(['status' => 'published', 'published_at' => $page->published_at ?? now()])->save();
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Unpublish the page in the editor.
    }
};
