<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_an_admin_who_must_set_up_two_factor(): void
    {
        $this->artisan('eis:create-admin')
            ->expectsQuestion('Nom', 'Admin')
            ->expectsQuestion('Adresse e-mail', 'admin@example.com')
            ->expectsQuestion('Mot de passe (12 caractères minimum)', 'un-mot-de-passe-long')
            ->assertSuccessful();

        $this->assertTrue(User::sole()->mustSetUpTwoFactor());
    }
}
