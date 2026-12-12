<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoBorrowerSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['phone' => '+963911111111'],
            [
                'name' => 'Demo Borrower',
                'password' => 'Password@123',
                'locale' => 'ar',
                'address' => 'Mazzeh, Street 10',
                'city' => 'Damascus',
            ]
        );
    }
}
