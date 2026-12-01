<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Outreach, "Support & Partnership Opportunities": the six cards from the design, in three columns and two rows.
 * The section's heading and introduction stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->where('path', 'school-of-technical-education/outreach')->first()
            ?->sections()->where('type', 'card_grid')->get()
            ->first(fn ($s): bool => ($s->data['style'] ?? '') === 'joined_light');
        // A fresh or test database has no such section.
        if (! $section) {
            return;
        }

        $cards = [
            ['plant', 'Infrastructure & labs Sponsorship', 'Support the development of advanced labs, smart classrooms, EV training facilities, and Lab on Wheels to provide students with industry-relevant, hands-on learning experiences.'],
            ['pencilRuler', 'Phygital Training Program Sponsorship', 'Sponsor student cohorts through NAMTECH’s Phygital Learning Program, enabling access to digital learning platforms, simulations, and practical training.'],
            ['globeCap', 'Serve India Fellowship Sponsorship', 'Fund fellowships for professionals working with government ITIs to mentor faculty, strengthen institutions, and improve student learning outcomes.'],
            ['cubeCap', 'Skill Development & Employability Programs', 'Support specialized training, industry immersion, placement readiness initiatives, and soft skills programs that prepare students for successful careers.'],
            ['ideaFlow', 'Adopt-an-ITI / Hub & Spoke Model', 'Partner with one or more ITIs to strengthen infrastructure, faculty capability, and student outcomes through NAMTECH’s Hub & Spoke model.'],
            ['ideaBolt', 'Corporate CSR Projects & Impact Funding', 'Collaborate on customized CSR initiatives with measurable outcomes, transparent reporting, and long-term community impact.'],
        ];

        $section->update(['data' => array_merge($section->data, [
            'columns' => '3',
            'cards' => array_map(fn (array $c): array => ['icon' => $c[0], 'title' => $c[1], 'body' => $c[2], 'link_url' => null], $cards),
        ])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier cards can be restored from the page's revision history.
    }
};
