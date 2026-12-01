<?php

use App\Models\Centre;
use App\Models\Faculty;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PartnershipCategory;
use App\Models\Program;
use App\Models\School;
use App\Models\Setting;
use App\Models\Statistic;
use App\Services\MediaUploader;
use App\Support\ContentCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Content items from "Website Changes_261126" (including the 27 November rows).
 * Where two rows disagree, the later one is applied, except for the program cards: the client chose to keep
 * the city, study mode and duration notes shown on them.
 */
return new class extends Migration
{
    private const Masters = [
        'master-in-smart-manufacturing-technology-and-management', 'master-in-semiconductor-manufacturing-technology-and-management',
        'master-in-robotics-engineering-and-management', 'master-in-sustainability-engineering-and-management',
        'master-in-automotive-technology-and-management', 'master-in-data-analytics-and-artificial-intelligence',
        'master-in-heavy-industry-engineering-and-management',
    ];

    private const Technical = ['iptp-automation', 'iptp-semiconductor-manufacturing', 'iptp-industrial-robotics'];

    public function up(): void
    {
        // A fresh or test database has no pages to change.
        if (! $this->page('partnerships/corporate')) {
            return;
        }

        $this->partners();

        DB::transaction(function (): void {
            $this->navigation();
            $this->footer();
            $this->home();
            $this->programs();
            $this->corporatePages();
            $this->academicPage();
            $this->manufacturingSchool();
            $this->sustainability();
            $this->technicalEducation();
            $this->outreach();
            $this->admissions();
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; earlier versions can be restored from a database backup.
    }

    private function partners(): void
    {
        $mit = Partner::query()->where('slug', 'mit')->first();
        if ($mit) {
            $logo = Media::query()->where('original_name', 'mit.jpg')->first()
                ?? app(MediaUploader::class)->storePath(database_path('seeders/assets/logos/mit.jpg'), 'mit.jpg', ['alt' => 'Massachusetts Institute of Technology logo'], sync: true);
            $mit->update([
                'logo_id' => $logo->id,
                'name' => 'MIT (Dept. of Mechanical Engineering)',
                'summary' => 'In collaboration with Massachusetts Institute of Technology (MIT) Department of Mechanical Engineering, NAMTECH brings the renowned MIT 2.008 Manufacturing course to India — combining core manufacturing principles with hands-on application, from product design and process planning to production systems and optimization.',
            ]);
        }
        Partner::query()->where('slug', 'iit-roorkee')->first()?->update(['name' => 'IIT Roorkee']);

        $texts = collect(json_decode((string) file_get_contents(database_path('seeders/assets/content-2026-11/partners.json')), true, flags: JSON_THROW_ON_ERROR));
        $industry = PartnershipCategory::query()->where('slug', 'industry')->first();
        $academic = PartnershipCategory::query()->where('slug', 'academic')->first();
        // name in the document => slug, in the order the document lists them
        $corporate = [
            'Siemens' => 'siemens', 'ABB' => 'abb', 'AM/NS' => 'amns-india', 'Schneider' => 'schneider-electric', 'Festo' => 'festo',
            'Micron' => 'micron', 'Cisco' => 'cisco', 'ASDC' => 'asdc', 'ICICI' => 'icici-foundation', 'Rockwell' => 'rockwell-automation',
            'Analog' => 'analog-devices', 'FANUC' => 'fanuc', 'Heavy Engineering' => 'lt-heavy-engineering', 'Pipes' => 'hi-tech-pipes',
            'Surya' => 'surya-roshni', 'KPMG' => 'kpmg-in-india', 'NTPC' => 'ntpc', 'Design' => 'amdec',
        ];
        $names = [
            'asdc' => 'ASDC', 'icici-foundation' => 'ICICI Foundation', 'rockwell-automation' => 'Rockwell Automation', 'analog-devices' => 'Analog Devices',
            'fanuc' => 'FANUC', 'hi-tech-pipes' => 'Hi-Tech Pipes', 'surya-roshni' => 'Surya Roshni', 'kpmg-in-india' => 'KPMG in India',
            'ntpc' => 'NTPC', 'amdec' => 'ArcelorMittal Design and Engineering Centre',
        ];
        $order = 0;
        foreach ($corporate as $needle => $slug) {
            $entry = $texts->first(fn (array $e) => ! empty($e['text']) && str_contains(Str::lower($e['name']), Str::lower($needle)));
            $partner = Partner::query()->where('slug', $slug)->first();
            if ($partner) {
                $partner->update(['sort_order' => 10 + $order]);
            } elseif ($entry && isset($names[$slug])) {
                $partner = new Partner(['partnership_category_id' => $industry?->id, 'name' => $names[$slug], 'slug' => $slug, 'summary' => $entry['text'], 'is_featured' => false, 'sort_order' => 10 + $order]);
                $partner->forceFill(['status' => 'published', 'published_at' => now()])->save();
            }
            $order++;
        }

        $itees = $texts->first(fn (array $e) => str_contains($e['name'], 'ITEES'));
        if ($itees && ! Partner::query()->where('slug', 'itees')->exists()) {
            $partner = new Partner(['partnership_category_id' => $academic?->id, 'name' => 'ITEES, Singapore', 'slug' => 'itees', 'summary' => $itees['text'], 'is_featured' => false, 'sort_order' => 5]);
            $partner->forceFill(['status' => 'published', 'published_at' => now()])->save();
        }
    }

    private function navigation(): void
    {
        $main = Menu::query()->where('location', 'primary')->first() ?? Menu::query()->find(2);
        $items = fn () => MenuItem::query()->where('menu_id', $main?->id);

        // School of Technical Education: Overview and Outreach only.
        MenuItem::query()->where('url', '/school-of-technical-education/iptp')->whereNotNull('parent_id')->update(['is_visible' => false]);

        $programs = $items()->whereNull('parent_id')->where('label', 'Programs')->first();
        if ($programs) {
            $items()->where('parent_id', $programs->id)->where('label', 'UG Programs')->update(['label' => 'Undergraduate Programs', 'sort_order' => 0]);
            $items()->where('parent_id', $programs->id)->whereIn('label', ['Master Programs', 'PG Programs'])->update(['label' => 'Postgraduate Programs', 'sort_order' => 1]);
            // Executive programs are hidden until their details are available.
            $items()->where('parent_id', $programs->id)->where('label', 'Executive Programs')->update(['sort_order' => 3, 'is_visible' => false]);
            $technical = $items()->firstOrCreate(
                ['menu_id' => $main->id, 'parent_id' => $programs->id, 'label' => 'International Professional Technologist Program (iPTP)'],
                ['url' => '/school-of-technical-education/iptp', 'sort_order' => 2, 'is_visible' => true],
            );
            // The iPTP entry above was just excluded from the technical education menu, so make sure this one shows.
            $technical->update(['is_visible' => true]);
            foreach ([['iPTP Automation', 'automation'], ['iPTP Semiconductor Manufacturing', 'semiconductor-manufacturing'], ['iPTP Industrial Robotics', 'industrial-robotics']] as $i => [$label, $slug]) {
                $items()->firstOrCreate(['menu_id' => $main->id, 'parent_id' => $technical->id, 'label' => $label], ['url' => '/school-of-technical-education/iptp/'.$slug, 'sort_order' => $i, 'is_visible' => true]);
            }
        }

        $admissions = $items()->whereNull('parent_id')->where('label', 'Admissions')->first();
        if ($admissions) {
            foreach ([['Undergraduate Admissions', '/admissions', false], ['Postgraduate Admissions', '/admissions', true], ['iPTP Admissions', '/school-of-technical-education/iptp', true]] as $i => [$label, $url, $visible]) {
                $items()->firstOrCreate(['menu_id' => $main->id, 'parent_id' => $admissions->id, 'label' => $label], ['url' => $url, 'sort_order' => $i, 'is_visible' => $visible]);
            }
        }

        // Heavy Industry is listed last among the master programs; the executive program is not listed.
        foreach (MenuItem::query()->where('url', '/programs/master-in-heavy-industry-engineering-and-management')->get() as $heavy) {
            $last = (int) MenuItem::query()->where('menu_id', $heavy->menu_id)->where('parent_id', $heavy->parent_id)
                ->where('id', '!=', $heavy->id)->where('url', 'like', '/programs/master-%')->max('sort_order');
            $heavy->update(['sort_order' => $last + 1]);
        }
        MenuItem::query()->where('url', '/programs/ipmpx-smart-manufacturing')->update(['is_visible' => false]);
    }

    private function footer(): void
    {
        $values = [
            'address_title' => ['Contact', 'Ahmedabad Campus:'],
            'address' => ['Contact', 'NAMTECH Campus, Godhavi, Ahmedabad, Gujarat - 382115'],
            'phones' => ['Contact', [['number' => '+91 8799 200600']]],
            'registered_office' => ['Contact', 'AMNS House, AMNS Township, 27 km, Surat–Hazira Road, Hazira, Surat - 394270'],
            'cin' => ['Contact', 'U80902GJ2023NPL138476'],
        ];
        foreach ($values as $key => [$group, $value]) {
            $setting = Setting::query()->firstOrNew(['key' => $key]);
            $setting->group = $group;
            $setting->value = $value;
            $setting->save();
        }
    }

    private function home(): void
    {
        $home = Page::query()->where('template', 'home')->first();
        if (! $home) {
            return;
        }
        $this->change($home, 'feature_blocks', function (array $data): array {
            foreach ($data['items'] as $i => $item) {
                $data['items'][$i]['link_url'] = null;
                if ($item['title'] === 'Global Academic Collaboration') {
                    $data['items'][$i]['title'] = 'Global Academic Collaborations';
                }
            }

            return $data;
        });
        $this->edit($home, 'academics_tabs', [
            'centres_heading' => 'Manufacturing Engineering Technology (MET) Innovation Centers: Shaping Innovation for Industry 5.0',
            'programs_heading' => 'Manufacturing Engineering Technology (MET) Programs',
        ]);
        $this->edit($home, 'faculty_showcase', ['heading' => "The Minds Behind\nTomorrow’s Makers"]);

        Statistic::query()->firstOrCreate(['group' => 'mission', 'value' => '3500+'], ['label' => 'Learners', 'is_approved' => true, 'sort_order' => 0]);
        $this->edit($home, 'mission', ['statistics_group' => 'mission']);

        $schools = [
            'school-of-manufacturing-design-ai' => 'The School of Manufacturing Design & AI develops engineers equipped to shape the future of semiconductor manufacturing, where precision engineering, intelligent automation and advanced manufacturing converge. As India accelerates its ambitions to build a globally competitive semiconductor ecosystem, the industry needs professionals who can bridge chip design, manufacturing technologies and AI-driven processes.',
            'school-of-robotics' => 'The School of Robotics at NAMTECH is building a national nucleus for robotics education, innovation, and entrepreneurship. As engineering evolves from core disciplines toward interdisciplinary applications, the School brings together learners, researchers, and industry to explore robotics across autonomous systems, aerial robotics, locomotion, human-robot interaction, and soft robotics. The School aims to accelerate India’s robotics capabilities and develop the talent that will power the next generation of intelligent machines, automation and advanced manufacturing.',
            'school-of-sustainability' => 'The School of Sustainability develops professionals equipped to lead the transition towards a resource-efficient, low-carbon and sustainable industrial future. The School brings together engineering, technology and management to address challenges across energy transition, climate action, resource efficiency, sustainable manufacturing and ESG, preparing professionals to translate sustainability ambitions into measurable industrial impact and accelerate India’s transition towards a net-zero future.',
        ];
        foreach ($schools as $slug => $summary) {
            School::query()->where('slug', $slug)->first()?->update(['summary' => $summary]);
        }
        $centres = [
            'coe-in-automotive-engineering' => 'The Centre of Excellence in Automotive Engineering is advancing the talent and capabilities needed to shape the future of mobility in India. As the automotive industry undergoes a profound transformation driven by electrification, intelligent vehicle systems, autonomous technologies and advanced manufacturing, the sector demands engineers who can integrate emerging technologies with real-world automotive applications. By converging engineering, innovation and industry to develop expertise across next-generation mobility, the Center is preparing professionals to drive India’s transition towards a future-ready automotive ecosystem.',
            'centre-of-advanced-computing-ai' => 'The Center of Advanced Computing and Artificial Intelligence is built to develop competent professionals leading the intelligent transformation of Indian manufacturing & industry. Through industry-driven learning in artificial intelligence, data science, machine learning, generative AI, advanced computing and intelligent automation, the Center enables learners to move beyond theory, and build solutions for real-world industrial challenges.',
        ];
        foreach ($centres as $slug => $summary) {
            Centre::query()->where('slug', $slug)->first()?->update(['summary' => $summary]);
        }
    }

    private function programs(): void
    {
        $summaries = [
            'master-in-semiconductor-manufacturing-technology-and-management' => 'A launchpad for India’s semiconductor talent ecosystem, offering immersive, practice-led learning and a world-class curriculum shaped by industry leaders and leading Taiwanese institutions.',
            'master-in-automotive-technology-and-management' => 'A catalyst for India’s next-generation mobility revolution, combining immersive, practice-led learning with an industry-aligned curriculum in advanced automotive technologies, electric mobility, and intelligent vehicle systems, co-created with leading industry partners and experts.',
        ];
        foreach (array_merge(self::Masters, self::Technical) as $slug) {
            $program = Program::query()->where('slug', $slug)->first();
            if (! $program) {
                continue;
            }
            $technical = in_array($slug, self::Technical, true);
            $details = $program->details ?? [];
            if (isset($details['snapshot'])) {
                $details['snapshot']['deadline'] = $technical ? 'July 2027' : null;
            }
            $values = [
                'mode' => 'Full-time, On-campus', 'location' => 'Ahmedabad', 'intake' => 'August 2027', 'application_deadline' => null,
                'duration' => $technical ? '12 Months' : '24 Months', 'details' => $details,
                // The client kept the semester and training notes under the duration.
                'duration_detail' => $program->duration_detail ?: ($technical ? '9 residential + 3 On-Job-Training' : '4 Semesters'),
            ];
            if (isset($summaries[$slug])) {
                $values['summary'] = $summaries[$slug];
            }
            if ($slug === 'master-in-heavy-industry-engineering-and-management') {
                $values['sort_order'] = (int) Program::query()->whereIn('slug', self::Masters)->where('id', '!=', $program->id)->max('sort_order') + 1;
            }
            $program->update($values);
        }
        // Apply buttons pointed at the enquiry form on the admissions page, which is being removed.
        Program::query()->where('apply_url', '/admissions#enquire')->update(['apply_url' => 'https://admissions.namtech.ac']);
        Program::query()->where('slug', 'ipmpx-smart-manufacturing')->first()?->forceFill(['status' => 'unpublished'])->save();

        $automation = Program::query()->where('slug', 'iptp-automation')->first();
        if ($automation && isset($automation->details['class_profile'])) {
            $details = $automation->details;
            $details['class_profile']['mix'] = [
                ['label' => 'Mechanical & Mechatronics', 'percent' => 31], ['label' => 'Fitter', 'percent' => 20],
                ['label' => 'Electrician', 'percent' => 12], ['label' => 'Computers', 'percent' => 4], ['label' => 'Others', 'percent' => 33],
            ];
            $automation->update(['details' => $details]);
        }
    }

    private function corporatePages(): void
    {
        $contact = 'NAMTECH partners with the government, and leading industries and technology organizations to build future-ready academic & training programs. Together, we can design best-in-class programs and deliver 100% experiential education, building a globally competitive engineering workforce.';
        $voices = [
            ['name' => 'Ms. Daisy Chittilapilly', 'role' => 'President, Cisco India & SAARC', 'quote' => 'It’s fantastic to see how NAMTECH’s idea of education is making amazing things happen for incredibly smart young people.'],
            ['name' => 'Mr. Gursharan Singh', 'role' => 'Senior Vice President – Global Assembly & Test, Micron Technologies', 'quote' => 'NAMTECH is building engineers, which typically only happens when students come to industry.'],
            ['name' => 'Mr. Jalaj Dani', 'role' => 'CEO, Addverb Technologies', 'quote' => 'This first-of-its-kind initiative brings together industry and emerging talent to accelerate the adoption of robotics and automation, contributing to a technology-forward and globally competitive Viksit Bharat.'],
            ['name' => 'Mr. Ajay Piramal', 'role' => 'Chairman, Piramal Group', 'quote' => 'I congratulate NAMTECH for achieving such remarkable results in such a short period of time.'],
        ];

        $paths = ['partnerships/corporate', 'partnerships/corporate/strategic-and-founding-partnerships', 'partnerships/corporate/schools-centers-coes-and-lab-partnerships', 'partnerships/corporate/sponsored-research'];
        foreach ($paths as $path) {
            $page = $this->page($path);
            if (! $page) {
                continue;
            }
            $this->edit($page, 'logo_strip', ['category' => 'industry', 'custom_logos' => []]);
            $this->edit($page, 'testimonials', ['heading' => 'A Vision Endorsed by Industry Leaders', 'items' => $voices, 'image' => null, 'photo_caption' => null, 'cta_label' => null, 'cta_url' => null]);
            $this->edit($page, 'contact_band', ['body' => $contact]);
        }
        $this->textPartnerCards();

        if ($main = $this->page('partnerships/corporate')) {
            $this->edit($main, 'page_hero', [
                'title' => 'A Collaborative Platform for Industry Leaders',
                'body' => 'As a first-of-its-kind industry-academia institution, NAMTECH is bringing together industry pioneers and policymakers to build talent through co-created curricula, world-class infrastructure and industry-first learning.',
            ]);
            $opportunity = 'India stands at a defining moment in its manufacturing journey, backed by strong policy momentum, a growing industrial ecosystem, global supply chain shifts and technological advances. NAMTECH offers industry partners a structured ecosystem to capitalize on this shift across three industrial opportunity areas.';
            $this->edit($main, 'media_cards', ['heading' => 'The Forces Powering India’s Manufacturing Leadership', 'body' => $opportunity]);
            $this->edit($main, 'stat_cards', ['body' => $opportunity]);
            $this->edit($main, 'partners_showcase', ['all_partners' => true, 'story_images' => [], 'cta_label' => null, 'cta_url' => null, 'stories_cta_label' => null]);
        }

        $page = $this->page('partnerships/corporate/schools-centers-coes-and-lab-partnerships');
        if (! $page) {
            return;
        }
        $this->edit($page, 'intro', ['heading' => 'Here’s How We Can Work Together', 'body' => '<p>School, Center, CoE and Lab partnerships offer industry leaders a definitive stake in how engineering education is designed, practiced, delivered and scaled at NAMTECH. By bringing industry expertise into curriculum, pedagogy, research and experiential learning, partners help shape an academic model built for the future of engineering.</p>']);
        $this->edit($page, 'tabs', ['heading' => null]);
        $tiles = function (array $existing, array $wanted): array {
            $tiles = [];
            foreach ($wanted as $i => [$title, $url, $icon]) {
                $base = $existing[$i] ?? $existing[0] ?? [];
                $tiles[] = array_merge($base, ['title' => $title, 'link_url' => $url, 'icon' => $icon, 'body' => null, 'subtitle' => null]);
            }

            return $tiles;
        };
        $this->change($page, 'media_cards', fn (array $d): array => array_merge($d, ['heading' => null, 'body' => null, 'items' => $tiles($d['items'], [
            ['School of Manufacturing Technologies', '/schools/school-of-manufacturing-technologies', 'factory'],
            ['School of Manufacturing Design & AI', '/schools/school-of-manufacturing-design-ai', 'chip'],
            ['School of Robotics', '/schools/school-of-robotics', 'robot'],
            ['School of Sustainability', '/schools/school-of-sustainability', 'leaf'],
            ['School of Technical Education', '/school-of-technical-education', 'graduation'],
        ])]), 0);
        $this->change($page, 'media_cards', fn (array $d): array => array_merge($d, ['heading' => null, 'items' => $tiles($d['items'], [
            ['Center of Excellence in Automotive Engineering', '/centres/coe-in-automotive-engineering', 'gear'],
            ['Center of Advanced Computing & AI', '/centres/centre-of-advanced-computing-ai', 'chip'],
            ['Center of Management Studies', '/centres/center-of-management', 'chart'],
            ['Experiential Learning Center for Sustainable Energy & Circularity (ELC:SEC)', '/centres/experiential-learning-center-for-sustainable-energy-circularity', 'bolt'],
        ])]), 1);
    }

    /** Partner modules show text cards, as on the home page, instead of a photo beside each partner. */
    private function textPartnerCards(): void
    {
        foreach (\App\Models\PageSection::query()->where('type', 'partners_showcase')->get() as $section) {
            if (! empty($section->data['show_stories']) && ($section->data['stories_layout'] ?? null) !== 'text') {
                $section->update(['data' => array_merge($section->data, ['stories_layout' => 'text', 'sample_image' => null])]);
            }
        }
    }

    private function academicPage(): void
    {
        $page = $this->page('partnerships/academic');
        if (! $page) {
            return;
        }
        $this->edit($page, 'page_hero', ['body' => 'Through robust partnerships with world-class academic institutions in India and overseas, NAMTECH integrates its experiential learning & cutting-edge labs with applied research and innovative instruction.']);
        $poh = \App\Models\Leader::query()->where('slug', 'mr-bruce-poh')->first();
        $this->edit($page, 'testimonials', ['heading' => 'A Vision Endorsed by Academic Stalwarts', 'image' => null, 'photo_caption' => null, 'items' => [
            ['name' => 'Dr. Valerie Karplus', 'role' => 'Professor, Carnegie Mellon University', 'quote' => 'It’s really very, very exciting that students spend a lot of their time at NAMTECH working with their hands, alongside collaborative robots and industrial robots, with connected cyber-physical infrastructure.'],
            ['name' => 'Mr. Bruce Poh', 'role' => 'CEO, ITE Education Services', 'image' => $poh?->photo_id, 'quote' => 'The progress NAMTECH has achieved is nothing short of remarkable. We are happy to partner with NAMTECH – a beacon of technical education in India.'],
            ['name' => 'Dr. K.K. Pant', 'role' => 'Director, IIT Roorkee', 'quote' => 'The future of manufacturing will be defined by sustainability, advanced technologies, and skilled human capital. IIT Roorkee is committed to building transformative partnerships that translate research into impact.'],
            ['name' => 'Prof. Peter Adams', 'role' => 'Department Head, Engineering & Public Policy, Carnegie Mellon University', 'quote' => 'The breadth of education NAMTECH provides to engineers makes an important difference.'],
        ]]);
        $this->section($page, 'feature_list')?->update(['is_visible' => false]);
        $this->edit($page, 'cta_band', ['body' => 'NAMTECH partners with leading Indian & international academic institutions to build future-ready academic & training programs. Together, we can design best-in-class programs and deliver 100% experiential education, building a globally competitive engineering workforce.']);
    }

    private function manufacturingSchool(): void
    {
        $school = School::query()->where('slug', 'school-of-manufacturing-technologies')->first();
        if (! $school) {
            return;
        }
        $pillars = [
            'From digital intelligence to physical making, NAMTECH focuses on mastering the technologies that connect machines, systems, and people on the factory floor.',
            'Technology creates value when it works at scale. NAMTECH’s focus on heavy industries enables application of smart technologies to complex industrial assets, for national growth.',
            'From blueprint to reality, execution is the differentiator. NAMTECH focuses on engineering and management discipline to ensure learners are able to deliver complex industrial projects seamlessly at scale.',
            'The next industrial revolution must be sustainable by design. NAMTECH’s focus on sustainability empowers manufacturing that is cleaner, leaner, and future-ready.',
        ];
        $this->change($school, 'pillars', function (array $data) use ($pillars): array {
            foreach ($pillars as $i => $text) {
                if (isset($data['items'][$i])) {
                    $data['items'][$i]['text'] = $text;
                }
            }

            return $data;
        });
        $this->change($school, 'media_cards', function (array $data): array {
            foreach ($data['items'] as $i => $item) {
                if (($item['tag'] ?? null) === 'PG') {
                    $data['items'][$i]['tag'] = 'Post Graduate';
                }
            }

            return $data;
        }, 2);
        $this->edit($school, 'video_feature', ['body' => '“India aims to lift manufacturing from around 16% of GDP to 30% by 2047. The School of Manufacturing Technologies is built for students who learn by making, getting hands-on with robotics, digital twins, and AI systems that define the modern factory, and help realize this national ambition.”']);
        $this->edit($school, 'people', ['heading' => "The Minds Behind\nTomorrow’s Makers", 'limit' => 24]);
        foreach ($school->sections()->where('type', 'media_cards')->get() as $section) {
            if (($section->data['heading'] ?? '') === 'Discover the centers driving innovation') {
                $section->update(['is_visible' => false]);
            }
            if (str_contains($section->data['heading'] ?? '', 'WorldSkills')) {
                $section->update(['data' => array_merge($section->data, ['heading' => 'WorldSkills-Aligned Experiential Laboratories'])]);
            }
        }
        $this->section($school, 'story_tabs')?->update(['is_visible' => false]);
    }

    private function sustainability(): void
    {
        $school = School::query()->where('slug', 'school-of-sustainability')->first();
        if ($school) {
            Faculty::query()->where('slug', 'dr-arvind-bodhankar')->first()?->update(['school_id' => $school->id]);
            $this->change($school, 'people', function (array $data): array {
                if (! empty($data['members']) && ! collect($data['members'])->contains('faculty', 'dr-arvind-bodhankar')) {
                    $data['members'][] = ['faculty' => 'dr-arvind-bodhankar'];
                }

                return $data;
            });
            $this->change($school, 'pillars', function (array $data): array {
                foreach ($data['items'] ?? [] as $i => $item) {
                    $data['items'][$i]['text'] = null;
                }

                return $data;
            });
        }

        $program = Program::query()->where('slug', 'master-in-sustainability-engineering-and-management')->first();
        if (! $program) {
            return;
        }
        $d = $program->details;
        foreach ($d['why_choose']['items'] ?? [] as $i => $item) {
            if ($item['title'] === 'Future-Ready Interdisciplinary Curriculum') {
                $d['why_choose']['items'][$i]['title'] = 'Interdisciplinary Curriculum';
            }
        }
        if (isset($d['documents']['items'][0])) {
            $d['documents']['items'][0]['text'] = '10th and 12th mark sheets, Graduation mark sheet & passing certificate, Post-graduation mark sheet & passing certificate (if applicable)';
        }
        $d['roles']['heading'] = 'Build Your Future in These Roles';
        $d['recruiter_quotes'] = ['heading' => 'Voices of Our Hiring Partners', 'items' => [
            ['logo' => null, 'name' => 'Micron Technology', 'quote' => 'We were pleased with the technical knowledge and practical skills demonstrated by the NAMTECH students. Their willingness to learn and adapt to new technologies is encouraging. With continued improvement in communication skills and confidence, we believe the students will be well prepared to meet industry expectations and take on responsibilities in a professional work environment.'],
            ['logo' => null, 'name' => 'Hyundai Motors India Engineering', 'quote' => 'Hiring at NAMTECH feels good, with the response being quite positive and accurate, and we look forward to more collaborations. The students’ presentation during the interview stage has been impressive, and their performance after joining the organization has also been going well.'],
            ['logo' => null, 'name' => 'ArcelorMittal Building Solutions India Pvt Ltd', 'quote' => 'We appreciated the students’ strong practical knowledge of industrial automation. Their technical skills and understanding of industrial processes were encouraging. We look forward to seeing them apply their knowledge in a real-world industrial environment.'],
            ['logo' => null, 'name' => 'Difacto Robotics & Automation', 'quote' => 'Our campus engagement with NAMTECH has been impressive. The students showcased solid fundamentals and the ability to apply their learning effectively in interviews. The curriculum is clearly designed with industry requirements in mind, preparing students to step confidently into demanding roles. The NAMTECH team ensured the process was well-coordinated and smooth.'],
        ]];
        $d['innovations']['heading'] = 'Research & Innovation in Action';
        $d['fees'] = array_merge($d['fees'] ?? [], [
            'fee_label' => 'Total Program Fee (including 18% GST)', 'total' => '₹14,00,000',
            'rows' => [['label' => 'Tuition Fee', 'value' => '₹10,00,000'], ['label' => 'Residential Fee', 'value' => '₹4,00,000']],
            'scholarships_label' => 'Know More', 'scholarships_url' => '/scholarships',
        ]);
        $points = fn (array $texts): array => array_map(fn (string $t): array => ['icon' => 'check', 'text' => $t], $texts);
        $d['loans']['providers'] = [
            ['name' => 'ICICI Bank', 'items' => $points(['Open for Indian students only', 'Loan amount of up to INR 20 Lakhs for higher studies to cover all educational expenses like tuition fees, hostel and living expenses', '100% income tax benefit for interest paid under Section 80E of IT Act'])],
            ['name' => 'Credila', 'items' => $points(['Hostel fee covered up to 100%', 'Loan amount up to 100% of cost of education', 'Maximum 15 years repayment option', 'Processing fees – INR 3,000 + GST', 'Rate of interest – 11.25% onwards', 'Loan disbursement to the University (as mentioned on the admission letter)', 'Tax benefit on interest paid under Sec 80(E)', 'Collateral-free loan option available', 'Immediate family can be the co-borrower'])],
            ['name' => 'Axis Bank', 'items' => $points(['No prepayment or foreclosure charges', 'Collateral-free loan option available', 'Tax benefit on interest paid under Sec 80(E)', 'Rate of interest: secured loans at 10%, unsecured loans at 10.50% (floating rate linked to REPO rate)', 'Loan amount 95% of the total cost; 100% funding option available', 'Processing fees as per Axis Bank’s norms', 'Simple interest during moratorium period option available', 'Moratorium period: course period + 6 months (optional)', 'Maximum repayment tenure 15 years', 'Loan disbursement to the University (as mentioned on the admission letter)', 'Insurance: Max Life Insurance'])],
            ['name' => 'Eduaid', 'items' => $points(['Tuition fee covered up to 100%', 'Hostel fee covered up to 100%', 'Loan amount up to 100% of cost of education', 'Maximum 15 years repayment option', 'Processing fee 0.5% to 2% + GST', 'Rate of interest to student 9.8% onwards', 'Loan disbursement to the University (as mentioned on the admission letter)', 'Tax benefit on interest paid under Sec 80(E)', 'Collateral-free loan option available'])],
        ];
        $d['testimonials']['items'] = array_map(fn (array $v): array => ['name' => $v[0], 'role' => null, 'quote' => $v[1]], [
            ['Siddhi Lashkari', 'My experience at NAMTECH has been exceptional. The placement support was equally impressive, from resume building and mock interviews to direct industry connections. The career cell’s proactive approach and structured resources gave me the confidence to secure opportunities.'],
            ['Manisha Pargadu', 'My journey at NAMTECH has been enriching and career-focused, offering industry-oriented learning, hands-on experience, and valuable mentorship. The faculty and placement team provided continuous guidance through practical training, mock interviews, and resume-building sessions, helping me secure a placement at Addverb. I’m grateful to NAMTECH for shaping my professional growth.'],
            ['Vaibhav Deshpande', 'Enrolling at NAMTECH has been a transformative journey, aligning my Mechanical Engineering background with evolving industry demands. NAMTECH offered hands-on Smart Manufacturing, real-world projects, and a global learning opportunity at TUM Asia, Singapore. The outbound camp at Polo Forest built self-confidence and leadership.'],
            ['Ishwari Bharote', 'At NAMTECH, I worked on real projects with strong faculty support, building skills, clarity, and confidence. Now selected for an Addverb internship, I aim to contribute to impactful robotics and automation solutions.'],
            ['Prasad More', 'NAMTECH has played a significant role in shaping my career through its industry-focused curriculum, supportive faculty, and structured interview preparation. The hands-on learning, strong peer group, and personalized guidance helped me build technical knowledge and confidence, ultimately securing my placement at BE Semiconductors as a Field Service Engineer. I’m grateful for NAMTECH’s constant support.'],
            ['Yash Modi', 'My journey at NAMTECH has been truly transformative, combining industry-integrated learning, hands-on projects, and valuable industry exposure. The supportive faculty and comprehensive placement guidance helped me strengthen my technical skills, build confidence, and prepare for the professional world. I’m grateful to NAMTECH for shaping my personal and professional growth.'],
        ]);
        $program->update([
            'details' => $d,
            'summary' => 'Developed with KPMG in India and TUM Asia, the program immerses students in real-world sustainability challenges, integrating advanced manufacturing, ESG, circular economy and climate innovation through hands-on, industry-led learning.',
            'body' => '<p>The Master Program in Sustainability Engineering and Management is a two-year, full-time master program crafted to shape the next generation of green industrial leaders. Co-created with industrial and academic powerhouses like KPMG in India and TUM Asia, this program blends engineering, management and sustainability, equipping graduates with skills and technical expertise to drive a climate-resilient industrial transformation.</p><p>Delivered through interactive sessions, the program features real-world projects addressing sustainability challenges, industry-led sessions offering global perspectives and a capstone project applying interdisciplinary learning in a hands-on setting.</p><p>The program is organized into core courses and electives. Core courses (~60% of the program curricula) are mandatory foundational and advanced subjects in sustainability, while electives are specialized tracks in ESG, policy, entrepreneurship and digital transformation, which account for ~40% of the program curricula.</p>',
        ]);
    }

    private function technicalEducation(): void
    {
        $page = $this->page('school-of-technical-education');
        if (! $page) {
            return;
        }
        $this->edit($page, 'page_hero', ['secondary_label' => 'Join our Mission', 'secondary_url' => '/school-of-technical-education/outreach']);
        $this->edit($page, 'intro', ['heading' => null, 'body' => '<p>The School’s mission is straightforward: train and equip India’s technician workforce with advanced digital and technical skills, systems thinking, and a sense of ethical responsibility.</p><p>Through our flagship International Professional Technologist Program (iPTP) and our nationwide ITI Outreach Program, we bring experiential learning, automation, robotics, and smart manufacturing to students across India. We ensure that lack of access never stands in the way of true talent.</p>']);
        $pillars = [
            ['Talent Development for Viksit Bharat', 'NAMTECH is helping build a future where every technician is a creator, problem-solver and a conscious technologist, fueling India’s ascent as a global manufacturing powerhouse.', 599],
            ['Sharing Technology', 'Extending high-end technical training to underserved communities through NAMTECH’s Hub-and-Spoke Model and our Moving Campus initiative.', 598],
            ['Global Training Standards', 'Backed by our academic collaboration with ITE Education Services (ITEES), Singapore, a global leader in technical education, we ensure every program meets world-class standards of hands-on learning and certification.', 607],
            ['The Hub-and-Spoke Model', 'NAMTECH’s Hub-and-Spoke Model is delivering measurable improvements in learning and career outcomes, having successfully piloted across 10 ITIs in the Mehsana district of Gujarat, and being implemented in Surat, Vishakhapatnam, and Rajkot ITI clusters.', 600],
            ['National Ambition', 'Anchored on this success, NAMTECH is partnering with the Ministry of Skill Development and Entrepreneurship (MSDE) and state governments under the PM-SETU scheme to replicate this model across 500 ITIs in India over the next decade.', 601],
        ];
        $this->edit($page, 'pillars', ['eyebrow' => null, 'heading' => 'Core Pillars', 'items' => array_map(fn (array $p): array => ['title' => $p[0], 'text' => $p[1], 'image' => $p[2]], $pillars)]);
        $this->edit($page, 'video_feature', ['heading' => 'Here’s What The Director Says']);
        $this->section($page, 'story_tabs')?->update(['is_visible' => false]);
        $this->edit($page, 'people', ['heading' => "The Minds Behind\nTomorrow’s Makers", 'body' => 'The School’s residential & visiting faculty brings together global credentials, deep technical grounding, and elite academic backgrounds to guide the next generation of industrial leaders.']);
        $this->edit($page, 'partners_showcase', ['body' => null, 'only' => [['partner' => 'itees'], ['partner' => 'icici-foundation']], 'hide_logos' => true, 'stories_layout' => 'text']);
    }

    private function outreach(): void
    {
        $page = $this->page('school-of-technical-education/outreach');
        if (! $page) {
            return;
        }
        $this->edit($page, 'image_text', ['body' => '<p>NAMTECH School of Technical Education envisions to transform India’s technical education ecosystem by empowering enterprising youth studying in ITIs with industry-aligned and future-ready skills, enabling them to shape the modern Manufacturing Engineering Technology (MET) landscape of India.</p>'], 0);
        $this->edit($page, 'image_text', ['body' => '<p>The mission of the School of Technical Education is to bridge the gap between evolving industry requirements and the quality of technical education currently available by modernizing infrastructure, upskilling faculty, integrating cutting-edge technology and forging deep industry partnerships through our Hub-and-Spoke Model.</p>'], 1);
        $this->edit($page, 'accordion_media', ['heading' => 'Rethinking Technical and Vocational Education']);
        $this->change($page, 'card_tabs', function (array $data): array {
            foreach ($data['tabs'] as $t => $tab) {
                if (($tab['label'] ?? '') !== 'Locations') {
                    continue;
                }
                foreach ($tab['cards'] as $c => $card) {
                    $lines = array_map(function (string $line): string {
                        [$head, $list] = array_pad(explode(' – ', rtrim($line, '. '), 2), 2, '');

                        return $head.' - '.implode('; ', preg_split('/,\s+|\s+and\s+/', $list));
                    }, array_filter(explode("\n", $card['text'])));
                    $data['tabs'][$t]['cards'][$c]['text'] = implode("\n\n", $lines);
                }
            }

            return $data;
        });
        $this->edit($page, 'contact_band', ['heading' => 'Connect With Us', 'contacts_label' => null]);
    }

    private function admissions(): void
    {
        $page = $this->page('admissions');
        if (! $page) {
            return;
        }
        $this->edit($page, 'program_finder', ['heading' => null]);
        $this->section($page, 'program_finder', 1)?->update(['is_visible' => false]);
        $this->section($page, 'enquiry_form')?->update(['is_visible' => false]);
    }

    private function page(string $path): ?Page
    {
        return Page::query()->where('path', $path)->first();
    }

    private function section(Model $owner, string $type, int $index = 0)
    {
        return $owner->sections()->where('type', $type)->get()->sortBy('sort_order')->values()->get($index);
    }

    private function change(Model $owner, string $type, Closure $change, int $index = 0): void
    {
        $section = $this->section($owner, $type, $index);
        $section?->update(['data' => $change($section->data ?? [])]);
    }

    private function edit(Model $owner, string $type, array $values, int $index = 0): void
    {
        $this->change($owner, $type, fn (array $data): array => array_merge($data, $values), $index);
    }
};
