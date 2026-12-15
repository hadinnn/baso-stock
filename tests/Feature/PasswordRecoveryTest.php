<?php

namespace Tests\Feature;

use App\Models\PasswordResetRequest;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    public function test_pic_forgot_password_approved_by_owner_allows_browser_reset(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch, extra: ['username' => 'pegawai1']);
        $owner = $this->user('owner');

        // PIC mengajukan lupa password (guest).
        $this->post('/lupa-password', ['username' => 'pegawai1'])
            ->assertRedirect(route('password.forgot.status'));

        $req = PasswordResetRequest::firstOrFail();
        $token = session('password_reset_token');
        $this->assertNotEmpty($token);

        // Sebelum disetujui Owner, halaman status menampilkan menunggu.
        $this->withSession(['password_reset_token' => $token])
            ->get('/lupa-password/status')
            ->assertOk()
            ->assertSee('Menunggu persetujuan Owner');

        // Owner melihat notifikasi badge (1) dan mengizinkan reset.
        $this->actingAs($owner)->get('/')->assertOk()->assertSee('Notifikasi permintaan izin (1)');
        $this->actingAs($owner)->post(route('requests.password.approve', $req))->assertRedirect();
        auth()->logout();

        // Di browser PIC, form password baru tampil dan berhasil menyimpan password baru.
        $this->withSession(['password_reset_token' => $token])
            ->get('/lupa-password/status')
            ->assertOk()
            ->assertSee('Simpan password baru');

        $this->withSession(['password_reset_token' => $token])
            ->post('/lupa-password/simpan', [
                'password' => 'rahasia-baru-123',
                'password_confirmation' => 'rahasia-baru-123',
            ])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('rahasia-baru-123', $pic->fresh()->password));
        $this->assertSame('completed', $req->fresh()->status);

        // PIC langsung bisa login dengan password baru.
        $this->post('/masuk', ['username' => 'pegawai1', 'password' => 'rahasia-baru-123'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($pic);
    }

    public function test_rejected_password_reset_cannot_complete(): void
    {
        $branch = $this->branch();
        $this->user('pic', $branch, extra: ['username' => 'pegawai2']);
        $owner = $this->user('owner');

        $this->post('/lupa-password', ['username' => 'pegawai2']);
        $req = PasswordResetRequest::firstOrFail();
        $token = session('password_reset_token');

        $this->actingAs($owner)->post(route('requests.password.reject', $req), ['reason' => 'Tidak dikenal'])->assertRedirect();
        auth()->logout();

        $this->withSession(['password_reset_token' => $token])
            ->post('/lupa-password/simpan', ['password' => 'baru-123456', 'password_confirmation' => 'baru-123456'])
            ->assertSessionHas('error');
    }

    public function test_owner_generates_and_uses_one_time_recovery_code(): void
    {
        $owner = $this->user('owner', extra: ['username' => 'bos1']);

        $response = $this->actingAs($owner)->post('/kode-pemulihan', ['current_password' => 'password-123'])
            ->assertRedirect(route('owner.recovery-codes.index'));

        $codes = $response->getSession()->get('new_recovery_codes');
        $this->assertCount(6, $codes);
        auth()->logout();

        // Owner reset password memakai kode pertama (huruf kecil tanpa strip tetap diterima).
        $code = strtolower(str_replace('-', '', $codes[0]));
        $this->post('/lupa-password/owner', [
            'username' => 'bos1',
            'recovery_code' => $code,
            'password' => 'owner-baru-999',
            'password_confirmation' => 'owner-baru-999',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('owner-baru-999', $owner->fresh()->password));

        // Kode yang sama tidak boleh bisa dipakai kedua kalinya.
        $this->post('/lupa-password/owner', [
            'username' => 'bos1',
            'recovery_code' => $codes[0],
            'password' => 'owner-lagi-888',
            'password_confirmation' => 'owner-lagi-888',
        ])->assertSessionHasErrors('recovery_code');
    }

    public function test_non_owner_cannot_access_recovery_codes_or_approve_resets(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch, extra: ['username' => 'pegawai3']);
        $admin = $this->user('admin', $branch);

        $this->actingAs($pic)->get('/kode-pemulihan')->assertForbidden();
        $this->actingAs($admin)->get('/kode-pemulihan')->assertForbidden();
        auth()->logout();

        $this->post('/lupa-password', ['username' => 'pegawai3']);
        $req = PasswordResetRequest::firstOrFail();

        $this->actingAs($admin)->post(route('requests.password.approve', $req))->assertForbidden();
        $this->actingAs($pic)->post(route('requests.password.approve', $req))->assertForbidden();
    }
}
