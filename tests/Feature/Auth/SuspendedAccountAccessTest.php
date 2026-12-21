<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SuspendedAccountAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->get('/_tests/protected-account', fn () => response()->json(['ok' => true]));
    }

    public static function roles(): array
    {
        return [['admin'], ['teacher'], ['student']];
    }

    #[DataProvider('roles')]
    public function test_suspended_account_cannot_reuse_an_existing_session(string $role): void
    {
        $user = $this->createUser(['role' => $role, 'is_active' => true]);
        $this->actingAs($user)->get('/_tests/protected-account')->assertOk();
        $this->withSession(['sensitive-state' => 'must-be-cleared']);
        $user->update(['is_active' => false]);

        $this->get('/_tests/protected-account')
            ->assertRedirect('/login')
            ->assertSessionMissing('sensitive-state')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[DataProvider('roles')]
    public function test_suspended_json_client_receives_forbidden_and_is_logged_out(string $role): void
    {
        $user = $this->createUser(['role' => $role, 'is_active' => false]);
        $this->actingAs($user)->getJson('/_tests/protected-account')->assertForbidden()->assertJsonStructure(['message']);
        $this->assertGuest();
    }

    public function test_guest_remains_redirected_to_login(): void
    {
        $this->get('/_tests/protected-account')->assertRedirect('/login');
    }
}
