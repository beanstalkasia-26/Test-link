<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The consultancy Leadership Team shows a row of cards, as designed. The people already entered stay first;
 * cards marked SAMPLE fill the row until the other names are supplied.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->where('path', 'research-and-consultancy/consultancy')->first()
            ?->sections()->where('type', 'contact_cards')->first();
        $items = $section?->data['items'] ?? [];

        if ($section && count($items) < 5) {
            foreach (range(1, 5 - count($items)) as $i) {
                $items[] = ['region' => null, 'name' => 'SAMPLE – Team member '.$i, 'phone' => null, 'email' => 'sample.member'.$i.'@example.com'];
            }
            $section->update(['data' => array_merge($section->data, ['items' => $items])]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Sample cards can be removed in the editor.
    }
};
