<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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
}
