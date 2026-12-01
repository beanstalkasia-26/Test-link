<?php

use App\Models\Page;
use App\Models\Partner;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * School of Technical Education, following the school design and the website change list: the pillars use the
 * same style as the other schools, the two partners are shown as partner cards and awards are ruled rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        $showcase = $page?->sections()->where('type', 'partners_showcase')->first();
        $partners = Partner::query()->whereIn('slug', ['itees', 'icici-foundation'])->orderByRaw("slug = 'icici-foundation'")->get();
        // A fresh or test database has nothing to restyle.
        if (! $showcase || $partners->count() < 2) {
            return;
        }

        DB::transaction(function () use ($page, $showcase, $partners): void {
            foreach ($page->sections()->whereIn('type', ['pillars', 'achievements'])->get() as $section) {
                $values = $section->type === 'pillars' ? ['layout' => 'pill', 'eyebrow' => 'Core Pillars'] : ['layout' => 'rows'];
                $section->update(['data' => array_merge($section->data, $values)]);
            }
            $page->sections()->create([
                'type' => 'media_cards', 'is_visible' => true, 'sort_order' => $showcase->sort_order,
                'data' => [
                    'layout' => 'partners', 'heading' => $showcase->data['heading'] ?? 'Industry & Academic Partnerships',
                    'items' => $partners->map(fn (Partner $p): array => [
                        'title' => $p->slug === 'itees' ? 'ITEES, Singapore' : $p->name, 'body' => $p->summary, 'image' => null,
                        'logo' => $p->logo_id, 'tag' => $p->slug === 'itees' ? 'Academic Partner' : 'Corporate Partner',
                    ])->values()->all(),
                ],
            ]);
            $showcase->update(['is_visible' => false]);
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier partner section is hidden and can be switched back on in the editor.
    }
};
