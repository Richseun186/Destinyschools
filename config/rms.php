<?php

return [

    /*
    |--------------------------------------------------------------------------
    | First Admin Account
    |--------------------------------------------------------------------------
    |
    | Credentials used by Database\Seeders\ProductionSeeder to create the first
    | administrator. These are read through config() rather than env() so they
    | keep working when the configuration is cached in production. If no
    | password is supplied, a random one is generated and printed by the seeder.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
