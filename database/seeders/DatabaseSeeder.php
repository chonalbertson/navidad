<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with the demonstration family "Familia Valentín Sulca".
     */
    public function run(): void
    {
        $this->call([
            FamilyValentinSulcaSeeder::class,
        ]);
    }
}
