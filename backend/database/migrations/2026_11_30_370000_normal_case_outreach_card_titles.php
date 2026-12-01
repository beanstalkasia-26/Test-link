<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Outreach: card titles written wholly in capitals go back to normal title case.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sections = Page::query()->where('path', 'school-of-technical-education/outreach')->first()
            ?->sections()->where('type', 'card_tabs')->get() ?? [];

        foreach ($sections as $section) {
            $data = $section->data;
            foreach ($data['tabs'] ?? [] as $t => $tab) {
                foreach ($tab['cards'] ?? [] as $c => $card) {
                    $title = $card['title'] ?? '';
                    // Only titles with no small letters at all are changed.
                    if ($title !== '' && $title === mb_strtoupper($title)) {
                        $data['tabs'][$t]['cards'][$c]['title'] = mb_convert_case($title, MB_CASE_TITLE);
                    }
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
        // Change the titles in the page editor.
    }
};
