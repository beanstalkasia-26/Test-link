<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * School of Technical Education uses the headings of its design, and its banner has the design's single button.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        if (! $page) {
            return;
        }

        DB::transaction(function () use ($page): void {
            foreach ($page->sections()->get() as $section) {
                $values = match (true) {
                    $section->type === 'page_hero' => [
                        // The word joiners keep "4.0–Ready" on one line, as in the design.
                        'title' => "School of Technical Education: Building Industry 4.0\u{2060}–\u{2060}Ready Technologists",
                        'cta_label' => 'Explore Programs', 'secondary_label' => null, 'secondary_url' => null,
                    ],
                    $section->type === 'pillars' => ['eyebrow' => 'Talking Points', 'heading' => 'Talking Points'],
                    $section->type === 'programs_tabs' => ['heading' => 'Explore Programs @ School of Technical Education'],
                    $section->type === 'video_feature' => ['heading' => 'What Makes This School Unique?'],
                    $section->type === 'people' => ['heading' => 'Featured Faculty'],
                    $section->type === 'media_cards' && ($section->data['layout'] ?? '') === 'labs' => ['heading' => 'Labs & Infrastructure'],
                    default => null,
                };
                if ($values) {
                    $section->update(['data' => array_merge($section->data, $values)]);
                }
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier headings can be typed back in the editor.
    }
};
