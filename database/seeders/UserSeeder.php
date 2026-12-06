<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'System Administrator', 'password' => $password, 'is_active' => true, 'email_verified_at' => now()],
        );
        $admin->assignRole('admin');

        $teacher = User::query()->firstOrCreate(
            ['email' => 'teacher@example.com'],
            ['name' => 'Mrs. Grace Teacher', 'password' => $password, 'is_active' => true, 'email_verified_at' => now()],
        );
        $teacher->assignRole('teacher');

        // Additional teachers for assignment coverage.
        User::factory()
            ->count(5)
            ->create()
            ->each(fn (User $user) => $user->assignRole('teacher'));

        $parent = User::query()->firstOrCreate(
            ['email' => 'parent@example.com'],
            ['name' => 'Mr. Guardian Parent', 'password' => $password, 'is_active' => true, 'email_verified_at' => now()],
        );
        $parent->assignRole('parent');
    }
}
