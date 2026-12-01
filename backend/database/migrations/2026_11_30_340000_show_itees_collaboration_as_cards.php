<?php

use App\Models\Media;
use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The ITEES collaboration text becomes a row of photo and text cards, one for each paragraph.
 * Whether the section is shown on a page is left as it is.
 */
return new class extends Migration
{
    private const Cards = [
        ['A Global Skills Collaboration', 'p110'],
        ['Programs, Curricula and Labs', 'p105'],
        ['A Stronger Trainer Ecosystem', 'p104'],
        ['Career Outcomes', 'p035'],
        ['Going Forward', 'p079'],
    ];

    public function up(): void
    {
        $sections = PageSection::query()->where('type', 'intro')->get()
            ->filter(fn (PageSection $section): bool => ($section->data['heading'] ?? null) === 'ITE Education Services (ITEES), Singapore');

        foreach ($sections as $section) {
            preg_match_all('/<p>(.*?)<\/p>/s', $section->data['body'] ?? '', $found);
            $paragraphs = array_values(array_filter(array_map(
                fn (string $html): string => trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)), $found[1])));
            // Text edited into another shape is left for the editor.
            if (count($paragraphs) !== count(self::Cards)) {
                continue;
            }

            $section->update(['type' => 'media_cards', 'data' => [
                'layout' => 'story', 'head_align' => 'center',
                'eyebrow' => $section->data['eyebrow'] ?? null, 'heading' => $section->data['heading'],
                'items' => array_map(fn (array $card, string $text): array => [
                    'title' => $card[0], 'body' => $text,
                    'image' => Media::query()->where('original_name', "partnership-{$card[1]}.webp")->value('id'),
                ], self::Cards, $paragraphs),
            ]]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the section back in the editor.
    }
};
