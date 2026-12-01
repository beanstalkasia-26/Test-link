<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Outreach: removes outline numbers such as "1.1" and "4" from the tab names and card titles.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sections = Page::query()->where('path', 'school-of-technical-education/outreach')->first()
            ?->sections()->where('type', 'card_tabs')->get() ?? [];
        $plain = fn (?string $text): ?string => $text === null ? null : preg_replace('/^\s*\d+(\.\d+)*[.)]?\s+(?=\D)/', '', $text);

        foreach ($sections as $section) {
            $data = $section->data;
            foreach ($data['tabs'] ?? [] as $t => $tab) {
                $data['tabs'][$t]['label'] = $plain($tab['label'] ?? null);
                foreach ($tab['cards'] ?? [] as $c => $card) {
                    $data['tabs'][$t]['cards'][$c]['title'] = $plain($card['title'] ?? null);
                }
            }
            if ($data !== $section->data) {
                $section->update(['data' => $data]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Type the numbers again in the page editor.
    }
};
