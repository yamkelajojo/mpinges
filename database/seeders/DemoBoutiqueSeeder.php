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
            ['title' => 'Rosewood Slip Dress', 'category' => 'women', 'price' => 899, 'image' => 'https://fakestoreapi.com/img/71HblAHs5xL._AC_UY879_-2.jpg'],
            ['title' => 'Dusk Linen Blazer', 'category' => 'women', 'price' => 1299, 'image' => 'https://fakestoreapi.com/img/71z3kpMAYsL._AC_UY879_.jpg'],
            ['title' => 'Blush Knit Cardigan', 'category' => 'women', 'price' => 649, 'image' => 'https://fakestoreapi.com/img/51eg55uWmdL._AC_UX679_.jpg'],
            ['title' => 'Ink Relaxed Tee', 'category' => 'unisex', 'price' => 349, 'image' => 'https://fakestoreapi.com/img/71-3HjGNDUL._AC_SY879._SX._UX._SY._UY_.jpg'],
            ['title' => 'Sandstone Wide Leg Trousers', 'category' => 'women', 'price' => 799, 'image' => 'https://fakestoreapi.com/img/61pHAEJ4NML._AC_UX679_.jpg'],
            ['title' => 'Little Rose Pinafore', 'category' => 'kids', 'price' => 429, 'image' => 'https://fakestoreapi.com/img/71li-ujtlUL._AC_UX679_.jpg'],
            ['title' => 'Onyx Leather Belt', 'category' => 'accessories', 'price' => 299, 'image' => 'https://fakestoreapi.com/img/71pWzhdJNwL._AC_UL640_QL65_ML3_.jpg'],
            ['title' => 'Petal Silk Scarf', 'category' => 'accessories', 'price' => 249, 'image' => 'https://fakestoreapi.com/img/61sbMiUnoGL._AC_UL640_QL65_ML3_.jpg'],
        ];

        foreach ($pieces as $piece) {
            Product::factory()
                ->hasVariants(4)
                ->create([
                    'title' => $piece['title'],
                    'category' => $piece['category'],
                    'base_price' => $piece['price'],
                    'images' => [$piece['image']],
                    'status' => 'active',
                ]);
        }
    }
}
