<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Fills copy that the design shows but the page leaves empty with clearly marked SAMPLE text.
 * Only empty fields are touched; the home page is skipped.
 */
return new class extends Migration
{
    private const Intro = 'SAMPLE – Short supporting copy that will be replaced with the approved text for this section.';

    /** Section types that show an introduction beside their heading, per page. */
    private const Sections = [
        'research-and-consultancy' => ['card_grid'],
        'research-and-consultancy/consultancy' => ['card_grid', 'tabs_media'],
        'about/mandatory-disclosures' => ['*'],
        'academics/labs-and-infrastructure/additive-manufacturing-and-precision-engineering-lab' => ['media_cards', 'card_grid'],
        'placements' => ['stat_cards:lavender'],
    ];

    public function up(): void
    {
        foreach (Page::query()->where('path', '!=', '')->with('sections')->get() as $page) {
            foreach ($page->sections as $section) {
                $data = $section->data ?? [];
                $type = $section->type;
                $wanted = self::Sections[$page->path] ?? [];

                if ($type === 'page_hero' && empty($data['body'])) {
                    $data['body'] = 'SAMPLE – A short introduction to this page that will be replaced with the approved copy.';
                }
                if ($type === 'cta_band' && empty($data['body'])) {
                    $data['body'] = self::Intro;
                }
                $matches = in_array($type, $wanted, true)
                    || in_array($type.':'.($data['tone'] ?? ''), $wanted, true)
                    || (in_array('*', $wanted, true) && ! empty($data['heading']));
                if ($matches && ! in_array($type, ['page_hero', 'subnav'], true) && empty($data['body'])) {
                    $data['body'] = self::Intro;
                }
                if ($type === 'card_grid' && str_starts_with($page->path, 'research-and-consultancy')) {
                    $cards = $data['cards'] ?? [];
                    while ($page->path === 'research-and-consultancy' && $cards && count($cards) < 4) {
                        $cards[] = ['icon' => $cards[0]['icon'] ?? 'people', 'title' => 'SAMPLE – Research focus '.(count($cards) + 1)];
                    }
                    foreach ($cards as $i => $card) {
                        if (empty($card['text'])) {
                            $cards[$i]['text'] = 'SAMPLE – Short description of this point.';
                        }
                    }
                    $data['cards'] = $cards;
                }

                if ($data !== $section->data) {
                    $section->update(['data' => $data]);
                }
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Sample copy can be replaced or cleared in the CMS.
    }
};
