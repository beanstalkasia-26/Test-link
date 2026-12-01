<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Publications opens like the other Research & Consultancy pages: banner, then the same row of tabs.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'research-and-consultancy/publications')->first();
        $tabs = Page::query()->where('path', 'research-and-consultancy/consultancy')->first()
            ?->sections()->where('type', 'subnav')->first();
        if (! $page || ! $tabs || $page->sections()->where('type', 'subnav')->exists()) {
            return;
        }

        $hero = $page->sections()->where('type', 'page_hero')->first();
        $at = $hero ? $hero->sort_order + 1 : 0;
        foreach ($page->sections()->where('sort_order', '>=', $at)->get() as $section) {
            $section->update(['sort_order' => $section->sort_order + 1]);
        }
        $page->sections()->create(['type' => 'subnav', 'data' => $tabs->data, 'is_visible' => true, 'sort_order' => $at]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // The tab row can be removed in the editor.
    }
};
