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
        // User::factory(10)->create();
        $this->call(MenuSeeder::class);
        $this->call(RoleSeeder::class);
        $this->call(CustomerServiceSeeder::class);
        
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'               => 'Admin',
                'username'           => 'admin',
                'email'              => 'admin@admin.com',
                'password'           => Hash::make('admin'),
                'role'               => 'admin',
                'profile_photo_path' => null,
                'email_verified_at'  => now(),
            ]
        );

        User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name'               => 'Super Admin',
                'username'           => 'superadmin',
                'email'              => 'superadmin@admin.com',
                'password'           => Hash::make('superadmin'),
                'role'               => 'superadmin',
                'profile_photo_path' => null,
                'email_verified_at'  => now(),
            ]
        );
    }
}
