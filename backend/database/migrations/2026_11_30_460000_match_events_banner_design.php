<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Events: the banner has no label above its heading, as designed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $hero = Page::query()->where('path', 'events')->first()?->sections()->where('type', 'page_hero')->first();
        $hero?->update(['data' => array_merge($hero->data, ['eyebrow' => null])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Add the label again in the page editor.
    }
};
