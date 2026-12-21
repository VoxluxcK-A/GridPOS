<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_bisa_melihat_menu(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
    }

    public function test_kasir_bisa_masuk(): void
    {
        User::factory()->create([
            'email' => 'kasir@gridpos.test',
        ]);

        $this->postJson('/api/login', [
            'email'    => 'kasir@gridpos.test',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['token', 'user' => ['name', 'email']]);
    }

    public function test_checkout_mengurangi_stok_dan_menghitung_kembalian(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'product_name' => 'Es teh manis',
            'category'     => 'Minuman',
            'price'        => 5000,
            'quantity'     => 10,
            'is_active'    => true,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/sales', [
            'paid'  => 20000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.total', 10000)
            ->assertJsonPath('data.kembalian', 10000);

        $this->assertSame(8, $product->fresh()->quantity);
    }

    public function test_stok_tidak_cukup_tidak_mengurangi_menu(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'product_name' => 'Kopi susu',
            'category'     => 'Minuman',
            'price'        => 10000,
            'quantity'     => 1,
            'is_active'    => true,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/sales', [
            'paid'  => 50000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ])->assertStatus(422);

        $this->assertSame(1, $product->fresh()->quantity);
        $this->assertDatabaseCount('sales', 0);
    }
}
