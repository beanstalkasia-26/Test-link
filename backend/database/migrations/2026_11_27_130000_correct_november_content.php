<?php

use App\Models\Centre;
use App\Models\Faculty;
use App\Models\Page;
use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Corrections found by checking every November 2026 content document against its page.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $this->timeline();
            $this->scholarshipEligibility();
            $this->computingCentre();
            $this->academicPartners();
            $this->technicalEducationPrograms();
            $this->averageSalary();
            $this->sustainabilityLabs();
            $this->roboticsFaculty();
            $this->aboutBanner();
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; earlier versions can be restored from a database backup.
    }

    private function timeline(): void
    {
        $years = [
            '2022' => ['Conception of NAMTECH to address the growing demand for future-ready Industry 4.0 & Industry 5.0 professionals', 'Setup of the transitory campus at IIT Gandhinagar'],
            '2023' => ['Launch of the School of Manufacturing Technologies', 'Launch of the International Professional Master Program (iPMP) in Smart Manufacturing', 'Welcoming of the inaugural cohort of 54 students', 'Signing of 20+ MoUs with leading industry players & academic institutions'],
            '2024' => ['Launch of three new MET Innovation Schools – School of Manufacturing Design & AI; School of Robotics; and School of Sustainability', 'Launch of three new iPMP programs – iPMP Semiconductor Manufacturing; iPMP Robotics; and iPMP Sustainability', 'Launch of International Professional Technologist Program (iPTP) in Automation for top-performing ITI and diploma graduates', 'iPMP students compete & win India’s first historic achievement at WorldSkills Lyon with India’s first medal in Industry 4.0', '100% placement for Cohort of 2023-24; highest package of 13.17 LPA'],
            '2025' => ['Launch of three MET Innovation Centers - Centre of Excellence (CoE) in Automotive Engineering; Center of Advanced Computing & AI; and Center of Management Studies', 'Launch of International Professional Master Program for Executives (iPMPx) in Smart Manufacturing', 'Receipt of Letter of Intent from UGC for recognition as a Deemed-to-be-University (Distinct Category)'],
            '2026' => ['Launch of fourth MET Innovation Center – Experiential Learning Center for Sustainable Energy & Circularity (ELC:SEC)', 'Commencement of operations at the 150-acre NAMTECH campus with its first building, MET Factory becoming operational'],
        ];
        $this->change($this->page('about'), 'timeline', function (array $data) use ($years): array {
            foreach ($data['items'] as $i => $item) {
                if (isset($years[$item['year']])) {
                    $data['items'][$i]['text'] = implode("\n", $years[$item['year']]);
                }
            }

            return $data;
        });
    }

    private function aboutBanner(): void
    {
        $this->change($this->page('about'), 'cta_band', fn (array $data): array => array_merge($data, [
            'body' => 'The pursuit of national aspirations such as Viksit Bharat 2047 and Net-Zero Bharat 2070 calls for closer collaboration across government, industry, and academia to translate technological advances into practical, scalable industrial applications. To advance these objectives, NAMTECH, under the leadership of the Ministry of Electronics & Information Technology (MeitY), is envisaging the Manufacturing Engineering Technology (MET) Platform.',
        ]));
    }

    private function scholarshipEligibility(): void
    {
        $titles = ['Education', 'Academic Record', 'Academic Standing'];
        $this->change($this->page('scholarships'), 'card_grid', function (array $data) use ($titles): array {
            foreach ($data['cards'] ?? [] as $i => $card) {
                if (empty($card['title']) && isset($titles[$i])) {
                    $data['cards'][$i]['title'] = $titles[$i];
                }
            }

            return $data;
        }, 1);
    }

    private function computingCentre(): void
    {
        $centre = Centre::query()->where('slug', 'centre-of-advanced-computing-ai')->first();
        $this->change($centre, 'video_feature', function (array $data): array {
            $paragraph = 'By bringing together academia, industry, startups, and government, we foster an ecosystem that accelerates innovation in intelligent manufacturing, robotics, semiconductors, sustainability, digital engineering, and smart infrastructure.';
            if (! str_contains($data['body'] ?? '', 'By bringing together academia')) {
                $data['body'] = str_replace(' Our mission extends beyond education', ' '.$paragraph.' Our mission extends beyond education', $data['body']);
            }

            return $data;
        });
    }

    private function academicPartners(): void
    {
        $entries = json_decode((string) file_get_contents(database_path('seeders/assets/content-2026-11/partners.json')), true, flags: JSON_THROW_ON_ERROR);
        $needles = ['Massachusetts' => 'Massachusetts', 'Carnegie' => 'Carnegie', 'Roorkee' => 'Roorkee', 'ITEES' => 'ITEES', 'Munich' => 'Munich', 'Purdue' => 'Purdue'];

        $this->change($this->page('partnerships/academic'), 'media_cards', function (array $data) use ($entries, $needles): array {
            if (($data['layout'] ?? null) !== 'story') {
                return $data;
            }
            foreach ($entries as $entry) {
                if (! $entry['academic']) {
                    continue;
                }
                $needle = collect($needles)->first(fn (string $n) => str_contains($entry['name'], $n));
                if (! $needle) {
                    continue;
                }
                $found = false;
                foreach ($data['items'] as $i => $item) {
                    if (str_contains($item['title'], $needle)) {
                        $data['items'][$i]['body'] = $entry['text'];
                        $found = true;
                    }
                }
                if (! $found) {
                    $data['items'][] = ['title' => $entry['name'], 'body' => $entry['text'], 'image' => $data['items'][0]['image']];
                }
            }

            return $data;
        });

        $this->change($this->page('partnerships/academic'), 'feature_list', function (array $data): array {
            $items = $data['tabs'][0]['items'] ?? [];
            if ($items && ! str_contains(json_encode($items), 'Roorkee')) {
                $data['tabs'][0]['items'][] = ['icon' => 'graduation', 'text' => 'Indian Institute of Technology (IIT), Roorkee'];
            }

            return $data;
        });
    }

    private function technicalEducationPrograms(): void
    {
        $this->change($this->page('school-of-technical-education'), 'programs_tabs', fn (array $data): array => array_merge($data, [
            'heading' => 'Programs Built for Impact',
            'summaries' => [
                ['program' => 'iptp-automation', 'text' => 'NAMTECH’s iPTP in Automation prepares ITI and Diploma graduates in PLCs, IoT, cyber-physical systems, and advanced pneumatics and hydraulics. Combining practice-led lab learning with core theory, the program builds the system-integration and data-visualization capabilities required for Industry 4.0.'],
                ['program' => 'iptp-industrial-robotics', 'text' => 'NAMTECH’s iPTP in Industrial Robotics prepares technical graduates to manage smart factories, autonomous systems, and AI-enabled robotics across logistics, healthcare, and advanced production environments. By pairing rigorous theoretical foundations with hands-on laboratory experience, students are equipped with the visualization and system-integration capabilities needed for Industry 4.0.'],
                ['program' => 'iptp-semiconductor-manufacturing', 'text' => 'NAMTECH’s iPTP in Semiconductor Manufacturing bridges the gap between technical education and high-tech Electronics System Design and Manufacturing (ESDM) careers. The curriculum combines deep theory with practical lab learning to develop the system integration and data visualization skills needed to lead and operate semiconductor units.'],
            ],
        ]));
    }

    private function averageSalary(): void
    {
        foreach (['iptp-automation', 'iptp-industrial-robotics', 'iptp-semiconductor-manufacturing'] as $slug) {
            $program = Program::query()->where('slug', $slug)->first();
            $details = $program?->details;
            $stats = $details['outcomes']['stats'] ?? [];
            if (! $stats || count($stats) >= 4 || str_contains(json_encode($stats), 'Average salary')) {
                continue;
            }
            $details['outcomes']['stats'][] = ['icon' => 'rupee', 'value' => '₹3.50L', 'label' => 'Average salary', 'text' => null];
            $program->update(['details' => $details]);
        }
    }

    private function sustainabilityLabs(): void
    {
        $listing = $this->page('academics/labs-and-infrastructure');
        if (! $listing) {
            return;
        }
        $labs = json_decode((string) file_get_contents(database_path('seeders/assets/content-2026-11/labs.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($labs as $lab) {
            if ($lab['group'] !== 'Sustainability & Energy') {
                continue;
            }
            $name = trim(preg_replace('/\s*\((Living Lab|Experiential Learning Lab)\)$/', '', $lab['name']));
            $page = $this->page($listing->path.'/'.Str::slug(str_replace('&', 'and', $name)));
            $this->change($page, 'card_grid', fn (array $data): array => array_merge($data, ['heading' => 'Our State-of-the-Art Facilities']));
        }
    }

    private function roboticsFaculty(): void
    {
        foreach (['dr-ashish-kumar-shukla' => 'IIT Indore', 'dr-anubhav-mishra' => 'IIT Kanpur'] as $slug => $institution) {
            $faculty = Faculty::query()->where('slug', $slug)->first();
            if ($faculty && empty($faculty->qualifications)) {
                $faculty->update(['qualifications' => [['title' => 'Ph.D.', 'institution' => $institution]]]);
            }
        }
    }

    private function page(string $path): ?Page
    {
        return Page::query()->where('path', $path)->first();
    }

    private function change(?Model $owner, string $type, Closure $change, int $index = 0): void
    {
        $section = $owner?->sections()->where('type', $type)->get()->sortBy('sort_order')->values()->get($index);
        $section?->update(['data' => $change($section->data ?? [])]);
    }
};
