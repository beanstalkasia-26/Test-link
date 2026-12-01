<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The design shows a photograph beside the leaders' quotes. Until each speaker's photo is supplied, the
 * partnership pages use the same photograph as the Partnerships overview, labelled as illustrative.
 */
return new class extends Migration
{
    public function up(): void
    {
        $source = Page::query()->where('path', 'partnerships')->first()?->sections()->where('type', 'testimonials')->first();
        if (empty($source?->data['image'])) {
            return;
        }

        foreach (Page::query()->where('path', 'like', 'partnerships/%')->get() as $page) {
            foreach ($page->sections()->where('type', 'testimonials')->get() as $section) {
                if (($section->data['layout'] ?? '') === 'spotlight' && empty($section->data['image'])) {
                    $section->update(['data' => array_merge($section->data, [
                        'image' => $source->data['image'], 'photo_caption' => 'Illustrative photo',
                    ])]);
                }
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // The photograph can be removed in the editor.
    }
};
