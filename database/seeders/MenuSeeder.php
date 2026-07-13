<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['name' => 'Makanan Utama', 'icon' => 'main', 'items' => [
                ['Nasi Goreng Kampung', 'Nasi goreng dengan telur, ayam suwir, dan kerupuk.', 22000, true],
                ['Ayam Bakar Madu', 'Ayam bakar bumbu kecap madu, sambal, lalapan.', 28000, true],
                ['Mie Goreng Spesial', 'Mie goreng dengan bakso, telur, dan sayuran.', 20000, false],
                ['Soto Ayam Lamongan', 'Kuah kaldu bening, koya gurih, dan suwiran ayam.', 24000, false],
                ['Iga Bakar Rica', 'Iga sapi empuk dengan bumbu rica pedas.', 45000, true],
            ]],
            ['name' => 'Camilan', 'icon' => 'snack', 'items' => [
                ['Kentang Goreng', 'Kentang renyah dengan saus sambal & mayo.', 15000, false],
                ['Pisang Cokelat Keju', 'Pisang goreng crispy topping cokelat & keju.', 16000, false],
                ['Tahu Crispy', 'Tahu goreng tepung dengan bumbu tabur.', 12000, false],
            ]],
            ['name' => 'Minuman', 'icon' => 'drink', 'items' => [
                ['Es Teh Manis', 'Teh manis dingin segar.', 6000, false],
                ['Es Jeruk Peras', 'Jeruk peras asli tanpa pemanis buatan.', 10000, false],
                ['Kopi Susu Gula Aren', 'Espresso, susu, dan gula aren.', 18000, true],
                ['Es Cokelat', 'Cokelat dingin creamy.', 15000, false],
                ['Air Mineral', 'Botol 600 ml.', 5000, false],
            ]],
            ['name' => 'Pencuci Mulut', 'icon' => 'dessert', 'items' => [
                ['Es Campur', 'Aneka buah, cincau, dan sirup.', 17000, false],
                ['Puding Cokelat', 'Puding lembut dengan vla vanila.', 13000, false],
            ]],
        ];

        foreach ($data as $ci => $cat) {
            $category = Category::firstOrCreate(
                ['name' => $cat['name']],
                ['icon' => $cat['icon'], 'sort_order' => $ci],
            );

            foreach ($cat['items'] as $ii => $item) {
                [$name, $desc, $price, $signature] = $item;
                MenuItem::firstOrCreate(
                    ['category_id' => $category->id, 'name' => $name],
                    [
                        'description'  => $desc,
                        'price'        => $price,
                        'is_available' => true,
                        'is_signature' => $signature,
                        'sort_order'   => $ii,
                    ],
                );
            }
        }
    }
}
