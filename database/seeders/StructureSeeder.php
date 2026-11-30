<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Pages et réglages à structure fixe, nécessaires partout, y compris en production.
 * Peut être relancé sans modifier les textes saisis.
 */
class StructureSeeder extends Seeder
{
    public function run(): void
    {
        Setting::firstOrCreate(
            ['key' => Setting::GENERAL],
            ['value' => ['name' => 'Excellence International Schools']],
        );

        foreach ([Page::HOME, ...Page::SCHOOL, ...array_keys(Page::LEGAL)] as $key) {
            Page::firstOrCreate(['key' => $key], ['is_published' => ! array_key_exists($key, Page::LEGAL)]);
        }
    }
}
