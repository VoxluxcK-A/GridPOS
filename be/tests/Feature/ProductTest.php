<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_bisa_menambah_mengubah_dan_menghapus_menu(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $respons = $this->postJson('/api/products', [
            'product_name'        => 'Seblak',
            'product_description' => 'Kerupuk basah pedas.',
            'category'            => 'Makanan',
            'price'               => 13000,
            'quantity'            => 8,
            'is_active'           => true,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Seblak')
            ->assertJsonPath('data.price', 13000);

        $id = $respons->json('data.id');

        $this->putJson("/api/products/{$id}", [
            'price'     => 15000,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.price', 15000)
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/products/{$id}")->assertNoContent();

        $this->assertDatabaseMissing('products', ['id' => $id]);
    }

    public function test_daftar_menu_bisa_dicari_dan_disaring_yang_aktif(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Product::create([
            'product_name' => 'Kopi susu',
            'category'     => 'Minuman',
            'price'        => 10000,
            'quantity'     => 10,
            'is_active'    => true,
        ]);

        Product::create([
            'product_name' => 'Kopi hitam',
            'category'     => 'Minuman',
            'price'        => 7000,
            'quantity'     => 5,
            'is_active'    => false,
        ]);

        $this->getJson('/api/products?cari=kopi')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/products?cari=kopi&aktif_saja=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kopi susu');
    }

    public function test_menu_yang_sudah_terjual_bisa_dihapus_tanpa_menghapus_riwayat(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $product = Product::create([
            'product_name' => 'Es teh manis',
            'category'     => 'Minuman',
            'price'        => 5000,
            'quantity'     => 10,
            'is_active'    => true,
        ]);

        $this->postJson('/api/sales', [
            'paid'  => 10000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertCreated();

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseHas('sale_items', [
            'product_name' => 'Es teh manis',
            'product_id'   => null,
        ]);

        $this->getJson('/api/sales')
            ->assertOk()
            ->assertJsonPath('data.0.items.0.name', 'Es teh manis');
    }
}
