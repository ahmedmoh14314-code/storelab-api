<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo accounts and the store catalog.
     */
    public function run(): void
    {
        $this->demoUser('Store Admin', 'admin@storelab.test', 'admin');
        $this->demoUser('Demo Customer', 'customer@storelab.test', 'customer');

        $this->call(CatalogSeeder::class);
    }

    private function demoUser(string $name, string $email, string $role): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = 'password';
        $user->role = $role;
        $user->save();
    }
}
