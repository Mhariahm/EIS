<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, StructureSeeder::class]);

        // Contenus non validés par l'école : jamais en production.
        if (app()->environment('local')) {
            $this->call([DemoContentSeeder::class, DemoSchoolSeeder::class, DemoNewsSeeder::class]);
        }
    }
}
