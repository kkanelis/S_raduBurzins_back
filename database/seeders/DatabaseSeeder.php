<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            NamedaySeeder::class,
            SurnamedaySeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call([
                ProfileDemoSeeder::class,
                SpecialDayDemoSeeder::class,
                FamilyPearlSeeder::class,
            ]);
        }
    }
}
