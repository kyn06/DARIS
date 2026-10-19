<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // DARIS uses environment-specific dataset seeders. Keep the default
        // seeder empty so `php artisan db:seed` never inserts Laravel's
        // incompatible starter User record into the accounts table.
    }
}
