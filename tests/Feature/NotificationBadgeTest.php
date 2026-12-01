<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificationBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_displays_unread_notification_badge(): void
    {
        $user = User::create([
            'nama' => 'Pengemudi Notif',
            'email' => 'driver-notif@example.com',
            'password' => Hash::make('password123'),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        Notification::create([
            'user_id' => $user->id_user,
            'title' => 'Pengisian Selesai',
            'message' => 'Sesi pengisian Anda telah selesai.',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $user->id_user,
            'title' => 'Poin Bertambah',
            'message' => 'Anda mendapatkan 10 poin.',
            'is_read' => false,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('nav-badge-count', false)
            ->assertSee('>2<', false);
    }
}
