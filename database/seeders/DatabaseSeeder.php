<?php

namespace Database\Seeders;

use App\Models\Gateway;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@betalent.tech'],
            [
                'name'     => 'Admin BeTalent',
                'password' => Hash::make('password'),
            ]
        );

        Gateway::firstOrCreate(
            ['name' => 'gateway1'],
            ['is_active' => true, 'priority' => 1]
        );

        Gateway::firstOrCreate(
            ['name' => 'gateway2'],
            ['is_active' => true, 'priority' => 2]
        );
    }
}
