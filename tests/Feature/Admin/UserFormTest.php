<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\TestCase;

class UserFormTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->admin = $this->userWithRole(Role::Admin);
        $this->actingAs($this->admin);
    }

    private function roleId(Role $role): int
    {
        return RoleModel::findByName($role->value)->id;
    }

    public function test_admin_creates_an_editor(): void
    {
        $data = ['name' => 'Editor', 'email' => 'editor@example.com', 'roles' => [$this->roleId(Role::Editor)]];

        Livewire::test(CreateUser::class)
            ->fillForm([...$data, 'password' => 'trop-court'])
            ->call('create')
            ->assertHasFormErrors(['password']);

        Livewire::test(CreateUser::class)
            ->fillForm([...$data, 'password' => 'un-mot-de-passe-long'])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::firstWhere('email', 'editor@example.com');
        $this->assertTrue($user->hasExactRoles([Role::Editor->value]));
        $this->assertTrue(Hash::check('un-mot-de-passe-long', $user->password));
    }

    public function test_empty_password_keeps_the_current_one(): void
    {
        $user = $this->userWithRole(Role::Editor);
        $password = $user->password;

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['name' => 'New name', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('New name', $user->fresh()->name);
        $this->assertSame($password, $user->fresh()->password);
    }

    public function test_admin_cannot_remove_their_own_role(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->id])
            ->set('data.roles', [$this->roleId(Role::Editor)])
            ->call('save');

        $this->assertTrue(User::find($this->admin->id)->isAdmin());
    }
}
