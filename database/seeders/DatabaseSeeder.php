<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            MasterDataPermissionSeeder::class,
            MenuSeeder::class,
            MasterDataMenuSeeder::class,
            DokumenControlPermissionSeeder::class,
            DokumenControlMenuSeeder::class,
            InventoryPermissionSeeder::class,
            InventoryMenuSeeder::class,
            NavigationMenuSeeder::class,
            UserSeeder::class,
            MasterDataSeeder::class,
        ]);
    }
}
