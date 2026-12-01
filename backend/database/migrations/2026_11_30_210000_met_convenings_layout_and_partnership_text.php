<?php

use App\Models\Media;
use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * MET Platform: the two convenings become alternating photo and text rows.
 * Corporate Partnerships: new text for the Schools, Centers, CoEs & Lab Partnerships tab.
 */
return new class extends Migration
{
    private const Convenings = [
        'First Convening of the MET Platform' => [
            'eyebrow' => 'MET Roundtable', 'position' => 'left',
            'photo' => 'sharp-indias-manufacturing-future-needs-builders-and-it-starts-with-talent.jpg',
        ],
        'Second Convening of the MET Platform' => [
            'eyebrow' => 'India AI Impact Summit 2026', 'position' => 'right',
            'photo' => 'India-AI-Impact-Summit-session-chaired-by-Honble-Minister-Shri-Ashwini-Vaishnaw.webp',
        ],
    ];

    private const Tab = 'Schools, Centers, CoEs & Lab Partnerships';

    private const TabText = 'School, Center, CoE and Lab partnerships offer industry leaders a definitive stake in how engineering education is designed, practiced, delivered and scaled at NAMTECH. By bringing industry expertise into curriculum, pedagogy, research and experiential learning, partners help shape an academic model built for the future of engineering.';

    public function up(): void
    {
        $this->convenings();
        $this->partnershipText();
        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the sections back in the page editor.
    }

    private function convenings(): void
    {
        $sections = Page::query()->where('path', 'met-platform')->first()?->sections()->where('type', 'intro')->get() ?? [];

        foreach ($sections as $section) {
            $row = self::Convenings[$section->data['heading'] ?? ''] ?? null;
            if (! $row) {
                continue;
            }

            $section->update(['type' => 'image_text', 'data' => [
                'eyebrow' => $row['eyebrow'],
                'heading' => $section->data['heading'],
                'body' => $section->data['body'] ?? null,
                'image' => Media::query()->where('original_name', $row['photo'])->value('id'),
                'image_position' => $row['position'],
                'layout' => 'staggered',
                'tone' => 'white',
            ]]);
        }
    }

    private function partnershipText(): void
    {
        $sections = Page::query()->where('path', 'partnerships/corporate')->first()?->sections()->where('type', 'tabs_media')->get() ?? [];

        foreach ($sections as $section) {
            $data = $section->data;
            foreach ($data['tabs'] ?? [] as $i => $tab) {
                if (($tab['label'] ?? '') === self::Tab) {
                    $data['tabs'][$i]['text'] = self::TabText;
                    $section->update(['data' => $data]);
                }
            }
        }
    }
};
