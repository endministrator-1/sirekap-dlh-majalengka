<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_account_and_logs_petugas_in_immediately(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Pendaftaran Petugas')
            ->assertSee('Tepat 8 karakter')
            ->assertSee('maxlength="8"', false)
            ->assertSee('password-visibility', false)
            ->assertSee('langsung masuk ke dashboard');

        $this->post(route('register.post'), [
            'name' => 'Petugas Baru',
            'email' => '  PETUGAS@DLH.TEST ',
            'password' => 'Kuat123!',
            'password_confirmation' => 'Kuat123!',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Pendaftaran berhasil. Anda sudah masuk.');

        $user = User::where('email', 'petugas@dlh.test')->firstOrFail();
        $this->assertTrue(Hash::check('Kuat123!', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_registration_rejects_password_without_all_complexity_rules(): void
    {
        $this->from(route('register'))->post(route('register.post'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@dlh.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'petugas@dlh.test']);
    }

    public function test_registration_rejects_password_longer_than_eight_characters(): void
    {
        $this->from(route('register'))->post(route('register.post'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@dlh.test',
            'password' => 'Kuat123!Lebih',
            'password_confirmation' => 'Kuat123!Lebih',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'petugas@dlh.test']);
    }

    public function test_login_page_has_forgot_password_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa Kata Sandi?')
            ->assertSee(route('password.request'), false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset Kata Sandi')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_password_can_be_reset_using_registered_email_and_new_password(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@dlh.test',
            'password' => 'Lama123!',
        ]);

        $this->from(route('password.request'))->post(route('password.reset'), [
            'email' => '  PETUGAS@DLH.TEST  ',
            'password' => 'Baru456!',
            'password_confirmation' => 'Baru456!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan masuk menggunakan kata sandi baru.');

        $user->refresh();
        $this->assertTrue(Hash::check('Baru456!', $user->password));

        $this->post(route('login.post'), [
            'email' => 'petugas@dlh.test',
            'password' => 'Baru456!',
        ])
            ->assertRedirect(route('dashboard'));
    }

    public function test_password_reset_rejects_unknown_email_and_weak_password(): void
    {
        $this->from(route('password.request'))->post(route('password.reset'), [
            'email' => 'tidakada@dlh.test',
            'password' => 'Baru456!',
            'password_confirmation' => 'Baru456!',
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        $user = User::factory()->create([
            'email' => 'petugas@dlh.test',
            'password' => 'Lama123!',
        ]);

        $this->from(route('password.request'))->post(route('password.reset'), [
            'email' => $user->email,
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('password');
    }

    public function test_existing_approved_user_can_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@dlh.test',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
