<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Academic Partnerships: the figures on the TUM Asia collaboration card, with the wording used in the design.
 */
return new class extends Migration
{
    private const Figures = [
        ['value' => '14', 'label' => 'Lorem ipsum dolor sit amet'],
        ['value' => '93%', 'label' => 'Lorem ipsum dolor sit amet'],
        ['value' => '879+', 'label' => 'Lorem ipsum dolor sit amet'],
    ];

    public function up(): void
    {
        $sections = Page::query()->where('path', 'partnerships/academic')->first()?->sections()->where('type', 'media_cards')->get() ?? [];

        foreach ($sections as $section) {
            $data = $section->data;
            foreach ($data['items'] ?? [] as $i => $item) {
                if (str_contains($item['title'] ?? '', 'TUM ASIA')) {
                    $data['items'][$i]['metrics'] = self::Figures;
                    $section->update(['data' => $data]);
                }
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the figures in the page editor.
    }
};
