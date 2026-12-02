<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@digitalstock.com'],
            [
                'name' => 'Admin Digital Stock',
                'phone_number' => '6282114448178',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@digitalstock.com'],
            [
                'name' => 'Staf Gudang',
                'phone_number' => '6282114448179',
                'password' => Hash::make('password123'),
                'role' => 'staff',
            ]
        );
    }
}
