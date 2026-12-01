<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * On the School of Technical Education, the Overview text sits below its heading across the full width.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->where('path', 'school-of-technical-education')->first()?->sections()->where('type', 'intro')->get()
            ->first(fn ($s): bool => ($s->data['heading'] ?? '') === 'Overview');
        $section?->update(['data' => array_merge($section->data, ['align' => 'stacked'])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // The layout can be changed back in the editor.
    }
};
