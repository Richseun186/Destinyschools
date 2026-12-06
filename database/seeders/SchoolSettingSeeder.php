<?php

namespace Database\Seeders;

use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;

class SchoolSettingSeeder extends Seeder
{
    public function run(): void
    {
        SchoolSetting::query()->updateOrCreate(['id' => 1], [
            'name' => 'Bright Future College',
            'motto' => 'Knowledge, Integrity, Service',
            'address' => '12 Education Way, Lagos, Nigeria',
            'phone' => '+234 800 000 0000',
            'email' => 'info@brightfuture.edu.ng',
            'principal_name' => 'Dr. A. O. Balogun',
        ]);
    }
}
