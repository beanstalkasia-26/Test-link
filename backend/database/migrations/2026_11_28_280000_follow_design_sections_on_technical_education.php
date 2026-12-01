<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The School of Technical Education follows its design section for section: an "Overview" heading, Areas of
 * Expertise, and partnerships as a logo row with story slides. This replaces the two partner cards and the
 * separate ITEES text, which are hidden (not deleted) and can be switched back on in the editor.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        $sections = $page?->sections()->orderBy('sort_order')->get();
        $showcase = $sections?->firstWhere('type', 'partners_showcase');
        // A fresh or test database has nothing to restore.
        if (! $showcase) {
            return;
        }

        DB::transaction(function () use ($sections, $showcase): void {
            $intro = $sections->first(fn ($s): bool => $s->type === 'intro' && empty($s->data['heading']));
            $intro?->update(['data' => array_merge($intro->data, ['heading' => 'Overview'])]);

            $sections->firstWhere('type', 'story_tabs')?->update(['is_visible' => true]);

            $showcase->update(['is_visible' => true, 'data' => array_merge($showcase->data, [
                'only' => [], 'category' => null, 'hide_logos' => false, 'show_stories' => true, 'stories_layout' => null,
                'story_link_label' => 'Read story',
                'body' => 'SAMPLE – replace with a short introduction to the School’s industry and academic partnerships.',
                'story_images' => [['slug' => 'itees', 'image' => 598], ['slug' => 'icici-foundation', 'image' => 607]],
            ])]);

            foreach ($sections as $section) {
                $partnerCards = $section->type === 'media_cards' && ($section->data['layout'] ?? '') === 'partners';
                $itees = $section->type === 'intro' && str_starts_with($section->data['heading'] ?? '', 'ITE Education Services');
                if ($partnerCards || $itees) {
                    $section->update(['is_visible' => false]);
                }
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The hidden sections can be switched back on in the editor.
    }
};
