<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/** Section colours and the split lab hero, as drawn in the design. Existing copy is left untouched. */
return new class extends Migration
{
    public function up(): void
    {
        $this->edit('academics/pedagogy', function (string $type, array $data): array {
            if ($type === 'intro') {
                $data['tone'] = 'light';
            }
            if ($type === 'media_cards' && ($data['layout'] ?? null) === 'horizontal') {
                $data['tone'] = 'lavender';
            }
            if ($type === 'stat_cards') {
                $data['tone'] = 'white';
            }
            if ($type === 'cta_band' && empty($data['body'])) {
                $data['body'] = 'SAMPLE – One or two lines inviting students to explore the programs.';
            }

            return $data;
        });

        $this->edit('academics/labs-and-infrastructure/additive-manufacturing-and-precision-engineering-lab', function (string $type, array $data): array {
            if ($type === 'page_hero') {
                $data['layout'] = null;
                if (empty($data['meta'])) {
                    $data['meta'] = [
                        ['icon' => 'factory', 'text' => 'SAMPLE – Lab established'],
                        ['icon' => 'calendar', 'text' => 'SAMPLE – Timings / access'],
                        ['icon' => 'pin', 'text' => 'SAMPLE – Lab location'],
                    ];
                }
            }
            if ($type === 'card_grid') {
                $data['tone'] = 'lavender';
            }

            return $data;
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; each setting can be changed in the CMS.
    }

    private function edit(string $path, Closure $change): void
    {
        $page = Page::query()->where('path', $path)->first();
        foreach ($page?->sections()->get() ?? [] as $section) {
            $section->update(['data' => $change($section->type, $section->data ?? [])]);
        }
    }
};
