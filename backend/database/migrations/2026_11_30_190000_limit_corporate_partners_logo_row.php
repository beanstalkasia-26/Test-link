<?php

use App\Models\Page;
use App\Models\Partner;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The logo row on the Corporate Partnerships page shows the ten partners named by the client, in that order.
 */
return new class extends Migration
{
    private const Partners = [
        'kpmg-in-india' => 'KPMG India', 'ntpc' => 'NTPC', 'amdec' => 'ArcelorMittal Design and Engineering Centre',
        'surya-roshni' => 'Surya Roshni', 'hi-tech-pipes' => 'Hi-Tech Pipes', 'fanuc' => 'FANUC', 'analog-devices' => 'Analog Devices',
        'rockwell-automation' => 'Rockwell Automation', 'icici-foundation' => 'ICICI Foundation', 'asdc' => 'ASDC',
    ];

    public function up(): void
    {
        $section = Page::query()->where('path', 'partnerships/corporate')->first()?->sections()->where('type', 'logo_strip')->first();
        $logos = Partner::query()->whereIn('slug', array_keys(self::Partners))->whereNotNull('logo_id')->pluck('logo_id', 'slug');
        // A fresh or test database has no partner logos to show.
        if (! $section || $logos->count() < count(self::Partners)) {
            return;
        }

        $section->update(['data' => array_merge($section->data, [
            'custom_logos' => array_map(
                fn (string $slug, string $name): array => ['logo' => $logos[$slug], 'name' => $name],
                array_keys(self::Partners), self::Partners,
            ),
        ])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Clear the custom logos in the editor to show every corporate partner again.
    }
};
