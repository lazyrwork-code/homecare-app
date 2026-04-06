<?php

namespace Database\Seeders;

use App\Models\CustomerService;
use Illuminate\Database\Seeder;

class CustomerServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customerServices = [
            [
                'name' => 'Admin Sarah',
                'whatsapp_number' => '628123456789',
                'email' => 'cs@somahomecare.com',
                'is_active' => true,
                'order' => 1,
            ],
            [
                'name' => 'Admin Budi',
                'whatsapp_number' => '628987654321',
                'email' => 'cs2@somahomecare.com',
                'is_active' => true,
                'order' => 2,
            ],
        ];

        foreach ($customerServices as $cs) {
        CustomerService::updateOrCreate(
            ['email' => $cs['email']], 
            $cs                        
        );
    }
    }
}
