<?php

use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const Old = 'Dept of Mechanical Engineering, Massachusetts Institute of Technology';

    private const New = 'Massachusetts Institute of Technology (Department of Mechanical Engineering)';

    public function up(): void
    {
        $this->replace(self::Old, self::New);
    }

    public function down(): void
    {
        $this->replace(self::New, self::Old);
    }

    private function replace(string $from, string $to): void
    {
        PageSection::query()->where('type', 'card_grid')->get()->each(function (PageSection $section) use ($from, $to): void {
            $data = $section->data;
            $changed = false;
            foreach ($data['cards'] ?? [] as $i => $card) {
                if (($card['title'] ?? null) === $from) {
                    $data['cards'][$i]['title'] = $to;
                    $changed = true;
                }
            }
            if ($changed) {
                $section->update(['data' => $data]);
                ContentCache::flush();
            }
        });
    }
};
