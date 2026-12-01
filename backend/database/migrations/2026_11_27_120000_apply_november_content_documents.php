<?php

use App\Models\Centre;
use App\Models\Leader;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Program;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Page copy from the content documents supplied in November 2026.
 * Records are matched by path, slug and section type; anything the documents do not cover is left as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $this->about();
            $this->metPlatform();
            $this->technicalEducation();
            $this->scholarships();
            $this->management();
            $this->computingCentre();
            $this->designSchool();
            $this->programs();
            $this->partners();
            $this->labs();
            $this->linkLabCards();
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; earlier versions can be restored from a database backup.
    }

    private function about(): void
    {
        $page = $this->page('about');
        if (! $page) {
            return;
        }

        $this->edit($page, 'page_hero', 0, ['body' => 'NAMTECH (New Age Makers’ Institute of Technology), a not-for-profit educational initiative by ArcelorMittal Nippon Steel India, is India’s first Manufacturing Engineering Technology (MET) institute. Aligned with the nation’s “Make in India” and “Viksit Bharat 2047” goals, NAMTECH aims to accelerate the country’s industrial transformation by equipping students with advanced, experiential programs and promoting responsible technology to build a sustainable, innovative future. Besides being a first-of-its-kind industry-integrated institution, NAMTECH is also the convenor, catalyst and founding member of the Manufacturing Engineering Technology (MET) Platform.']);
        $this->edit($page, 'image_statement', 0, ['heading' => 'From Talent Development to National Impact']);
        $this->edit($page, 'image_statement', 1, ['heading' => null, 'body' => 'Be India’s reference institution for Manufacturing Engineering Technology (MET), developing skilled, innovative and values-driven talent to advance Viksit Bharat and Net Zero 2070.']);
        $this->edit($page, 'image_statement', 2, ['heading' => null, 'body' => "Build Talent: Future-ready talent for India’s manufacturing future\nDrive Excellence: Applied innovation for real-world industrial challenges\nScale Impact: Taking world-class skills and capabilities across India"]);

        $this->edit($page, 'value_list', 0, [
            'body' => 'We hold ourselves to the highest standards of impact, rigor, and moral responsibility, ensuring that our institutional framework serves as a benchmark for modern engineering and technical education.',
            'items' => $this->rows('people', [
                'Professional and Academic Integrity' => 'We maintain total commitment to operational rigor, intellectual honesty, and objective truth in all research, teaching, and industrial collaborations.',
                'Ethical Behavior' => 'Our decisions are guided by uncompromising character, complete operational transparency, and a profound respect for society and human dignity.',
                'Responsible Academia' => 'We align academic practice with real-world industry needs, best practices and actionable outcomes.',
                'Sustainability' => 'NAMTECH believes in engineering with a conscience and building solutions that protect our planet while scaling our economy.',
            ], 'text'),
        ]);

        $years = [
            '2022' => ['Conception of NAMTECH to address the growing demand for future-ready Industry 4.0 and Industry 5.0 professionals', 'Setup of the transitory campus at IIT Gandhinagar'],
            '2023' => ['Launch of the School of Manufacturing Technologies', 'Launch of the International Professional Master Program (iPMP) in Smart Manufacturing', 'Welcoming of the inaugural cohort of 54 students', 'Signing of 20+ MoUs with leading industry players and academic institutions'],
            '2024' => ['Launch of three new MET Innovation Schools: Manufacturing Design & AI, Robotics, and Sustainability', 'Launch of three new iPMP programs: Semiconductor Manufacturing, Robotics, and Sustainability', 'Launch of the International Professional Technologist Program (iPTP) in Automation for top-performing ITI and diploma graduates', 'Historic achievement at WorldSkills Lyon with India’s first medal in Industry 4.0', '100% placement for the Cohort of 2023–24; highest package of 13.17 LPA'],
            '2025' => ['Launch of three MET Innovation Centers: Center of Excellence in Automotive Engineering, Center of Advanced Computing & AI, and Center of Management Studies', 'Launch of the International Professional Master Program for Executives (iPMPx) in Smart Manufacturing', 'Receipt of the Letter of Intent from UGC for recognition as a Deemed-to-be-University (Distinct Category)'],
            '2026' => ['Launch of the fourth MET Innovation Center: Experiential Learning Center for Sustainable Energy & Circularity (ELC:SEC)', 'Commencement of operations at the 150-acre NAMTECH campus with its first building, the MET Factory, becoming operational'],
        ];
        $this->change($page, 'timeline', 0, function (array $data) use ($years): array {
            $data['body'] = 'Born from a vision to transform engineering education and accelerate India’s industrial future, NAMTECH is building a new generation of industry-ready engineers. Our journey is one of innovation, industry collaboration, and a commitment to shaping the future of manufacturing and technology.';
            foreach ($data['items'] as $i => $item) {
                if (isset($years[$item['year']])) {
                    $data['items'][$i]['title'] = $item['year'];
                    $data['items'][$i]['text'] = implode("\n", $years[$item['year']]);
                }
            }

            return $data;
        });

        $this->edit($page, 'tabs', 0, ['tabs' => [
            ['label' => 'AM/NS India', 'title' => null, 'body' => '<p>ArcelorMittal Nippon Steel India (AM/NS India) is a joint venture between ArcelorMittal and Nippon Steel, two of the world’s leading steel manufacturing organizations. A leading integrated flat carbon steel producer in India, the company has a crude steel capacity of 9 million tons per annum with state-of-the-art downstream facilities. It produces a fully diversified range of flat steel products, including value-added steel, and has a pellet capacity of 20 million tons. The company is also setting up an 8.2 million tons per annum integrated steel plant in Andhra Pradesh. ArcelorMittal Nippon Steel India currently stands as the only integrated steel company in the country to have received the Green Steel Certificate from the Ministry of Steel.</p><p>For more information, please visit <a href="https://www.amns.in">www.amns.in</a>.</p>'],
            ['label' => 'Sanskardham', 'title' => null, 'body' => '<p>Sanskardham is an integrated educational institution rooted in the values of the traditional Gurukul system and guided by a vision of holistic development. Located in Ahmedabad, it brings together academic excellence, cultural values, technological innovation, environmental consciousness, and community engagement to nurture compassionate, competent, and responsible individuals. With a learning ecosystem spanning school education to higher education, Sanskardham is committed to shaping future leaders and responsible citizens who contribute meaningfully to society and nation-building.</p><p>For more information, please visit <a href="https://www.sanskardham.org">www.sanskardham.org</a>.</p>'],
        ]]);
        // The founder text now lives in the tabs above, so the old single-text block is switched off.
        $this->section($page, 'intro', 0)?->update(['is_visible' => false]);

        $band = $this->section($page, 'cta_band', 0);
        $story = $this->section($page, 'timeline', 0);
        if ($band && $story) {
            $page->sections()->where('sort_order', '>', $story->sort_order)->increment('sort_order');
            $band->update([
                'is_visible' => true,
                'sort_order' => $story->sort_order + 1,
                'data' => array_merge($band->data, [
                    'heading' => 'Built to Build India',
                    'body' => 'The pursuit of national aspirations such as Viksit Bharat 2047 and Net-Zero Bharat 2070 calls for closer collaboration across government, industry, and academia. To advance these objectives, NAMTECH, under the leadership of the Ministry of Electronics & Information Technology (MeitY), is envisaging the Manufacturing Engineering Technology (MET) Platform.',
                    'cta_label' => 'Read More',
                    'cta_url' => '/met-platform',
                ]),
            ]);
        }
    }

    private function metPlatform(): void
    {
        if (! $this->page('about') || $this->page('met-platform')) {
            return;
        }

        $page = Page::query()->create(['title' => 'MET Platform', 'slug' => 'met-platform', 'template' => 'default', 'status' => 'published', 'published_at' => now()]);
        $this->build($page, [
            ['page_hero', ['title' => 'MET Platform', 'body' => 'Bringing together Government, Industry, and Academia to Propel National Aspirations.', 'image' => 611]],
            ['intro', ['heading' => 'Built to Build India', 'body' => '<p>The pursuit of India’s ambitions of Viksit Bharat 2047 and Net-Zero Bharat 2070 calls for closer collaboration across government, industry, and academia to translate technological advances into practical, scalable industrial applications.</p><p>To advance these objectives, NAMTECH, under the leadership of the Ministry of Electronics & Information Technology (MeitY), is envisaging the Manufacturing Engineering Technology (MET) Platform.</p><p>The MET Platform seeks to bring together government, industry, and academia within a shared execution and governance framework to strengthen India’s manufacturing competitiveness by integrating engineering capability, technology adoption, and workforce readiness.</p><p>The MET Platform will also serve as an enabler of applied research, translational innovation, advanced skilling, and wider access to emerging technologies, with a particular focus on empowering MSMEs.</p>']],
            ['intro', ['heading' => 'First Convening of the MET Platform', 'tone' => 'light', 'body' => '<p>NAMTECH hosted the inaugural MET Roundtable on the theme of Talent & Capacity Building for Sustainable Manufacturing: Global Perspectives, Local Action under the aegis of the Ministry of Electronics & Information Technology (MeitY).</p><p>The roundtable was chaired by the Hon’ble Minister, Shri Ashwini Vaishnaw, and saw participation from over 30 industry and 10 academic partners, as well as a delegation from the Massachusetts Institute of Technology (MIT).</p>']],
            ['intro', ['heading' => 'Second Convening of the MET Platform', 'body' => '<p>At the India AI Impact Summit 2026, which took place at the iconic Bharat Mandapam in New Delhi, this convening was curated by NAMTECH under the leadership of the Ministry of Electronics & Information Technology (MeitY). It brought together academicians from the Massachusetts Institute of Technology (MIT), the Indian Institute of Technology Madras (IIT-M), and other prominent universities, alongside C-suite executives from companies including Microsoft India, Dell Technologies, Cisco India, Hitachi India, Tata Electronics, Rockwell Automation, Palo Alto Networks, PayPal, and Intel.</p><p>The strategic convening was chaired by the Union Minister for Electronics and Information Technology, Shri Ashwini Vaishnaw, and marked the launch of the White Paper Concept on “AI for Manufacturing Engineering Technology (AI-MET)” by the Hon’ble Minister.</p>']],
        ]);
    }

    private function technicalEducation(): void
    {
        $page = $this->page('school-of-technical-education');
        if (! $page) {
            return;
        }

        $this->edit($page, 'page_hero', 0, [
            'title' => 'Sharing Technology to Advance India’s Industrial Future.',
            'body' => 'At NAMTECH’s School of Technical Education, our mission is to train and transform India’s technician workforce into Industry 4.0-ready technologists. By bringing advanced technical training to ITI and polytechnic graduates, NAMTECH is helping build the technician workforce driving Viksit Bharat 2047.',
            'cta_label' => 'Explore Our Programs',
            'secondary_label' => 'Partner on Our Mission',
            'secondary_url' => '/partnerships',
        ]);

        $points = [
            'International Pedagogy' => 'Backed by our academic collaboration with ITE Education Services (ITEES), Singapore, a global leader in technical education, we ensure every program meets world-class standards of hands-on learning and certification.',
            'The “Sharing Technology” Initiative' => 'Extending high-end technical training to underserved communities through NAMTECH’s Hub-and-Spoke Model and our Moving Campus initiative.',
            'Vision 2047' => 'NAMTECH is helping build a future where every technician is a creator, problem-solver and a conscious technologist, fueling India’s ascent as a global manufacturing powerhouse.',
            'The Hub-and-Spoke Model' => 'Successfully piloted across 10 ITIs in the Mehsana district of Gujarat, and being implemented in the Surat, Visakhapatnam, and Rajkot ITI clusters, NAMTECH’s Hub-and-Spoke Model is delivering measurable improvements in learning and career outcomes.',
            'Nationwide Scale' => 'Anchored on this success, we are partnering with the Ministry of Skill Development and Entrepreneurship (MSDE) and state governments under the PM-SETU scheme to replicate this model across 500 ITIs in India over the next decade.',
        ];
        $list = '';
        foreach ($points as $label => $text) {
            $list .= '<li><strong>'.$label.':</strong> '.$text.'</li>';
        }
        $this->edit($page, 'intro', 0, ['heading' => 'Overview', 'body' => '<p>The School’s mission is straightforward: train and equip India’s technician workforce with advanced digital and technical skills, systems thinking, and a sense of ethical responsibility.</p><p>Through our flagship International Professional Technologist Program (iPTP) and our nationwide ITI Outreach Program, we bring experiential learning, automation, robotics, and smart manufacturing to students across India. We ensure that lack of access never stands in the way of true talent.</p><ul>'.$list.'</ul>']);

        $this->edit($page, 'video_feature', 0, [
            'heading' => 'Message From The Program Leader',
            'body' => '“The NAMTECH School of Technical Education stands committed to building an inclusive, skilled, and future-ready workforce that drives India’s journey toward Viksit Bharat 2047. Our programs, developed in partnership with ITE Education Services (ITEES), Singapore, leaders in the manufacturing industry, and technology experts, are rooted in experiential learning and global best practices.”',
        ]);

        $labs = [
            ['CAD Lab', 'Utilizes SolidWorks, AutoCAD, Fusion, and Siemens NX for design, simulation, and creating digital twins.', 610],
            ['Cyber-Physical Systems Lab', 'Features CPS4010 and MPS0404 setups dedicated to Industry 4.0 practical exploration.', 585],
            ['Electrical and Electronics Lab', 'Focuses on circuit simulation, in-circuit testing, and fault diagnosis.', 607],
            ['Hydraulics Lab', 'Covers fluid-driven power transmission designed for automation and smart manufacturing.', 598],
            ['Pneumatics Lab', 'Teaches compressed-air power systems essential for automated production.', 592],
            ['Precision Engineering and Additive Manufacturing Lab', 'Houses four 3D printing systems utilizing FDM, SLA, and DED technologies.', 605],
            ['Robotics Lab', 'Provides practical robotics learning and application tailored for modern manufacturing.', 604],
            ['Warehouse Automation Lab', 'Develops material handling solutions leveraging Automated Storage and Retrieval Systems (ASRS) alongside AGVs driven by ROS.', 599],
        ];
        $this->edit($page, 'media_cards', 0, [
            'heading' => 'Labs and Infrastructure',
            'body' => 'Equipped with state-of-the-art advanced laboratories, NAMTECH enables learners to master Industry 4.0 systems, processes, and practical expertise. Our graduates enter the workforce ready to pioneer advanced industrial solutions and navigate complex technical challenges driving India’s primary manufacturing sectors.',
            'items' => array_map(fn (array $lab): array => ['title' => $lab[0], 'body' => $lab[1], 'image' => $lab[2]], $labs),
        ]);

        $partners = $this->section($page, 'partners_showcase', 0);
        if ($partners && ! $page->sections()->where('type', 'intro')->get()->contains(fn ($s) => str_contains((string) ($s->data['heading'] ?? ''), 'ITEES'))) {
            $this->insertAfter($page, $partners->sort_order, 'intro', [
                'heading' => 'ITE Education Services (ITEES), Singapore',
                'body' => '<p>NAMTECH has collaborated with ITE Education Services (ITEES), Singapore, a pioneer in Technical and Vocational Education and Training (TVET), to strengthen and enhance its flagship initiatives.</p><p>Through this collaboration, NAMTECH has introduced the International Professional Technologist Program (iPTP) and expanded its Outreach Program, bringing global best practices in skills education to learners and institutions across India. Together, NAMTECH and ITEES have co-designed industry-relevant curricula, developed advanced training infrastructure at the NAMTECH campus, and established ITE-inspired labs in Industrial Training Institutes (ITIs) to create immersive, hands-on learning environments.</p><p>The partnership has also enabled NAMTECH to build a strong trainer ecosystem. NAMTECH’s trainers are master certified by ITEES and are further empowering government and ITI trainers to enhance the quality of vocational education across the country. Over the last two years, NAMTECH has trained more than 100 trainers and impacted over 3,600 learners through its programs.</p><p>This industry-led approach has translated into strong career outcomes, with NAMTECH students securing placements with salaries that are 50–60% higher than those typically offered to conventional ITI graduates.</p><p>Going forward, NAMTECH aims to deepen its collaboration with ITEES and establish more Centres of Excellence with institutions and organizations, creating a stronger talent pipeline and preparing a future-ready workforce for emerging industries.</p>',
            ]);
        }
    }

    private function scholarships(): void
    {
        $page = $this->page('scholarships');
        if (! $page) {
            return;
        }

        $this->edit($page, 'page_hero', 0, [
            'title' => 'Shaping leaders of India’s MET landscape through merit and skill',
            'body' => 'The world is running on smart factories, intelligent machines, and the engineers who build them. India is set to lead that charge. NAMTECH’s India MET Scholarship program reduces financial barriers for engineers by giving them direct access to NAMTECH’s world-class manufacturing and technology education. Shape the future of technology, and we will support your potential.',
            'eyebrow' => 'India Manufacturing Engineering Technology (MET) Scholarship',
            'cta_label' => 'Apply for Scholarship',
            'secondary_label' => 'Check Your Eligibility',
            'secondary_url' => '#eligibility',
        ]);
        // The new hero text replaces the old statement under it.
        $this->section($page, 'intro', 0)?->update(['is_visible' => false]);
        $this->edit($page, 'card_grid', 0, [
            'body' => 'Crafted for ambitious and high-achieving candidates, the India MET Scholarship ecosystem shapes forward-thinking and capable engineers, facilitating their entry into NAMTECH’s master’s programs. By making industry-aligned education accessible across rapidly expanding sectors, it prepares students to lead the future of technology and manufacturing.',
            'list_label' => 'Scholarships are available for all master’s programs:',
        ]);
        $this->edit($page, 'stat_cards', 0, [
            'body' => 'Financial standing should not dictate capability. Scholarships of up to 75% on tuition fees are awarded across these distinct categories.',
            'items' => [
                ['icon' => 'people', 'value' => 'Up to 75%', 'label' => 'Women in Tech: all female candidates'],
                ['icon' => 'rupee', 'value' => 'Up to 75%', 'label' => 'GATE-qualified candidates'],
                ['icon' => 'handshake', 'value' => 'Up to 75%', 'label' => 'Regional Diversity', 'text' => 'Candidates from Northeast India, Himachal Pradesh, Uttarakhand, and Jammu & Kashmir.'],
                ['icon' => 'people', 'value' => 'Up to 75%', 'label' => 'INI-qualified candidates'],
                ['icon' => 'handshake', 'value' => '50–75%', 'label' => 'Need-and-Merit-Based', 'text' => 'Based on academic excellence and financial need.'],
            ],
        ]);
        $this->edit($page, 'card_grid', 1, ['body' => 'To apply for the India MET Scholarship, you must meet the following baseline requirements:']);
        $this->section($page, 'card_grid', 1)?->update(['anchor' => 'eligibility']);
        $this->section($page, 'cta_band', 0)?->update(['is_visible' => true]);
    }

    private function management(): void
    {
        if ($page = $this->page('about/management-team')) {
            $this->edit($page, 'page_hero', 0, ['body' => 'Guided by experienced professionals with deep industry knowledge, NAMTECH’s leadership team drives the institution’s strategic vision as a leader in Industry 4.0 education. Their forward-thinking guidance ensures global relevance, ongoing future readiness, and tangible industry impact.']);
        }
    }

    private function computingCentre(): void
    {
        $centre = Centre::query()->where('slug', 'centre-of-advanced-computing-ai')->first();
        if (! $centre) {
            return;
        }

        $this->edit($centre, 'video_feature', 0, ['body' => '“The Center of Advanced Computing and Artificial Intelligence serves as a catalyst for transforming engineering, manufacturing, and technology through the responsible application of Artificial Intelligence, advanced computing, and data-driven innovation. In an era where AI is reshaping industries, economies, and societies, the Center is committed to developing future-ready talent, advancing interdisciplinary research, and delivering impactful solutions to real-world challenges. Our mission extends beyond education; we strive to create leaders who can harness AI to improve productivity, enable sustainable growth, solve complex industrial and societal problems and impact the growth of the nation through cutting-edge implementation of AI across various sectors, industry-integrated learning, applied research, and technology translation. The Center aims to bridge the gap between knowledge and implementation, empowering learners and organizations to lead the next wave of digital transformation while contributing to India’s vision of becoming a global leader in AI and advanced technologies.”']);
        $this->change($centre, 'media_cards', 1, function (array $data): array {
            $data['items'][0]['body'] = 'NAMTECH’s Advanced Computing and Artificial Intelligence Lab is a high-performance AI computing environment built for the demands of modern artificial intelligence. Equipped with NVIDIA GPUs based on the Ada architecture, Tensor Core acceleration, and substantial CPU and system memory to handle complex computing workflows, the facility enables everything from model training and large language model fine-tuning to real-time computer vision and generative and multimodal AI applications. Its strength lies in its flexibility and scale. Multiple experiments can run simultaneously across professional GPU nodes, while workloads that demand greater capacity can pool resources into a distributed computing environment. This gives learners and researchers access to research-scale AI infrastructure, delivering the high-performance computing capability required to move ambitious ideas from experimentation to implementation.';

            return $data;
        });
    }

    private function designSchool(): void
    {
        $school = School::query()->where('slug', 'school-of-manufacturing-design-ai')->first();
        if (! $school || $school->sections()->where('type', 'value_list')->exists()) {
            return;
        }

        $last = (int) $school->sections()->max('sort_order');
        $this->insertAfter($school, $last, 'value_list', [
            'heading' => 'Industry & Academic Partnerships',
            'body' => 'The School of Manufacturing Design and AI collaborates with leading industry and academic institutions to keep its programs aligned with evolving industrial challenges and emerging technological advancements. Partnerships span curriculum development, industry projects, internships, technology-enabled learning, and applied research across advanced manufacturing, design, and emerging technologies.',
            'items' => $this->rows('handshake', [
                'ArcelorMittal Design and Engineering Center (AMDEC) and AM/NS India' => 'AM/NS India is a founding partner behind NAMTECH. AMDEC has co-designed and co-delivers our Master’s in Heavy Industry Engineering and Management, offering teaching, research scoping, internships, paid industry residencies, and direct career pipelines.',
                'L&T Heavy Engineering' => 'Provides students with real-world exposure to large-scale heavy engineering manufacturing, equipment design, and fabrication practices.',
                'Siemens, ABB, FANUC, Rockwell Automation, Festo, and Schneider Electric' => 'Global automation leaders supporting our Smart Manufacturing labs with industrial robots, automation platforms, and didactic systems.',
                'Academic Powerhouses' => 'Partnerships with TUM Asia (Technical University of Munich), Purdue University Northwest with a 1+1 Master of Science pathway, Carnegie Mellon University, and MIT Mechanical Engineering provide global curriculum frameworks and academic benchmarking.',
            ], 'text'),
        ]);
    }

    private function programs(): void
    {
        $itees = 'ITEES, a global arm of Singapore’s premier technical and vocational education system, shares its expertise across 29 countries, shaping their workforce and industrial capabilities. NAMTECH and ITEES built a curriculum together that integrates Indian technologists into the same Industry 4.0 standards and elite postgraduate trajectory built by Singapore.';
        foreach (['iptp-automation', 'iptp-industrial-robotics', 'iptp-semiconductor-manufacturing'] as $slug) {
            $program = Program::query()->where('slug', $slug)->first();
            $details = $program?->details;
            foreach ($details['partners']['items'] ?? [] as $i => $item) {
                if (str_contains($item['title'] ?? '', 'ITEES')) {
                    $details['partners']['items'][$i]['text'] = $itees.' '.($item['text'] ?? '');
                    if (! str_starts_with($item['text'] ?? '', 'ITEES, a global arm')) {
                        $program->update(['details' => $details]);
                    }
                }
            }
        }

        $program = Program::query()->where('slug', 'master-in-data-analytics-and-artificial-intelligence')->first();
        $details = $program?->details;
        if (isset($details['labs']['items'][0]['text'])) {
            $extra = 'The lab is used for complex workloads such as medical diagnostic imaging, clinical NLP systems, and genomic pattern discovery. It also powers visual defect detection models on smart production lines, predictive maintenance frameworks, and LLM-driven enterprise copilots.';
            if (! str_contains($details['labs']['items'][0]['text'], 'medical diagnostic imaging')) {
                $details['labs']['items'][0]['text'] .= ' '.$extra;
                $program->update(['details' => $details]);
            }
        }
    }

    private function partners(): void
    {
        $texts = json_decode((string) file_get_contents(database_path('seeders/assets/content-2026-11/partners.json')), true, flags: JSON_THROW_ON_ERROR);
        $records = Partner::query()->get();

        foreach ($texts as $entry) {
            $key = $this->partnerKey($entry['name']);
            $record = $records->first(fn (Partner $p) => $this->partnerKey($p->name) === $key);
            $record?->update(['summary' => $entry['text']]);
        }

        $page = $this->page('partnerships/corporate');
        if (! $page) {
            return;
        }
        $this->change($page, 'faq', 0, function (array $data) use ($texts): array {
            $items = collect($data['items'] ?? []);
            foreach ($texts as $entry) {
                if ($entry['academic'] && $this->partnerKey($entry['name']) !== 'ntpc') {
                    continue;
                }
                $key = $this->partnerKey($entry['name']);
                $at = $items->search(fn (array $item) => $this->partnerKey($item['question']) === $key);
                $answer = '<p>'.e($entry['text']).'</p>';
                if ($at === false) {
                    $items->push(['question' => $entry['name'], 'answer' => $answer]);
                } else {
                    $items[$at] = array_merge($items[$at], ['answer' => $answer]);
                }
            }
            $data['items'] = $items->values()->all();

            return $data;
        });
    }

    private function partnerKey(string $name): string
    {
        $name = Str::lower(Str::ascii($name));
        foreach (['massachusetts' => 'mit', 'carnegie' => 'cmu', 'roorkee' => 'roorkee', 'ites' => 'itees', 'itees' => 'itees', 'munich' => 'tum', 'tum asia' => 'tum', 'purdue' => 'purdue', 'schneider' => 'schneider', 'amdec' => 'amdec', 'design and engineering' => 'amdec', 'am/ns' => 'amns', 'larsen' => 'lt', 'l&t' => 'lt', 'rockwell' => 'rockwell', 'analog' => 'analog', 'pipes' => 'hitech', 'surya' => 'surya', 'kpmg' => 'kpmg', 'icici' => 'icici', 'ntpc' => 'ntpc'] as $needle => $key) {
            if (str_contains($name, $needle)) {
                return $key;
            }
        }

        return preg_replace('/[^a-z]/', '', $name);
    }

    private function labs(): void
    {
        $listing = $this->page('academics/labs-and-infrastructure');
        if (! $listing) {
            return;
        }
        $labs = json_decode((string) file_get_contents(database_path('seeders/assets/content-2026-11/labs.json')), true, flags: JSON_THROW_ON_ERROR);
        $images = [
            'Smart Manufacturing' => [605, 598, 592, 585, 607, 599, 610],
            'Sustainability & Energy' => [589, 597, 593, 608, 589, 597, 593, 589, 597, 585, 587],
            'Robotics' => [604, 599, 606, 592],
            'Manufacturing Design & AI' => [600, 590, 608, 609],
            'Data Analytics & AI' => [595],
            'Automotive Engineering' => [594],
        ];
        $icons = ['bolt', 'gear', 'factory', 'flask', 'globe', 'leaf', 'chip'];
        $used = [];
        $cards = [];

        foreach ($labs as $order => $lab) {
            $group = $lab['group'];
            $index = $used[$group] = ($used[$group] ?? -1) + 1;
            $image = $images[$group][$index % count($images[$group])];
            $name = trim(preg_replace('/\s*\((Living Lab|Experiential Learning Lab)\)$/', '', $lab['name']));
            $name = $name === 'Additive Manufacturing and Precision Engineering Lab' ? 'Additive Manufacturing & Precision Engineering Lab' : $name;
            $slug = Str::slug(str_replace('&', 'and', $name));
            $intro = $lab['intro'][0] ?? '';
            $rest = implode(' ', array_slice($lab['intro'], 1));

            $why = [];
            $whyIntro = null;
            foreach ($lab['why'] as $i => $point) {
                if ($point['title'] === '') {
                    $whyIntro = $point['text'];
                } else {
                    $why[] = ['icon' => $icons[$i % count($icons)], 'title' => $point['title'], 'body' => $point['text']];
                }
            }

            $sections = [
                ['page_hero', ['eyebrow' => $group.' Labs', 'title' => $name, 'body' => $intro, 'image' => $image]],
                ['card_grid', ['heading' => 'Features of the Lab', 'style' => 'lines', 'body' => $rest ?: null, 'cards' => array_map(fn (string $f): array => ['icon' => 'check', 'title' => rtrim($f, '.')], $lab['features'])]],
                ['card_grid', ['heading' => 'Why This Lab Matters', 'style' => 'joined', 'tone' => 'lavender', 'body' => $whyIntro, 'cards' => $why]],
            ];

            $path = $listing->path.'/'.$slug;
            $page = $this->page($path);
            if (! $page) {
                $page = Page::query()->create(['parent_id' => $listing->id, 'title' => $name, 'slug' => $slug, 'template' => 'default', 'status' => 'published', 'published_at' => now(), 'sort_order' => $order]);
                $this->build($page, $sections);
            } else {
                // The one lab page that already existed keeps its extra blocks; its copy is replaced.
                $this->edit($page, 'page_hero', 0, ['body' => $intro, 'meta' => []]);
                $this->edit($page, 'media_cards', 0, ['heading' => 'Features of the Lab', 'body' => null, 'items' => array_map(fn (string $f, int $i): array => ['title' => rtrim($f, '.'), 'image' => [605, 610, 598, 592][$i % 4]], $lab['features'], array_keys($lab['features']))]);
                $this->edit($page, 'card_grid', 0, ['heading' => 'Why This Lab Matters', 'body' => $whyIntro, 'cards' => $why]);
            }

            $cards[$group][] = ['title' => $name, 'tag' => $group, 'body' => Str::limit($intro, 150), 'image' => $image, 'link_url' => '/'.$path];
        }

        $this->edit($listing, 'page_hero', 0, ['body' => 'Explore NAMTECH’s laboratories across smart manufacturing, sustainability and energy, robotics, manufacturing design and AI, data analytics, and automotive engineering.']);
        // One carousel per lab group, which also keeps each within the editor's card limit.
        $first = $this->section($listing, 'media_cards', 0);
        if (! $first) {
            return;
        }
        $at = $first->sort_order;
        $groups = array_keys($cards);
        $first->update(['data' => array_merge($first->data, ['heading' => $groups[0].' Labs', 'body' => null, 'items' => $cards[$groups[0]]])]);
        foreach (array_slice($groups, 1) as $i => $group) {
            $this->insertAfter($listing, $at + $i, 'media_cards', array_merge($first->data, ['heading' => $group.' Labs', 'items' => $cards[$group], 'tone' => $i % 2 === 0 ? 'lavender' : 'white']));
        }
    }

    /** Lab cards elsewhere on the site open the matching lab page, unless they already link somewhere. */
    private function linkLabCards(): void
    {
        $listing = $this->page('academics/labs-and-infrastructure');
        if (! $listing) {
            return;
        }
        $key = fn (string $title): string => preg_replace('/labs?$|laboratory|and|[^a-z0-9]/', '', Str::lower(str_replace('&', 'and', $title)));
        $paths = Page::query()->where('parent_id', $listing->id)->get()->mapWithKeys(fn (Page $p) => [$key($p->title) => '/'.$p->path]);

        $owners = School::query()->get()->concat(array_filter([$this->page('school-of-technical-education')]));
        foreach ($owners as $owner) {
            foreach ($owner->sections()->where('type', 'media_cards')->get() as $section) {
                $data = $section->data;
                $changed = false;
                foreach ($data['items'] ?? [] as $i => $item) {
                    $path = $paths[$key($item['title'] ?? '')] ?? null;
                    if ($path && empty($item['link_url'])) {
                        $data['items'][$i]['link_url'] = $path;
                        $changed = true;
                    }
                }
                if ($changed) {
                    $section->update(['data' => $data]);
                }
            }
        }
    }

    private function page(string $path): ?Page
    {
        return Page::query()->where('path', $path)->first();
    }

    private function section(Model $owner, string $type, int $index)
    {
        return $owner->sections()->where('type', $type)->get()->sortBy('sort_order')->values()->get($index);
    }

    private function change(Model $owner, string $type, int $index, Closure $change): void
    {
        $section = $this->section($owner, $type, $index);
        $section?->update(['data' => $change($section->data ?? [])]);
    }

    private function edit(Model $owner, string $type, int $index, array $values): void
    {
        $this->change($owner, $type, $index, fn (array $data): array => array_merge($data, $values));
    }

    private function build(Model $owner, array $sections): void
    {
        foreach ($sections as $i => [$type, $data]) {
            $owner->sections()->create(['type' => $type, 'data' => $data, 'is_visible' => true, 'sort_order' => $i]);
        }
    }

    private function insertAfter(Model $owner, int $after, string $type, array $data): void
    {
        $owner->sections()->where('sort_order', '>', $after)->increment('sort_order');
        $owner->sections()->create(['type' => $type, 'data' => $data, 'is_visible' => true, 'sort_order' => $after + 1]);
    }

    private function rows(string $icon, array $pairs, string $key): array
    {
        $rows = [];
        foreach ($pairs as $title => $text) {
            $rows[] = ['icon' => $icon, 'title' => $title, $key => $text];
        }

        return $rows;
    }
};
