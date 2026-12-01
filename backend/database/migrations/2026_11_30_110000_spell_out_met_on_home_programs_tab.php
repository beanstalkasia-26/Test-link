<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The home page's "MET Programs" tab is written in full.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->whereIn('path', ['', '/', 'home'])->first()?->sections()->where('type', 'academics_tabs')->first();
        if ($section && ($section->data['programs_label'] ?? '') === 'MET Programs') {
            $section->update(['data' => array_merge($section->data, ['programs_label' => 'Manufacturing Engineering Technology (MET) Programs'])]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // The label can be changed back in the editor.
    }
};
