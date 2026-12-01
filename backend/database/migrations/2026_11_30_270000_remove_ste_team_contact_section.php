<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * School of Technical Education: removes the "Connect with our Team" section.
 */
return new class extends Migration
{
    public function up(): void
    {
        Page::query()->where('path', 'school-of-technical-education')->first()
            ?->sections()->where('type', 'contact_band')->get()
            ->filter(fn ($section): bool => ($section->data['heading'] ?? null) === 'Connect with our Team')
            ->each->delete();

        ContentCache::flush();
    }

    public function down(): void
    {
        // Add the section again in the page editor.
    }
};
