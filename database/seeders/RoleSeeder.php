<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Creates the four roles used by the boutique (D2/D20):
     * customer, supervisor, seller, developer.
     */
    public function run(): void
    {
        $roles = ['customer', 'supervisor', 'seller', 'developer'];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }
}
