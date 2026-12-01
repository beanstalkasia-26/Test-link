<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\PartnershipCategory;
use App\Support\Presenters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_cards_are_tagged_from_their_category(): void
    {
        $this->assertSame('Academic Partnership', $this->tagFor('Academic partners', 'academic'));
        $this->assertSame('Corporate Partnership', $this->tagFor('Industry partners', 'industry'));
        $this->assertSame('Research Partnership', $this->tagFor('Research Partners', 'research'));
        $this->assertNull(Presenters::partnerCard(Partner::query()->create(['name' => 'None', 'slug' => 'none']))['tag']);
    }

    private function tagFor(string $name, string $slug): ?string
    {
        $category = PartnershipCategory::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        $category->update(['name' => $name]);
        $partner = Partner::query()->create(['name' => $slug, 'slug' => 'p-'.$slug, 'partnership_category_id' => $category->id]);

        return Presenters::partnerCard($partner->fresh())['tag'];
    }
}
