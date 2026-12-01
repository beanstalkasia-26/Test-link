<?php

use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * School and centre pages show their pillars in the style of the school design: a "Core Pillars" label,
 * the list of names, and stacked lavender cards.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (PageSection::query()->where('type', 'pillars')->get() as $section) {
            // The "split" style already follows its own design on the pages that use it.
            if (in_array($section->data['layout'] ?? '', ['', 'default'], true) || empty($section->data['layout'])) {
                $section->update(['data' => array_merge($section->data, ['layout' => 'pill', 'eyebrow' => 'Core Pillars', 'heading' => 'Core Pillars'])]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier style can be chosen again in the editor.
    }
};
