<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            [
                'name'      => 'School A Admin',
                'email'     => 'admin@schoola.com',
                'password'  => Hash::make('password123'),
            ],
            [
                'name'      => 'School B Admin',
                'email'     => 'admin@schoolb.com',
                'password'  => Hash::make('password123'),
            ]
        ];


        foreach ($admins as $admin) {
            User::create($admin);
        }
    }
}
