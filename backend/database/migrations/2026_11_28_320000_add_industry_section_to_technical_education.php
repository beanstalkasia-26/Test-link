<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The School of Technical Education document lists partnerships under "Industry" and "Academic". Industry
 * content is not supplied yet, so that block holds sample cards; the ITEES text is marked as Academic.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        $academic = $page?->sections()->where('type', 'intro')->get()
            ->first(fn ($s): bool => str_starts_with($s->data['heading'] ?? '', 'ITE Education Services'));
        if (! $academic) {
            return;
        }

        DB::transaction(function () use ($page, $academic): void {
            $at = $academic->sort_order;
            foreach ($page->sections()->where('sort_order', '>=', $at)->get() as $section) {
                $section->update(['sort_order' => $section->sort_order + 1]);
            }
            $page->sections()->create([
                'type' => 'media_cards', 'is_visible' => true, 'sort_order' => $at,
                'data' => [
                    'layout' => 'partners', 'heading' => 'Industry',
                    'body' => 'SAMPLE – replace with a short introduction to the School’s industry partnerships.',
                    'items' => array_map(fn (int $i): array => [
                        'title' => 'SAMPLE – Industry partner '.$i, 'tag' => 'Industry Partner', 'image' => null, 'logo' => null,
                        'body' => 'SAMPLE – replace with a short description of this partnership and what students gain from it.',
                    ], [1, 2, 3, 4]),
                ],
            ]);
            $academic->refresh()->update(['data' => array_merge($academic->data, ['eyebrow' => 'Academic'])]);
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The sample section can be hidden or removed in the editor.
    }
};
