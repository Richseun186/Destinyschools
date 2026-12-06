<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductionSeeder extends Seeder
{
    /**
     * Seed the reference data the application needs to operate, plus a single
     * administrator account.
     *
     * Unlike DatabaseSeeder this creates no demo sessions, classes, students,
     * teachers or scores, so it is safe to run against a production database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SchoolSettingSeeder::class,
            GradingScaleSeeder::class,
            AssessmentComponentSeeder::class,
        ]);

        $email = config('rms.admin.email');
        $password = config('rms.admin.password') ?: Str::password(16);

        /** @var User $admin */
        $admin = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => config('rms.admin.name', 'Administrator'),
                'password' => $password,
                'is_active' => true,
            ],
        );

        if ($admin->email_verified_at === null) {
            $admin->forceFill(['email_verified_at' => now()])->save();
        }

        $admin->assignRole('admin');

        $this->command?->info("Administrator ready: {$email}");

        if (! config('rms.admin.password')) {
            $this->command?->warn("Generated administrator password: {$password}");
        }
    }
}
