<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\ApiKey;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash; 
use Illuminate\Support\Str;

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
        // $this->call(RoleSeeder::class);
        $this->call(CustomerServiceSeeder::class);
        
        User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name'               => 'Superadmin',
                'username'           => 'superadmin',
                'email'              => 'superadmin@admin.com',
                'password'           => Hash::make('superadmin'),
                'role'               => 'superadmin',
                'role_id'            => 1,
                'status'             => 'active',
                'profile_photo_path' => 'images/user/default.png',
                'email_verified_at'  => now(),
                'region_id'          => 1,
            ]
        );

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'               => 'Admin',
                'username'           => 'admin',
                'email'              => 'admin@mail.com',
                'password'           => Hash::make('admin'),
                'role'               => 'admin',
                'role_id'            => 2,
                'status'             => 'active',
                'profile_photo_path' => 'images/user/default.png',
                'email_verified_at'  => now(),
                'region_id'          => 1,
            ]
        );

        User::updateOrCreate(
            [
                'name'               => 'Pengguna',
                'email'              => 'pengguna@mail.com',
                'password'           => Hash::make('pengguna'),
                'role'               => 'pengguna',
                'role_id'            => 3,
                'status'             => 'active',
                'profile_photo_path' => 'images/user/default.png',
                'email_verified_at'  => now(),
                'region_id'          => 1,
            ]
        );

        User::updateOrCreate(
            [
                'name'               => 'Caregiver',
                'email'              => 'caregiver@mail.com',
                'password'           => Hash::make('caregiver'),
                'role'               => 'caregiver',
                'role_id'            => 4,
                'status'             => 'active',
                'profile_photo_path' => 'images/user/default.png',
                'email_verified_at'  => now(),
                'region_id'          => 1,
            ]
        );

        $keys = [
            [
                'name'      => 'Mobile App Android',
                'key'       => Str::random(64),
                'is_active' => true,
            ],
            [
                'name'      => 'Development / Testing',
                'key'       => Str::random(64),
                'is_active' => true,
            ],
        ];

        foreach ($keys as $data) {
            ApiKey::firstOrCreate(
                ['name' => $data['name']],
                $data
            );
        }

        // Tampilkan key yang di-generate ke console
        $this->command->info('=== API Keys Generated ===');
        ApiKey::all()->each(function ($apiKey) {
            $status = $apiKey->is_active ? 'Active' : 'Inactive';
            $this->command->line("{$status} | {$apiKey->name}: {$apiKey->key}");
        });
    }
}
