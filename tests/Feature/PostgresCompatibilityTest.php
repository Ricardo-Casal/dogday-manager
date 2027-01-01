<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Behaviour MySQL gave for free and Postgres does not. The default test run uses
 * SQLite; set DB_CONNECTION=pgsql (and the other DB_* variables) to run on Postgres.
 */
class PostgresCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        return User::factory()->create(['role' => 'staff', 'name' => 'Equipa']);
    }

    public function test_login_ignores_email_case(): void
    {
        $user = User::factory()->create(['email' => 'Ana@Example.com']);

        $this->post('/login', ['email' => 'ANA@example.COM', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_cannot_create_a_duplicate_email_in_another_case(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($this->staff())
            ->post('/staff/users', [
                'name' => 'Ana',
                'email' => 'ANA@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_user_search_ignores_case(): void
    {
        $user = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com']);
        $owner = Owner::create(['user_id' => $user->id, 'name' => 'Ana', 'phone' => '910000000']);
        $owner->dogs()->create(['name' => 'Loki']);
        $staff = $this->staff();

        foreach (['ANA', 'lOKI', '9100'] as $search) {
            $this->actingAs($staff)
                ->get('/staff/users?search='.$search)
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->has('users.data', 1)
                    ->where('users.data.0.id', $user->id));
        }
    }

    public function test_non_numeric_id_is_not_found(): void
    {
        $this->actingAs($this->staff())->get('/owners/abc')->assertNotFound();
    }
}
