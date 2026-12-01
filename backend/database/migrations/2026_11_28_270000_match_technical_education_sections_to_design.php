<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * School of Technical Education, section by section against its design: no tag in the banner; partner heading
 * with its tag, introduction and button; no button beside Upcoming Events; awards listed by year with a
 * trophy; and an introduction in place of the button on "Connect with our Team".
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        $partners = $page?->sections()->where('type', 'media_cards')->get()
            ->first(fn ($s): bool => ($s->data['layout'] ?? '') === 'partners');
        // A fresh or test database has nothing to correct.
        if (! $partners) {
            return;
        }

        DB::transaction(function () use ($page, $partners): void {
            $change = function (string $type, Closure $values) use ($page): void {
                foreach ($page->sections()->where('type', $type)->get() as $section) {
                    $section->update(['data' => array_merge($section->data, $values($section->data))]);
                }
            };
            $change('page_hero', fn (): array => ['eyebrow' => null]);
            $change('events_carousel', fn (): array => ['cta_label' => null, 'cta_url' => null]);
            $change('achievements', fn (array $data): array => ['items' => array_map(fn (int $i, array $item): array => array_merge($item, [
                'value' => (string) (2026 - $i), 'title' => 'Lorem ipsum, '.(2026 - $i), 'icon' => 'trophy',
            ]), array_keys($data['items'] ?? []), $data['items'] ?? [])]);
            $change('contact_band', fn (array $data): array => [
                'body' => ($data['body'] ?? null) ?: 'SAMPLE – replace with a short invitation to contact the School’s team.',
                'cta_label' => null, 'cta_url' => null,
            ]);
            $partners->update(['data' => array_merge($partners->data, [
                'eyebrow' => 'Partnerships',
                'body' => 'SAMPLE – replace with a short introduction to the School’s industry and academic partnerships.',
                'cta_label' => 'Partnerships at NAMTECH', 'cta_url' => '/partnerships',
            ])]);
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier values can be restored from a database backup.
    }
};
