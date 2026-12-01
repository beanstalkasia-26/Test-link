<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The ITEES text on the School of Technical Education sits under its heading in two columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->where('path', 'school-of-technical-education')->first()?->sections()->where('type', 'intro')->get()
            ->first(fn ($s): bool => str_starts_with($s->data['heading'] ?? '', 'ITE Education Services'));
        $section?->update(['data' => array_merge($section->data, ['align' => 'columns'])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // The layout can be changed back in the editor.
    }
};
