<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockAdjustmentApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedItem(int $stock = 10): array
    {
        $user = User::factory()->create();
        $item = Item::create([
            'user_id' => $user->id,
            'name' => 'Switch Cisco 24 Port',
            'description' => 'Perangkat lab jaringan',
            'price' => 3500000,
            'stock' => $stock,
        ]);

        return [$user, $item];
    }

    public function test_ac1_authenticated_user_can_adjust_stock_atomically(): void
    {
        [$user, $item] = $this->seedItem(10);
        Sanctum::actingAs($user);

        $res = $this->postJson("/api/items/{$item->id}/adjustments", [
            'delta' => 5,
            'reason' => 'Restock dari pengadaan',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.delta', 5)
            ->assertJsonPath('data.stock_before', 10)
            ->assertJsonPath('data.stock_after', 15);

        $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 15]);
        $this->assertDatabaseHas('stock_adjustments', [
            'item_id' => $item->id,
            'user_id' => $user->id,
            'delta' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
        ]);
    }

    public function test_ac2_rejects_adjustment_that_causes_negative_stock(): void
    {
        [$user, $item] = $this->seedItem(5);
        Sanctum::actingAs($user);

        $res = $this->postJson("/api/items/{$item->id}/adjustments", [
            'delta' => -6,
            'reason' => 'Pengambilan melebihi stok tersedia',
        ]);

        $res->assertStatus(422);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 5]);
        $this->assertDatabaseCount('stock_adjustments', 0);
    }

    public function test_ac3_reduction_over_50_percent_requires_reason_at_least_10_chars(): void
    {
        [$user, $item] = $this->seedItem(10);
        Sanctum::actingAs($user);

        // -6 dari 10 (60% > 50%) dengan alasan terlalu pendek -> wajib 422
        $resShort = $this->postJson("/api/items/{$item->id}/adjustments", [
            'delta' => -6,
            'reason' => 'rusak',
        ]);
        $resShort->assertStatus(422);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 10]);

        // Dengan alasan >= 10 karakter -> lulus 201
        $resValid = $this->postJson("/api/items/{$item->id}/adjustments", [
            'delta' => -6,
            'reason' => 'Distribusi unit ke laboratorium gedung selatan',
        ]);
        $resValid->assertStatus(201)
            ->assertJsonPath('data.stock_after', 4);
    }

    public function test_ac4_history_requires_auth_and_returns_adjustments(): void
    {
        [$user, $item] = $this->seedItem(10);

        $this->getJson("/api/items/{$item->id}/adjustments")->assertStatus(401);

        Sanctum::actingAs($user);
        $this->postJson("/api/items/{$item->id}/adjustments", ['delta' => 3])->assertStatus(201);

        $this->getJson("/api/items/{$item->id}/adjustments")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.delta', 3);
    }
}
