<?php

use App\Models\Page;
use App\Models\Program;
use App\Models\Statistic;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admissions, following its design: the banner figures are set large, the process is a numbered timeline and
 * Education Loan Assistance has one tab per lender, as on the master program pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'admissions')->first();
        $lenders = Program::query()->where('slug', 'master-in-sustainability-engineering-and-management')->first()?->details['loans']['providers'] ?? [];
        // A fresh or test database has nothing to restyle.
        if (! $page) {
            return;
        }

        DB::transaction(function () use ($page, $lenders): void {
            $hero = $page->sections()->where('type', 'page_hero')->first();
            if ($hero && ! empty($hero->data['meta'])) {
                foreach ([['6', 'Programs'], ['100%', 'Placement assistance'], ['400+', 'Students']] as $i => [$value, $label]) {
                    Statistic::query()->updateOrCreate(['group' => 'admissions', 'label' => $label], ['value' => $value, 'is_approved' => true, 'sort_order' => $i]);
                }
                $hero->update(['data' => array_merge($hero->data, ['meta' => [], 'statistics_group' => 'admissions'])]);
            }

            $steps = $page->sections()->where('type', 'steps')->first();
            $steps?->update(['data' => array_merge($steps->data, ['layout' => 'timeline'])]);

            $loans = $page->sections()->where('type', 'feature_list')->first();
            if ($loans && $lenders) {
                $loans->update(['data' => array_merge($loans->data, [
                    'tabs' => array_map(fn (array $lender): array => ['label' => $lender['name'], 'items' => $lender['items']], $lenders),
                ])]);
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier values can be restored from a database backup.
    }
};
