<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Website change list for the Outreach page: no button on the Hub-and-Spoke model and no tag above
 * Support & Partnership Opportunities.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education/outreach')->first();

        foreach ($page?->sections()->whereIn('type', ['card_tabs', 'card_grid'])->get() ?? [] as $section) {
            $values = $section->type === 'card_tabs' ? ['cta_label' => null, 'cta_url' => null] : ['eyebrow' => null];
            $section->update(['data' => array_merge($section->data, $values)]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Both can be typed back in the editor.
    }
};
