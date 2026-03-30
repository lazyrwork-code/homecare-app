<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Superadmin',
                'slug' => 'superadmin',
                'description' => 'Akses penuh ke semua fitur sistem',
                'is_active' => true,
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Akses admin dengan beberapa batasan',
                'is_active' => true,
            ],
            [
                'name' => 'Pengguna',
                'slug' => 'user',
                'description' => 'Akses pengguna di mobile',
                'is_active' => true,
            ],
            [
                'name' => 'Caregiver',
                'slug' => 'caregiver',
                'description' => 'Akses di mobile ke beberapa fitur',
                'is_active' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
