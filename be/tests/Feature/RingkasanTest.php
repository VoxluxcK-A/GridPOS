<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RingkasanTest extends TestCase
{
    use RefreshDatabase;

    public function test_ringkasan_menyajikan_omzet_dan_tren_tujuh_hari(): void
    {
        $user = User::factory()->create(['name' => 'Kasir Pagi']);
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
        ])->assertCreated();

        $this->getJson('/api/ringkasan')
            ->assertOk()
            ->assertJsonPath('total_transaksi', 1)
            ->assertJsonPath('omzet', 10000)
            ->assertJsonPath('item_terjual', 2)
            ->assertJsonPath('rata_rata', 10000)
            ->assertJsonCount(7, 'tren')
            ->assertJsonPath('tren.6.omzet', 10000)
            ->assertJsonPath('tren.6.transaksi', 1);
    }

    public function test_riwayat_bisa_difilter_berdasarkan_kata_kunci_dan_tanggal(): void
    {
        $user = User::factory()->create(['name' => 'Kasir Pagi']);
        $product = Product::create([
            'product_name' => 'Pisang goreng',
            'category'     => 'Camilan',
            'price'        => 8000,
            'quantity'     => 10,
            'is_active'    => true,
        ]);

        Sanctum::actingAs($user);

        $kode = $this->postJson('/api/sales', [
            'paid'  => 20000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertCreated()->json('data.kode');

        $this->getJson('/api/sales?cari='.urlencode($kode))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode', $kode);

        $this->getJson('/api/sales?cari=pagi')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/sales?cari=nggak-ada')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/sales?tanggal='.today()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/sales?tanggal=2020-01-01')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_riwayat_bisa_diekspor_ke_csv_sesuai_filter(): void
    {
        $user = User::factory()->create(['name' => 'Kasir Pagi']);
        $product = Product::create([
            'product_name' => 'Nasi goreng',
            'category'     => 'Makanan',
            'price'        => 18000,
            'quantity'     => 10,
            'is_active'    => true,
        ]);

        Sanctum::actingAs($user);

        $kode = $this->postJson('/api/sales', [
            'paid'  => 20000,
            'note'  => 'Sambal dipisah',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertCreated()->json('data.kode');

        $respons = $this->get('/api/sales/export?cari='.urlencode($kode));
        $respons->assertOk();
        $this->assertStringContainsString('text/csv', $respons->headers->get('content-type'));
        $this->assertStringContainsString('attachment', $respons->headers->get('content-disposition'));

        $isi = $respons->streamedContent();
        $this->assertStringContainsString('Kode,Tanggal,Kasir,Item,Total,Dibayar,Kembalian,Catatan', $isi);
        $this->assertStringContainsString($kode, $isi);
        $this->assertStringContainsString('1x Nasi goreng', $isi);
        $this->assertStringContainsString('Sambal dipisah', $isi);

        $kosong = $this->get('/api/sales/export?cari=nggak-ada');
        $kosong->assertOk();
        $this->assertStringNotContainsString($kode, $kosong->streamedContent());
    }
}
