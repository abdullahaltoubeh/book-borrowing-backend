<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('library.admin');

        $admin = User::firstOrNew(['phone' => PhoneNumber::normalize($config['phone'])]);
        $admin->fill([
            'name' => $config['name'],
            'password' => $config['password'],
            'locale' => 'ar',
        ]);
        $admin->role = UserRole::Admin;
        $admin->phone_verified_at ??= now();
        $admin->save();
    }
}
