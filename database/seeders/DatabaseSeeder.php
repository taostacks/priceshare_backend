<?php

namespace Database\Seeders;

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
        $this->call(CategoryTagSeeder::class);
        if (app()->environment(['local', 'testing'])) {
            $this->call(DummyDataSeeder::class);
        }

        $adminEmail = env('ADMIN_EMAIL');
        if ($adminEmail) {
            User::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => env('ADMIN_NAME', 'PriceShare Admin'),
                    'password' => Hash::make(env('ADMIN_PASSWORD', bin2hex(random_bytes(16)))),
                    'role' => 'admin',
                ]
            );
        }
    }
}
