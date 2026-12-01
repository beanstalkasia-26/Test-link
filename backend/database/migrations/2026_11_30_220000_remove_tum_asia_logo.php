<?php

use App\Models\Media;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Removes the TUM Asia logo everywhere it is shown. Text about the collaboration stays.
 * The image files remain in the media library.
 */
return new class extends Migration
{
    /** @var list<int> */
    private array $logos = [];

    public function up(): void
    {
        $this->logos = Media::query()->whereIn('original_name', ['tum-asia.jpg', 'tum-asia-logo-2026.jpg'])->pluck('id')->all();
        // A fresh or test database has no such images.
        if (! $this->logos) {
            return;
        }

        foreach (PageSection::query()->get() as $section) {
            $data = $this->strip($section->data ?? []);
            if ($data !== ($section->data ?? [])) {
                $section->update(['data' => $data]);
            }
        }

        foreach (Program::query()->get() as $program) {
            $details = $this->strip($program->details ?? []);
            if ($details !== ($program->details ?? [])) {
                $program->update(['details' => $details]);
            }
        }

        Partner::query()->whereIn('logo_id', $this->logos)->get()->each->update(['logo_id' => null]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Choose the logo again from the media library.
    }

    /**
     * Rows in a logo list are dropped; cards that also carry text only lose their logo.
     */
    private function strip(array $data): array
    {
        foreach ($data as $key => $value) {
            if (! is_array($value)) {
                continue;
            }

            if (in_array($key, ['logos', 'custom_logos'], true)) {
                $data[$key] = array_values(array_filter($value, fn ($row): bool => ! is_array($row)
                    || (! $this->isLogo($row['logo'] ?? null) && ! $this->isLogo($row['image'] ?? null))));

                continue;
            }

            if ($this->isLogo($value['logo'] ?? null)) {
                $value['logo'] = null;
            }

            $data[$key] = $this->strip($value);
        }

        return $data;
    }

    private function isLogo(mixed $id): bool
    {
        return is_numeric($id) && in_array((int) $id, $this->logos, true);
    }
};
