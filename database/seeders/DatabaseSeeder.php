<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SchoolSettingSeeder::class,
            GradingScaleSeeder::class,
            AssessmentComponentSeeder::class,
            UserSeeder::class,
            AcademicStructureSeeder::class,
            StudentSeeder::class,
            ScoreSeeder::class,
        ]);
    }
}
