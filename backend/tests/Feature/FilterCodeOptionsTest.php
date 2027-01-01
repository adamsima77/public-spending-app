<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CpvCode;
use App\Models\NutCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterCodeOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cpv_lookup_is_limited_and_keeps_the_selected_code(): void
    {
        foreach (range(1, 6) as $index) {
            CpvCode::query()->create([
                'code' => '4500000' . $index,
                'name_sk' => 'Stavebné práce',
                'level' => 1,
            ]);
        }

        CpvCode::query()->create([
            'code' => '45100000',
            'name_sk' => 'Cestné práce',
            'level' => 1,
        ]);

        $response = $this->getJson('/api/v1/codelists/cpv-codes?search=stavebné&selected_code=45100000');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.code', '45100000');
    }

    public function test_code_lookup_without_search_does_not_return_unrelated_codes(): void
    {
        CpvCode::query()->create([
            'code' => '45000000',
            'name_sk' => 'Stavebné práce',
            'level' => 1,
        ]);

        $response = $this->getJson('/api/v1/codelists/cpv-codes');

        $response->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_nut_lookup_searches_codes_and_names(): void
    {
        NutCode::query()->create([
            'code' => 'SK023',
            'name_sk' => 'Banskobystrický kraj',
            'level' => 3,
        ]);

        $response = $this->getJson('/api/v1/codelists/nut-codes?search=banskobystrický');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'SK023');
    }
}
