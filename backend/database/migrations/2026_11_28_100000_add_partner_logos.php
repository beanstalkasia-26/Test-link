<?php

use App\Models\Media;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PartnershipCategory;
use App\Models\Program;
use App\Services\MediaUploader;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * Partner logos: MIT as supplied by the client, the rest from namtech.ac/partnership, all on one canvas size.
 */
return new class extends Migration
{
    private const Names = [
        'mit' => 'Massachusetts Institute of Technology', 'carnegie-mellon-university' => 'Carnegie Mellon University', 'iit-roorkee' => 'IIT Roorkee',
        'tum-asia' => 'TUM Asia', 'purdue-university-northwest' => 'Purdue University Northwest', 'itees' => 'ITEES, Singapore',
        'siemens' => 'Siemens', 'abb' => 'ABB', 'amns-india' => 'AM/NS India', 'schneider-electric' => 'Schneider Electric', 'festo' => 'Festo',
        'micron' => 'Micron', 'cisco' => 'Cisco', 'asdc' => 'ASDC', 'icici-foundation' => 'ICICI Foundation', 'rockwell-automation' => 'Rockwell Automation',
        'analog-devices' => 'Analog Devices', 'fanuc' => 'FANUC', 'lt-heavy-engineering' => 'L&T Heavy Engineering', 'hi-tech-pipes' => 'Hi-Tech Pipes',
        'surya-roshni' => 'Surya Roshni', 'kpmg-in-india' => 'KPMG in India', 'ntpc' => 'NTPC', 'amdec' => 'ArcelorMittal Design and Engineering Centre',
    ];

    private const Academic = ['mit', 'carnegie-mellon-university', 'iit-roorkee', 'tum-asia', 'purdue-university-northwest', 'itees'];

    public function up(): void
    {
        // A fresh or test database has no partners to update.
        if (! Partner::query()->where('slug', 'mit')->exists()) {
            return;
        }

        $this->purdue();
        $logos = [];
        foreach (self::Names as $slug => $name) {
            $file = $slug.'-logo-2026.jpg';
            $media = Media::query()->where('original_name', $file)->first()
                ?? app(MediaUploader::class)->storePath(database_path('seeders/assets/logos/partners/'.$slug.'.jpg'), $file, ['alt' => $name.' logo'], sync: true);
            $logos[$slug] = $media->id;
            Partner::query()->where('slug', $slug)->first()?->update(['logo_id' => $media->id]);
        }

        $this->academicStrip($logos);
        $this->programCards($logos);
        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; earlier versions can be restored from a database backup.
    }

    private function purdue(): void
    {
        if (Partner::query()->where('slug', 'purdue-university-northwest')->exists()) {
            return;
        }
        $entries = json_decode((string) file_get_contents(database_path('seeders/assets/content-2026-11/partners.json')), true, flags: JSON_THROW_ON_ERROR);
        $entry = collect($entries)->first(fn (array $e) => str_contains($e['name'], 'Purdue'));
        $partner = new Partner([
            'partnership_category_id' => PartnershipCategory::query()->where('slug', 'academic')->value('id'),
            'name' => 'Purdue University Northwest', 'slug' => 'purdue-university-northwest', 'summary' => $entry['text'] ?? null, 'is_featured' => false, 'sort_order' => 4,
        ]);
        $partner->forceFill(['status' => 'published', 'published_at' => now()])->save();
    }

    /** The academic partnerships page shows academic partners in its logo row. */
    private function academicStrip(array $logos): void
    {
        $section = Page::query()->where('path', 'partnerships/academic')->first()?->sections()->where('type', 'logo_strip')->first();
        $section?->update(['data' => array_merge($section->data, [
            'category' => 'academic',
            'custom_logos' => array_map(fn (string $slug): array => ['logo' => $logos[$slug], 'name' => self::Names[$slug]], self::Academic),
        ])]);
    }

    /** Program partner cards that name one organisation show its logo instead of initials. */
    private function programCards(array $logos): void
    {
        $matches = [
            'Massachusetts Institute of Technology' => 'mit', 'TUM' => 'tum-asia', 'Carnegie Mellon' => 'carnegie-mellon-university',
            'Purdue' => 'purdue-university-northwest', 'ITEES' => 'itees', 'KPMG' => 'kpmg-in-india', 'Micron' => 'micron', 'ABB' => 'abb',
        ];
        foreach (Program::query()->get() as $program) {
            $details = $program->details ?? [];
            $changed = false;
            foreach ($details['partners']['items'] ?? [] as $i => $item) {
                $title = (string) ($item['title'] ?? '');
                $needle = collect(array_keys($matches))->first(fn (string $n) => preg_match('/\b'.preg_quote($n, '/').'\b/', $title) === 1);
                if ($needle && ! Str::contains($title, [',  ', ' and ABB', 'Siemens'])) {
                    $details['partners']['items'][$i]['logo'] = $logos[$matches[$needle]];
                    $changed = true;
                }
            }
            if ($changed) {
                $program->update(['details' => $details]);
            }
        }
    }
};
