<?php

use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Removes the "Areas of Expertise" section wherever it is still in the editor, shown or hidden.
 */
return new class extends Migration
{
    public function up(): void
    {
        PageSection::query()->where('type', 'story_tabs')->get()
            ->filter(fn (PageSection $section): bool => ($section->data['heading'] ?? null) === 'Areas of Expertise')
            ->each->delete();

        ContentCache::flush();
    }

    public function down(): void
    {
        // Add the section again in the editor.
    }
};
