<?php

namespace Database\Seeders;

use LogicException;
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
        throw new LogicException('Select an approved seeder explicitly. No default medical data.');
    }
}
