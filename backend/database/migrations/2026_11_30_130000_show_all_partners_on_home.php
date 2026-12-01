<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The home page's partnership carousel shows a card for every published partner.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->whereIn('path', ['', '/', 'home'])->first()?->sections()->where('type', 'partners_showcase')->first();
        $section?->update(['data' => array_merge($section->data, ['show_stories' => true, 'all_partners' => true, 'only' => [], 'category' => null])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Switch "Show every partner" off in the editor.
    }
};
