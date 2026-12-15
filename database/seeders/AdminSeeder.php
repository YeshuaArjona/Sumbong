<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // unguarded() lets us set 'role' even though it is not fillable.
        User::unguarded(function () {
            User::firstOrCreate(
                ['email' => 'admin@sumbong.test'],
                [
                    'userID'    => 'USR0000',            // your table requires IDs starting with USR
                    'name'      => 'Barangay Admin',
                    'birthdate' => '1990-01-01',
                    'password'  => 'Password123',       // hashed automatically by the model
                    'contactNo' => '09123456789',
                    'address'   => 'Barangay Hall',
                    'role'      => User::ROLE_ADMIN,
                ]
            );
        });
    }
}