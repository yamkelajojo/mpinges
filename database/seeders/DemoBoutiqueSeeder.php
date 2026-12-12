<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoBoutiqueSeeder extends Seeder
{
    public function run(): void
    {
        $staff = [
            ['name' => 'Mpinge Owner', 'email' => 'seller@mpinge.test', 'role' => 'seller'],
            ['name' => 'Store Supervisor', 'email' => 'supervisor@mpinge.test', 'role' => 'supervisor'],
            ['name' => 'Developer', 'email' => 'developer@mpinge.test', 'role' => 'developer'],
            ['name' => 'Demo Customer', 'email' => 'customer@mpinge.test', 'role' => 'customer'],
        ];

        foreach ($staff as $person) {
            $user = User::firstOrCreate(
                ['email' => $person['email']],
                [
                    'name' => $person['name'],
                    'password' => Hash::make('password'),
                    'role' => $person['role'],
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$person['role']]);
        }

        if (Product::query()->exists()) {
            return;
        }

        $pieces = [
            ['title' => 'Rosewood Slip Dress', 'category' => 'women', 'price' => 899],
            ['title' => 'Dusk Linen Blazer', 'category' => 'women', 'price' => 1299],
            ['title' => 'Blush Knit Cardigan', 'category' => 'women', 'price' => 649],
            ['title' => 'Ink Relaxed Tee', 'category' => 'unisex', 'price' => 349],
            ['title' => 'Sandstone Wide Leg Trousers', 'category' => 'women', 'price' => 799],
            ['title' => 'Little Rose Pinafore', 'category' => 'kids', 'price' => 429],
            ['title' => 'Onyx Leather Belt', 'category' => 'accessories', 'price' => 299],
            ['title' => 'Petal Silk Scarf', 'category' => 'accessories', 'price' => 249],
        ];

        foreach ($pieces as $piece) {
            Product::factory()
                ->hasVariants(4)
                ->create([
                    'title' => $piece['title'],
                    'category' => $piece['category'],
                    'base_price' => $piece['price'],
                    'status' => 'active',
                ]);
        }
    }
}
