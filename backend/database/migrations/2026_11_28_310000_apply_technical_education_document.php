<?php

use App\Models\Faculty;
use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Places the content of "NAMTECH School of Technical Education.docx". Where the document has no content
 * (Core Pillars, industry partners, events, awards), the page keeps text marked as sample. The faculty are
 * those on the current website's page for the School, in its order.
 */
return new class extends Migration
{
    private const Faculty = [
        'dr-rohit-singh-lather', 'dr-sonia-kataria', 'ms-priya-singh', 'dr-divya-mishra', 'dr-andallib-tariq', 'dr-darshan-pandya',
        'dr-deepak-kumar', 'kadali-mani-sankar', 'mr-shreyash-arun-dakave', 'dr-anand-gaurav', 'mr-ketu-antani', 'dr-mohit-pandey',
        'dr-litton-bhandari', 'dr-ibrahim-hafeezur-rehman', 'dr-umangi-hemant-mehta', 'dr-sankata-tiwari', 'mr-mukesh-kumar-singh',
        'mr-lalit-kumar-yadav', 'dr-ekta-singla', 'dr-anupam-kumar-singh', 'dr-abhisek-parida', 'dr-sunil-pathak', 'dr-shuchi-sharma',
        'dr-hardik-arvindbhai-patel', 'mr-gavax-bhawanishanker-joshi', 'dr-siddhartha-suman', 'dr-soumya-sangita-nayak',
        'dr-rishi-parvanda', 'dr-preeti-lata-mahpatra', 'dr-srishti-paliwal', 'dr-sanjeev-gupta', 'dr-ashish-kumar-shukla',
        'dr-rajagopalan-pandey',
        // Visiting faculty
        'dr-abhishek-kar', 'dr-arvind-bodhankar', 'mr-neeraj-agarwal', 'vivek-anand', 'aashish-taneja', 'namrata-rana',
        'dr-maged-mikhail', 'dr-ing-ali-bawono', 'eldhose-abraham', 'benjamin-moey', 'dr-danqing-zhang', 'r-ugesh', 'lim-bing-chen',
        'joson-loh', 'harold-clayton-hingada-gelilio', 'fou-teck-kong', 'edward-gasper',
    ];

    private const Points = [
        'International Pedagogy' => 'Backed by our academic collaboration with ITE Education Services (ITEES), Singapore, a global leader in technical education, we ensure every program meets world-class standards of hands-on learning and certification.',
        'The “Sharing Technology” Initiative' => 'Extending high-end technical training to underserved communities through NAMTECH’s Hub-and-Spoke-Model and our Moving Campus initiative.',
        'Vision 2047' => 'NAMTECH is helping build a future where every technician is a creator, problem-solver and a conscious technologist, fueling India’s ascent as a global manufacturing powerhouse.',
        'The Hub-and-Spoke Model' => 'Successfully piloted across 10 ITIs in the Mehsana district of Gujarat, and being implemented in Surat, Vishakhapatnam, and Rajkot ITI clusters, NAMTECH’s Hub-and-Spoke-Model is delivering measurable improvements in learning and career outcomes.',
        'Nationwide Scale' => 'Anchored on this success, we are partnering with the Ministry of Skill Development and Entrepreneurship (MSDE) and state governments under the PM-SETU scheme to replicate this model across 500 ITIs in India over the next decade.',
    ];

    public function up(): void
    {
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        // A fresh or test database has no faculty or page content to place.
        if (! $page || ! Faculty::query()->where('slug', 'dr-rohit-singh-lather')->exists()) {
            return;
        }

        $points = collect(self::Points)->map(fn (string $text, string $label): string => "<li><strong>{$label}:</strong> {$text}</li>")->implode('');
        $members = collect(self::Faculty)->map(function (string $slug): ?string {
            // A few profiles are stored without the honorific that the current website puts in the address.
            return Faculty::query()->whereIn('slug', [$slug, preg_replace('/^dr-/', '', $slug)])->value('slug');
        })->filter()->map(fn (string $slug): array => ['faculty' => $slug])->values()->all();

        DB::transaction(function () use ($page, $points, $members): void {
            foreach ($page->sections()->get() as $section) {
                $data = $section->data;
                $values = match (true) {
                    $section->type === 'page_hero' => [
                        'title' => 'Sharing Technology to Advance India’s Industrial Future.',
                        'body' => 'At NAMTECH’s School of Technical Education, our mission is to train and transform India’s technician workforce into Industry 4.0-ready technologists. By bringing advanced technical training to ITI and polytechnics graduates, NAMTECH is helping build the technician workforce driving Viksit Bharat 2047.',
                        'cta_label' => 'Explore Our Programs',
                        'secondary_label' => 'Partner on Our Mission', 'secondary_url' => '/school-of-technical-education/outreach',
                    ],
                    $section->type === 'intro' && ($data['heading'] ?? '') === 'Overview' => [
                        'body' => '<p>The School’s mission is straightforward: train and equip India’s technician workforce with advanced digital and technical skills, systems thinking, and a sense of ethical responsibility.</p><p>Through our flagship International Professional Technologist Program (iPTP) and our nationwide ITI Outreach Program, we bring experiential learning, automation, robotics, and smart manufacturing to students across India. We ensure that lack of access never stands in the way of true talent.</p><ul>'.$points.'</ul>',
                    ],
                    $section->type === 'pillars' => [
                        'eyebrow' => 'Core Pillars', 'heading' => 'Core Pillars',
                        'items' => array_map(fn (int $i): array => [
                            'title' => 'SAMPLE – Core pillar '.($i + 1),
                            'text' => 'SAMPLE – replace with a short description of this pillar.',
                            'image' => $data['items'][$i]['image'] ?? null,
                        ], range(0, 3)),
                    ],
                    $section->type === 'programs_tabs' => ['heading' => 'Programs Built for Impact', 'summaries' => $this->ordered($data['summaries'] ?? [])],
                    $section->type === 'video_feature' => ['heading' => 'Message From The Program Leader'],
                    $section->type === 'people' => ['heading' => 'Featured Faculty', 'members' => $members, 'limit' => null],
                    $section->type === 'media_cards' && ($data['layout'] ?? '') === 'labs' => ['heading' => 'Labs and Infrastructure'],
                    $section->type === 'partners_showcase' => ['heading' => 'Industry and Academic Partnerships'],
                    $section->type === 'achievements' => ['heading' => 'Awards and Achievements'],
                    default => null,
                };
                if ($values) {
                    $section->update(['data' => array_merge($data, $values)]);
                }
                if ($section->type === 'intro' && str_starts_with($data['heading'] ?? '', 'ITE Education Services')) {
                    $section->update(['is_visible' => true]);
                }
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier content can be restored from a database backup.
    }

    /** Program descriptions in the document's order, which the tabs follow. */
    private function ordered(array $summaries): array
    {
        $order = ['iptp-automation', 'iptp-industrial-robotics', 'iptp-semiconductor-manufacturing'];

        return collect($summaries)->sortBy(fn (array $s): int => (int) array_search($s['program'], $order, true))->values()->all();
    }
};
