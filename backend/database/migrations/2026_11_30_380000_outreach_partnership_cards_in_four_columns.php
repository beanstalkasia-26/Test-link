<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Outreach: the Support & Partnership Opportunities cards sit four to a row.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sections = Page::query()->where('path', 'school-of-technical-education/outreach')->first()
            ?->sections()->where('type', 'card_grid')->get() ?? [];

        foreach ($sections as $section) {
            if (($section->data['style'] ?? null) === 'joined_light') {
                $section->update(['data' => array_merge($section->data, ['columns' => '4'])]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Choose the number of columns in the page editor.
    }
};
