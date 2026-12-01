<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_forgot_password_page(): void
    {
        $response = $this->get(route('password.request'));
        $response->assertOk()
            ->assertSee('Pulihkan Kata Sandi')
            ->assertSee('Alamat Email Terdaftar')
            ->assertSee('Nomor Telepon');
    }

    public function test_user_can_reset_password_with_valid_email_and_phone(): void
    {
        $user = User::create([
            'nama' => 'User Lupa Password',
            'email' => 'user-lupa@example.com',
            'nomor_telepon' => '081299998888',
            'password' => Hash::make('password_lama123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        $response = $this->post(route('password.update'), [
            'email' => 'user-lupa@example.com',
            'nomor_telepon' => '081299998888',
            'password' => 'password_baru123',
            'password_confirmation' => 'password_baru123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        // Verifikasi kata sandi baru bisa digunakan untuk autentikasi
        $this->assertTrue(Hash::check('password_baru123', $user->fresh()->password));
    }

    public function test_password_reset_fails_if_phone_number_does_not_match(): void
    {
        User::create([
            'nama' => 'User Mismatch',
            'email' => 'mismatch@example.com',
            'nomor_telepon' => '081111111111',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        $response = $this->post(route('password.update'), [
            'email' => 'mismatch@example.com',
            'nomor_telepon' => '082222222222', // Nomor salah
            'password' => 'password_baru123',
            'password_confirmation' => 'password_baru123',
        ]);

        $response->assertSessionHasErrors('email');
    }
}
