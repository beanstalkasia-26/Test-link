<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Academic Partnerships: removes the made-up figures from the collaboration cards. Real ones can be added in the editor.
 */
return new class extends Migration
{
    private const Samples = ['14', '93%', '879+'];

    public function up(): void
    {
        $sections = Page::query()->where('path', 'partnerships/academic')->first()?->sections()->where('type', 'media_cards')->get() ?? [];

        foreach ($sections as $section) {
            $data = $section->data;
            foreach ($data['items'] ?? [] as $i => $item) {
                if (array_column($item['metrics'] ?? [], 'value') === self::Samples) {
                    $data['items'][$i]['metrics'] = [];
                    unset($data['items'][$i]['sample_metrics']);
                }
            }
            if ($data !== $section->data) {
                $section->update(['data' => $data]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Add figures again in the page editor.
    }
};
