<?php

namespace Tests\Feature;

use App\Livewire\NationalityAndStateInputFields;
use App\Services\Location\LocationCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppCountryListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_allow_list_matches_countries_in_the_world_catalog(): void
    {
        $catalog = collect(json_decode(
            (string) file_get_contents(base_path('vendor/nnjeim/world/resources/json/countries.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        ))->pluck('iso2');

        $missing = array_values(array_diff(config('world.allowed_countries'), $catalog->all()));

        $this->assertSame([], $missing);
    }

    public function test_pickers_omit_countries_where_whatsapp_is_not_the_usual_channel(): void
    {
        $offered = config('world.allowed_countries');

        foreach (['US', 'GB', 'CA', 'AU', 'NZ', 'JP', 'KR', 'CN', 'TW', 'TH', 'VN', 'PH'] as $code) {
            $this->assertNotContains($code, $offered);
        }

        foreach (['IN', 'AE', 'SA', 'MY', 'SG', 'ID', 'NG', 'DE', 'BR'] as $code) {
            $this->assertContains($code, $offered);
        }
    }

    public function test_address_pickers_only_list_allowed_countries_already_in_the_catalog(): void
    {
        $this->insertCountry('IN', 'India');
        $this->insertCountry('AE', 'United Arab Emirates');
        $this->insertCountry('MY', 'Malaysia');
        $this->insertCountry('SG', 'Singapore');
        $this->insertCountry('ID', 'Indonesia');
        $this->insertCountry('US', 'United States');
        $this->insertCountry('GB', 'United Kingdom');
        $this->insertCountry('CA', 'Canada');

        $names = app(LocationCatalog::class)->countries()->pluck('name')->all();

        $this->assertEqualsCanonicalizing([
            'India',
            'United Arab Emirates',
            'Malaysia',
            'Singapore',
            'Indonesia',
        ], $names);

        Livewire::test(NationalityAndStateInputFields::class)
            ->assertSee('India')
            ->assertSee('Malaysia')
            ->assertDontSee('United States')
            ->assertDontSee('United Kingdom')
            ->assertDontSee('Canada');

        Livewire::test(NationalityAndStateInputFields::class, ['country' => 'United States'])
            ->assertSet('country', 'United States')
            ->assertSee('United States')
            ->assertSee('India');
    }

    private function insertCountry(string $iso2, string $name): void
    {
        DB::table('countries')->insert([
            'iso2' => $iso2,
            'name' => $name,
            'status' => 1,
            'phone_code' => '0',
            'iso3' => $iso2.'X',
            'region' => 'Test',
            'subregion' => 'Test',
        ]);
    }
}
