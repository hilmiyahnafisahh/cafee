<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * DATA CONTOH Giant Hope Coffee.
 * Semua nilai di sini adalah perkiraan awal dan WAJIB dicek/diubah owner
 * lewat panel /admin (Pengaturan Cafe, Menu, Bahan Baku, Resep).
 */
class CafeDataSeeder extends Seeder
{
    public function run(): void
    {
        // Sumber: bio Instagram @gianthopecoffee.kds (Des 2026). Alamat & kontak tetap dicek owner.
        foreach ([
            'cafe_name' => 'Giant Hope Coffee',
            'cafe_tagline' => 'Pengen ngopi? Kesini aja!',
            'cafe_address' => 'Kudus, Jawa Tengah (alamat lengkap menunggu konfirmasi owner)',
            'cafe_phone' => '(nomor menunggu konfirmasi owner)',
            'cafe_instagram' => '@gianthopecoffee.kds',
            'cafe_maps_url' => 'https://maps.app.goo.gl/ajfY2BnjdwJtVKZT9',
            'opening_hours' => "Senin: Libur\nSelasa–Kamis: 11.00–21.00\nJumat: 14.00–22.00\nSabtu–Minggu: 11.00–21.00",
            'late_tolerance_minutes' => '15',
            'payment_expiry_minutes' => '15',
        ] as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        $ingredients = collect([
            // nama, satuan, stok, min, harga per satuan
            ['Biji Kopi Arabika', 'gram', 3000, 1000, 250],
            ['Biji Kopi Robusta', 'gram', 2000, 750, 150],
            ['Susu Full Cream', 'ml', 10000, 3000, 20],
            ['Susu Oat', 'ml', 3000, 1000, 45],
            ['Gula Aren Cair', 'ml', 2000, 500, 40],
            ['Sirup Vanilla', 'ml', 1000, 300, 120],
            ['Sirup Caramel', 'ml', 1000, 300, 120],
            ['Bubuk Coklat', 'gram', 1500, 500, 90],
            ['Bubuk Matcha', 'gram', 800, 250, 400],
            ['Teh Hitam', 'gram', 500, 150, 100],
            ['Es Batu', 'gram', 20000, 5000, 2],
            ['Roti Tawar', 'pcs', 40, 10, 1500],
            ['Kentang Beku', 'gram', 5000, 1500, 35],
            ['Cup Plastik 16oz', 'pcs', 300, 100, 900],
            ['Cup Kertas 8oz', 'pcs', 200, 80, 700],
        ])->mapWithKeys(function ($row) {
            [$name, $unit, $stock, $min, $price] = $row;
            $ingredient = Ingredient::firstOrCreate(['name' => $name], [
                'unit' => $unit, 'stock' => $stock, 'min_stock' => $min, 'last_price' => $price,
            ]);

            return [$name => $ingredient];
        });

        $menus = [
            'Coffee' => [
                ['Espresso', 18000, 'Single shot espresso arabika.', ['Biji Kopi Arabika' => 18, 'Cup Kertas 8oz' => 1]],
                ['Americano', 22000, 'Espresso dengan air panas/dingin.', ['Biji Kopi Arabika' => 18, 'Es Batu' => 150, 'Cup Plastik 16oz' => 1]],
                ['Cafe Latte', 28000, 'Espresso dan susu steamed lembut.', ['Biji Kopi Arabika' => 18, 'Susu Full Cream' => 200, 'Cup Plastik 16oz' => 1]],
                ['Cappuccino', 28000, 'Espresso, susu, dan foam tebal.', ['Biji Kopi Arabika' => 18, 'Susu Full Cream' => 150, 'Cup Kertas 8oz' => 1]],
                ['Es Kopi Susu Gula Aren', 25000, 'Signature kopi susu dengan gula aren.', ['Biji Kopi Robusta' => 18, 'Susu Full Cream' => 150, 'Gula Aren Cair' => 30, 'Es Batu' => 150, 'Cup Plastik 16oz' => 1]],
                ['Vanilla Latte', 30000, 'Latte dengan sirup vanilla.', ['Biji Kopi Arabika' => 18, 'Susu Full Cream' => 200, 'Sirup Vanilla' => 20, 'Cup Plastik 16oz' => 1]],
                ['Caramel Macchiato', 32000, 'Susu, espresso, dan caramel.', ['Biji Kopi Arabika' => 18, 'Susu Full Cream' => 200, 'Sirup Caramel' => 25, 'Cup Plastik 16oz' => 1]],
                ['Oat Latte', 33000, 'Latte dengan susu oat.', ['Biji Kopi Arabika' => 18, 'Susu Oat' => 200, 'Cup Plastik 16oz' => 1]],
            ],
            'Non-Coffee' => [
                ['Matcha Latte', 30000, 'Matcha premium dengan susu.', ['Bubuk Matcha' => 10, 'Susu Full Cream' => 200, 'Es Batu' => 150, 'Cup Plastik 16oz' => 1]],
                ['Chocolate', 27000, 'Coklat creamy panas/dingin.', ['Bubuk Coklat' => 30, 'Susu Full Cream' => 200, 'Cup Plastik 16oz' => 1]],
                ['Lemon Tea', 20000, 'Teh hitam segar dengan lemon.', ['Teh Hitam' => 5, 'Es Batu' => 150, 'Cup Plastik 16oz' => 1]],
            ],
            'Food' => [
                ['Roti Bakar Coklat', 22000, 'Roti bakar dengan selai coklat.', ['Roti Tawar' => 2, 'Bubuk Coklat' => 10]],
            ],
            'Snack' => [
                ['French Fries', 20000, 'Kentang goreng renyah.', ['Kentang Beku' => 150]],
            ],
        ];

        $sort = 0;
        foreach ($menus as $categoryName => $items) {
            $category = Category::firstOrCreate(['name' => $categoryName], ['sort' => ++$sort]);

            foreach ($items as [$name, $price, $description, $recipe]) {
                $menu = Menu::firstOrCreate(['name' => $name], [
                    'category_id' => $category->id,
                    'price' => $price,
                    'description' => $description,
                    'is_available' => true,
                ]);

                foreach ($recipe as $ingredientName => $qty) {
                    $menu->recipes()->firstOrCreate(
                        ['ingredient_id' => $ingredients[$ingredientName]->id],
                        ['qty' => $qty],
                    );
                }
            }
        }
    }
}
