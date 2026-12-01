<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * "Support & Partnership Opportunities" on the Outreach page, as in the design supplied: its tag, introduction,
 * six card titles, texts and icons.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->where('path', 'school-of-technical-education/outreach')->first()
            ?->sections()->where('type', 'card_grid')->first();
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
            'eyebrow' => 'Partnerships Opportunities',
            'body' => "NAMTECH School of Technical Education invites industry leaders, corporates, and CSR foundations to partner with us in transforming technical education and empowering underprivileged youth across India.\n\nWe offer multiple meaningful collaboration models that deliver measurable social impact while providing strategic value to your organization.",
            'cards' => array_map(fn (array $c): array => ['icon' => $c[0], 'title' => $c[1], 'body' => $c[2], 'link_url' => null], $cards),
        ])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier text can be restored from a database backup.
    }
};
