<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('eis:create-admin')]
#[Description('Crée un compte administrateur')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        (new RoleSeeder)->run();

        $name = text('Nom', required: true, validate: ['name' => 'max:255']);
        $email = text('Adresse e-mail', required: true, validate: ['email' => 'email|max:255|unique:users,email']);
        $password = password(
            'Mot de passe (12 caractères minimum)',
            required: true,
            validate: ['password' => [Password::min(12)]],
        );

        $user = User::create(compact('name', 'email', 'password'));
        $user->assignRole(Role::Admin);

        $this->info('Compte créé. Connectez-vous sur '.url('/admin').' pour activer la double authentification.');

        return self::SUCCESS;
    }
}
