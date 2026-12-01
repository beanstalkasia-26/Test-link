<?php

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Program;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Items the check of the live site found were missed or left broken by the change list update.
 */
return new class extends Migration
{
    public function up(): void
    {
        $school = School::query()->where('slug', 'school-of-manufacturing-technologies')->first();
        // A fresh or test database has nothing to correct.
        if (! $school || ! Page::query()->where('path', 'admissions')->exists()) {
            return;
        }

        foreach ($school->sections()->get() as $section) {
            $data = $section->data;
            if ($section->type === 'media_cards' && ($data['layout'] ?? null) === 'labs') {
                $data['heading'] = 'WorldSkills-Aligned Experiential Laboratories';
            }
            if ($section->type === 'pillars' && isset($data['items'][1])) {
                $data['items'][1]['text'] = 'Technology creates value when it works at scale. NAMTECH’s focus on heavy-industries enables application of smart technologies to the complex industrial assets, for national growth.';
            }
            // The executive program is unpublished, so its card would lead nowhere.
            foreach ($section->type === 'media_cards' ? ($data['items'] ?? []) : [] as $i => $item) {
                if (($item['link_url'] ?? '') === '/programs/ipmpx-smart-manufacturing') {
                    $data['items'][$i]['_hidden'] = true;
                }
            }
            $section->update(['data' => $data]);
        }

        // The admissions enquiry form was removed, so buttons that jumped to it open the admissions portal.
        foreach (PageSection::query()->where('type', 'page_hero')->get() as $section) {
            if (in_array($section->data['cta_url'] ?? '', ['#enquire', '/admissions#enquire'], true)) {
                $section->update(['data' => array_merge($section->data, ['cta_url' => 'https://admissions.namtech.ac'])]);
            }
        }

        $program = Program::query()->where('slug', 'master-in-sustainability-engineering-and-management')->first();
        $details = $program?->details;
        if (isset($details['documents']['items'][0])) {
            $details['documents']['items'][0]['text'] = '10th and 12th mark sheets, Graduation marksheet & passing certificate, Post-graduation marksheet & passing certificate (if applicable)';
            $program->update(['details' => $details]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; earlier versions can be restored from a database backup.
    }
};
