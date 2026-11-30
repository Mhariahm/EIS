<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\DemoSchoolSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StructureSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les tests ne dépendent pas des fichiers compilés.
        $this->withoutVite();
    }

    /** Crée un compte ; les administrateurs ont la double authentification, sauf indication contraire. */
    protected function userWithRole(?Role $role, bool $twoFactor = true): User
    {
        (new RoleSeeder)->run();

        $user = User::factory()->create();

        if ($role !== null) {
            $user->assignRole($role);
        }

        if ($twoFactor) {
            $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        }

        return $user;
    }

    /** Remplit le site avec les contenus de démonstration, sans toucher aux vrais fichiers. */
    protected function seedDemoContent(): void
    {
        Storage::fake('public');
        Storage::fake('originals');

        $this->seed([StructureSeeder::class, DemoContentSeeder::class, DemoSchoolSeeder::class]);
    }

    /** Comme sur le vrai site, chaque requête relit les informations communes. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetScopedInstances();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
