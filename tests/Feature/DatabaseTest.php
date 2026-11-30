<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_run_on_mysql(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        // MariaDB accepte aussi le pilote « mysql », mais se comporte parfois autrement.
        $this->assertFalse(DB::connection()->isMaria());

        $user = User::factory()->create();

        $this->assertModelExists($user);
    }
}
