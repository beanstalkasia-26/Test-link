<?php

use App\Models\Media;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\Program;
use App\Services\MediaUploader;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the ITEES and Purdue University Northwest logos with the files supplied by the client, everywhere the
 * old logos were used. The old files stay in the media library.
 */
return new class extends Migration
{
    private const Logos = ['itees' => 'ITEES, Singapore', 'purdue-university-northwest' => 'Purdue University Northwest'];

    public function up(): void
    {
        // A fresh or test database has no partners to update.
        if (! Partner::query()->where('slug', 'itees')->whereNotNull('logo_id')->exists()) {
            return;
        }

        $swap = [];
        foreach (self::Logos as $slug => $name) {
            $partner = Partner::query()->where('slug', $slug)->first();
            if (! $partner) {
                continue;
            }
            $file = $slug.'-logo-client.jpg';
            $media = Media::query()->where('original_name', $file)->first()
                ?? app(MediaUploader::class)->storePath(database_path('seeders/assets/logos/partners/'.$slug.'-v2.jpg'), $file, ['alt' => $name.' logo'], sync: true);
            if ($partner->logo_id && $partner->logo_id !== $media->id) {
                $swap[$partner->logo_id] = $media->id;
            }
            $partner->update(['logo_id' => $media->id]);
        }

        DB::transaction(function () use ($swap): void {
            $replace = function (array $data) use ($swap): array {
                array_walk_recursive($data, function (&$value, $key) use ($swap): void {
                    if ($key === 'logo' && is_numeric($value) && isset($swap[(int) $value])) {
                        $value = $swap[(int) $value];
                    }
                });

                return $data;
            };
            foreach (PageSection::query()->get() as $section) {
                $data = $replace($section->data ?? []);
                if ($data !== ($section->data ?? [])) {
                    $section->update(['data' => $data]);
                }
            }
            foreach (Program::query()->get() as $program) {
                $details = $replace($program->details ?? []);
                if ($details !== ($program->details ?? [])) {
                    $program->update(['details' => $details]);
                }
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier logos are still in the media library and can be chosen again.
    }
};
