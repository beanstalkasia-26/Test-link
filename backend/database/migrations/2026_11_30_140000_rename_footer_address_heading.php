<?php

use App\Models\Setting;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The footer's address heading reads "Campus Address:".
 */
return new class extends Migration
{
    public function up(): void
    {
        $setting = Setting::query()->where('key', 'address_title')->first();
        if ($setting && $setting->value === 'Ahmedabad Campus:') {
            $setting->update(['value' => 'Campus Address:']);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // The heading can be changed back in the site settings.
    }
};
