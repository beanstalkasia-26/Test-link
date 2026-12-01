<?php

use App\Models\Page;
use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/** The six support and partnership cards on the Outreach page sit in three columns, two rows. */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education/outreach')->first();
        // A fresh or test database has no such page.
        $page?->sections()->where('type', 'card_grid')->get()
            ->filter(fn (PageSection $s): bool => ($s->data['style'] ?? '') === 'joined_light' && count($s->data['cards'] ?? []) === 6)
            ->each(fn (PageSection $s) => $s->update(['data' => array_merge($s->data, ['columns' => '3'])]));

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the number of columns in the page editor.
    }
};
