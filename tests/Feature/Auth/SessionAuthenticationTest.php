<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_sign_in_and_open_the_finance_dashboard(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email' => 'docente@example.test',
            'password' => Hash::make('AulaDemo!2026'),
        ]);

        $this->post('/login', [
            'email' => 'docente@example.test',
            'password' => 'AulaDemo!2026',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('finance-dashboard');
    }

    public function test_invalid_credentials_do_not_create_a_session(): void
    {
        User::factory()->create([
            'email' => 'docente@example.test',
            'password' => Hash::make('AulaDemo!2026'),
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'docente@example.test',
                'password' => 'incorreta',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_sign_out_invalidates_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
