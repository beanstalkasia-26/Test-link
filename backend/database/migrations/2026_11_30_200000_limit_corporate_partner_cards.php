<?php

use App\Models\Page;
use App\Models\Partner;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The partner cards on the Corporate Partnerships page show the same ten partners as its logo row, in order.
 */
return new class extends Migration
{
    private const Partners = [
        'kpmg-in-india', 'ntpc', 'amdec', 'surya-roshni', 'hi-tech-pipes', 'fanuc', 'analog-devices',
        'rockwell-automation', 'icici-foundation', 'asdc',
    ];

    public function up(): void
    {
        $section = Page::query()->where('path', 'partnerships/corporate')->first()
            ?->sections()->where('type', 'partners_showcase')->first();
        // A fresh or test database has no such partners.
        if (! $section || Partner::query()->whereIn('slug', self::Partners)->count() < count(self::Partners)) {
            return;
        }

        $section->update(['data' => array_merge($section->data, [
            'show_stories' => true,
            'only' => array_map(fn (string $slug): array => ['partner' => $slug], self::Partners),
            // The cards follow this order rather than the partners' general order.
            'story_images' => [], 'ordered' => true,
        ])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Clear "Show only these partners" in the editor to show every partner again.
    }
};
