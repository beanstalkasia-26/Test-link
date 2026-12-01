<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Our Consulting Services" follows its design: scrolling tabs over a carousel of outlined cards. The text is
 * marked SAMPLE until the real services are supplied. The earlier placeholder block is hidden.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'research-and-consultancy/consultancy')->first();
        $old = $page?->sections()->where('type', 'intro')->get()
            ->first(fn ($section): bool => ($section->data['heading'] ?? '') === 'Our Consulting Services');
        if (! $old) {
            return;
        }

        $card = fn (int $i): array => [
            'icon' => null, 'title' => 'SAMPLE – Consulting service '.$i,
            'text' => 'SAMPLE – replace with a short description of this service, the problems it solves and what the client receives.',
        ];

        DB::transaction(function () use ($page, $old, $card): void {
            $page->sections()->create([
                'type' => 'card_tabs', 'is_visible' => true, 'sort_order' => $old->sort_order,
                'data' => [
                    'layout' => 'carousel', 'heading' => 'Our Consulting Services',
                    'body' => 'SAMPLE – replace with a short introduction to the consulting services NAMTECH offers to industry.',
                    'tabs' => array_map(fn (int $t): array => [
                        'label' => 'SAMPLE – Service area '.$t,
                        'cards' => array_map($card, range(1, 6)),
                    ], range(1, 6)),
                ],
            ]);
            $old->update(['is_visible' => false]);
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier block is hidden and can be switched back on in the editor.
    }
};
