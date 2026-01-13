<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Status;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        User::factory()->create([
            'name' => 'Dev',
            'email' => 'dev@test.com',
            'role' => 'developer',
            'password' => bcrypt('password'),
        ]);

        // Tambahkan seeder untuk Status & Severity agar UI tidak kosong
        Status::create(['name' => 'Waiting', 'sort_order' => 1]);
        Status::create(['name' => 'In Progress', 'sort_order' => 2]);
        Status::create(['name' => 'Completed', 'sort_order' => 3]);
    }
}
