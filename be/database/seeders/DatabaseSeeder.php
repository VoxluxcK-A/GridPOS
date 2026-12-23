<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name'     => env('SEED_NAME', 'Kasir Warung'),
            'email'    => env('SEED_EMAIL', 'kasir@gridpos.test'),
            'password' => Hash::make(env('SEED_PASSWORD', 'password')),
        ]);

        $menu = [
            ['Nasi goreng spesial', 'Nasi goreng dengan telur, ayam suwir, dan kerupuk.', 'Makanan', 18000, 20],
            ['Mie ayam', 'Mie dengan ayam cincang, pangsit, dan sawi.', 'Makanan', 15000, 18],
            ['Ayam geprek', 'Ayam goreng tepung, sambal bawang, lalapan.', 'Makanan', 20000, 12],
            ['Nasi telur dadar', 'Nasi putih, telur dadar, dan sambal.', 'Makanan', 12000, 15],
            ['Es teh manis', 'Teh seduh dingin, gulanya pas.', 'Minuman', 5000, 3],
            ['Es jeruk', 'Jeruk peras, es batu, tanpa pemanis tambahan.', 'Minuman', 7000, 16],
            ['Kopi susu', 'Kopi tubruk dicampur susu kental manis.', 'Minuman', 10000, 14],
            ['Teh tarik', 'Teh susu yang diseduh panas.', 'Minuman', 8000, 10],
            ['Pisang goreng', 'Pisang goreng tepung, empat potong.', 'Camilan', 8000, 22],
            ['Roti bakar cokelat', 'Roti tawar bakar isi meses dan susu.', 'Camilan', 12000, 9],
            ['Tahu crispy', 'Tahu goreng tepung, disajikan dengan cabe rawit.', 'Camilan', 10000, 11],
        ];

        foreach ($menu as [$nama, $deskripsi, $jenis, $harga, $stok]) {
            Product::create([
                'product_name'        => $nama,
                'product_description' => $deskripsi,
                'category'            => $jenis,
                'price'               => $harga,
                'quantity'            => $stok,
                'is_active'           => true,
            ]);
        }
    }
}
