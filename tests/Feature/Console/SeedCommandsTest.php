<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_users(): void
    {
        $this->artisan('app:seed-users', ['quantidade' => 3])->assertSuccessful();

        $this->assertDatabaseCount('users', 3);
    }

    public function test_seed_patients(): void
    {
        $this->artisan('app:seed-patients', ['quantidade' => 2])->assertSuccessful();

        $this->assertDatabaseCount('pacientes', 2);
    }
}
