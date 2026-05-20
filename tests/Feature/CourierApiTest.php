<?php

namespace Tests\Feature;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    // ---------- index ----------

    public function test_index_returns_paginated_results_sorted_by_name_by_default(): void
    {
        Courier::factory()->create(['name' => 'Charlie']);
        Courier::factory()->create(['name' => 'Alice']);
        Courier::factory()->create(['name' => 'Bob']);

        $response = $this->getJson('/api/couriers');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'name', 'email', 'level', 'created_at']],
                'links',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $names = array_column($response->json('data'), 'name');
        $this->assertSame(['Alice', 'Bob', 'Charlie'], $names);
    }

    public function test_index_pagination_respects_per_page(): void
    {
        Courier::factory()->count(7)->create();

        $response = $this->getJson('/api/couriers?per_page=3');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
        $this->assertSame(3, $response->json('meta.per_page'));
        $this->assertSame(7, $response->json('meta.total'));
        $this->assertSame(3, $response->json('meta.last_page'));
    }

    public function test_index_can_sort_by_registered_at_desc(): void
    {
        $oldest = Courier::factory()->create(['name' => 'Zed', 'created_at' => now()->subDays(3)]);
        $middle = Courier::factory()->create(['name' => 'Anna', 'created_at' => now()->subDays(2)]);
        $newest = Courier::factory()->create(['name' => 'Mark', 'created_at' => now()->subDay()]);

        $response = $this->getJson('/api/couriers?sort=registered_at');

        $response->assertOk();
        $ids = array_column($response->json('data'), 'id');
        $this->assertSame([$newest->id, $middle->id, $oldest->id], $ids);
    }

    public function test_index_search_matches_all_tokens_across_full_name(): void
    {
        $target = Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'Budi Santoso']);
        Courier::factory()->create(['name' => 'Agung Pratama']);
        Courier::factory()->create(['name' => 'Siti Aminah']);

        $response = $this->getJson('/api/couriers?search=budi+agung');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame($target->id, $data[0]['id']);
    }

    public function test_index_search_is_case_insensitive(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung']);

        $response = $this->getJson('/api/couriers?search=BUDI');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_index_filters_by_level_csv(): void
    {
        Courier::factory()->level(1)->create();
        $l2 = Courier::factory()->level(2)->create();
        $l3 = Courier::factory()->level(3)->create();
        Courier::factory()->level(4)->create();
        Courier::factory()->level(5)->create();

        $response = $this->getJson('/api/couriers?level=2,3');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->sort()->values()->all();
        $this->assertSame([$l2->id, $l3->id], $ids);
    }

    public function test_index_ignores_out_of_range_levels(): void
    {
        Courier::factory()->level(1)->create();
        $l2 = Courier::factory()->level(2)->create();

        $response = $this->getJson('/api/couriers?level=2,9,foo');

        $response->assertOk();
        $ids = array_column($response->json('data'), 'id');
        $this->assertSame([$l2->id], $ids);
    }

    public function test_index_combines_search_and_level_filter(): void
    {
        $match = Courier::factory()->level(2)->create(['name' => 'Budi Agung']);
        Courier::factory()->level(4)->create(['name' => 'Budi Agung']);
        Courier::factory()->level(2)->create(['name' => 'Other Name']);

        $response = $this->getJson('/api/couriers?search=budi+agung&level=2,3');

        $response->assertOk();
        $ids = array_column($response->json('data'), 'id');
        $this->assertSame([$match->id], $ids);
    }

    // ---------- show ----------

    public function test_show_returns_all_courier_fields(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->getJson("/api/couriers/{$courier->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $courier->id)
            ->assertJsonPath('data.email', $courier->email)
            ->assertJsonStructure([
                'data' => [
                    'id', 'name', 'email', 'phone', 'nik', 'level',
                    'vehicle_type', 'vehicle_plate', 'address', 'is_active',
                    'created_at', 'updated_at',
                ],
            ]);
    }

    public function test_show_returns_404_for_missing_courier(): void
    {
        $this->getJson('/api/couriers/999999')->assertNotFound();
    }

    // ---------- store ----------

    public function test_store_persists_courier_with_valid_payload(): void
    {
        $payload = [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'nik' => '3201010101010001',
            'level' => 3,
            'vehicle_type' => 'motorcycle',
            'vehicle_plate' => 'B 1234 ABC',
            'address' => 'Jl. Mawar No. 1',
        ];

        $response = $this->postJson('/api/couriers', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Budi Santoso')
            ->assertJsonPath('data.level', 3);

        $this->assertDatabaseHas('couriers', [
            'email' => 'budi@example.test',
            'name' => 'Budi Santoso',
            'level' => 3,
        ]);
    }

    public function test_store_rejects_missing_required_fields(): void
    {
        $response = $this->postJson('/api/couriers', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'level']);
    }

    public function test_store_rejects_level_outside_1_to_5(): void
    {
        $base = [
            'name' => 'X', 'email' => 'x@example.test', 'phone' => '0811',
        ];

        $this->postJson('/api/couriers', $base + ['level' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['level']);

        $this->postJson('/api/couriers', $base + ['level' => 6])
            ->assertUnprocessable()->assertJsonValidationErrors(['level']);
    }

    public function test_store_rejects_duplicate_email(): void
    {
        Courier::factory()->create(['email' => 'dup@example.test']);

        $response = $this->postJson('/api/couriers', [
            'name' => 'X', 'email' => 'dup@example.test',
            'phone' => '0811', 'level' => 2,
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_store_rejects_invalid_vehicle_type(): void
    {
        $response = $this->postJson('/api/couriers', [
            'name' => 'X', 'email' => 'x@example.test',
            'phone' => '0811', 'level' => 1, 'vehicle_type' => 'skateboard',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['vehicle_type']);
    }

    // ---------- update ----------

    public function test_update_modifies_courier(): void
    {
        $courier = Courier::factory()->create(['level' => 1, 'name' => 'Old Name']);

        $response = $this->patchJson("/api/couriers/{$courier->id}", [
            'name' => 'New Name',
            'level' => 4,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.level', 4);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'New Name',
            'level' => 4,
        ]);
    }

    public function test_update_allows_keeping_own_email(): void
    {
        $courier = Courier::factory()->create(['email' => 'me@example.test']);

        $response = $this->patchJson("/api/couriers/{$courier->id}", [
            'email' => 'me@example.test',
            'name' => 'Renamed',
        ]);

        $response->assertOk();
    }

    public function test_update_rejects_email_already_taken_by_another(): void
    {
        Courier::factory()->create(['email' => 'taken@example.test']);
        $courier = Courier::factory()->create(['email' => 'mine@example.test']);

        $response = $this->patchJson("/api/couriers/{$courier->id}", [
            'email' => 'taken@example.test',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_update_rejects_invalid_level(): void
    {
        $courier = Courier::factory()->create();

        $this->patchJson("/api/couriers/{$courier->id}", ['level' => 99])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);
    }

    // ---------- destroy ----------

    public function test_destroy_removes_courier_from_database(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->deleteJson("/api/couriers/{$courier->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('couriers', ['id' => $courier->id]);
    }

    public function test_destroy_returns_404_for_missing_courier(): void
    {
        $this->deleteJson('/api/couriers/999999')->assertNotFound();
    }
}
