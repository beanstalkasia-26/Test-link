<?php

use App\Models\Partner;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * School of Technical Education: the template's partnership block (logo row and partner stories). The earlier
 * change took it from the landing page, which no longer has that block on every copy of the site.
 */
return new class extends Migration
{
    private const Stories = ['siemens', 'abb', 'itees', 'icici-foundation'];

    private const Logos = [
        'amns-india', 'schneider-electric', 'cisco', 'micron', 'festo', 'siemens', 'abb', 'itees', 'icici-foundation',
    ];

    public function up(): void
    {
        $cards = School::query()->where('slug', 'school-of-technical-education')->first()
            ?->sections()->where('type', 'media_cards')->get()
            ->first(fn ($section): bool => ($section->data['layout'] ?? null) === 'partners');
        $known = Partner::query()->whereIn('slug', self::Logos)->pluck('slug')->all();
        // Already in place, or a database without these partners.
        if (! $cards || ! array_intersect(self::Stories, $known)) {
            return;
        }

        $list = fn (array $slugs): array => array_values(array_map(
            fn (string $slug): array => ['partner' => $slug], array_intersect($slugs, $known)));

        $cards->update(['type' => 'partners_showcase', 'data' => [
            'eyebrow' => 'Industry & Academic Partnerships', 'heading' => 'We partner with the best',
            'body' => 'Our partnerships bring global expertise into the classroom. It integrates cutting-edge research, advanced technologies, and real industry practices into the learning experience.',
            'cta_label' => 'Partnerships at NAMTECH', 'cta_url' => '/partnerships',
            'only' => $list(self::Stories), 'logo_partners' => $list(self::Logos), 'ordered' => true,
            'show_stories' => true, 'hide_logos' => false, 'stories_layout' => 'peek',
            'story_link_label' => 'Read story', 'story_highlight' => 'SAMPLE – Hiring 100+ students annually',
            'stories_cta_label' => 'Read all stories', 'stories_cta_url' => '/partnerships',
        ]]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the section in the school editor.
    }
};
