<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Dusun;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_page_shows_dusun_options_instead_of_desa(): void
    {
        $desa = $this->makeDesa();
        $this->makeDusun($desa, 'Gandu', 'D0001');

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Dusun domisili');
        $response->assertSee('Dusun Gandu');
        $response->assertSee('name="dusun_id"', false);
        $response->assertDontSee('Desa Domisili');
    }

    public function test_masyarakat_registration_saves_selected_dusun_and_its_desa(): void
    {
        $desa = $this->makeDesa();
        $dusun = $this->makeDusun($desa, 'Gandu', 'D0001');

        $response = $this->post(route('register'), [
            'role' => 'masyarakat',
            'name' => 'Budi Santoso',
            'username' => 'budi.santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'dusun_id' => $dusun->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'budi.santoso',
            'desa_id' => $desa->id,
            'dusun_id' => $dusun->id,
            'role' => 'masyarakat',
            'status' => 'aktif',
        ]);

        $registeredUser = User::where('username', 'budi.santoso')->firstOrFail();

        $this->assertDatabaseHas('saldo_nasabah', [
            'masyarakat_id' => $registeredUser->id,
            'saldo_tersedia' => 0,
            'saldo_ditahan' => 0,
        ]);

        $this->assertAuthenticatedAs($registeredUser);
    }

    public function test_registration_rejects_masyarakat_without_dusun(): void
    {
        $desa = $this->makeDesa();
        $this->makeDusun($desa, 'Gandu', 'D0001');

        $response = $this->post(route('register'), [
            'role' => 'masyarakat',
            'name' => 'Budi Santoso',
            'username' => 'budi.santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors([
            'dusun_id' => 'Silakan pilih dusun domisili.',
        ]);
        $this->assertDatabaseMissing('users', ['username' => 'budi.santoso']);
        $this->assertGuest();
    }

    public function test_registration_rejects_non_active_dusun(): void
    {
        $desa = $this->makeDesa();
        $nonaktifDusun = $this->makeDusun($desa, 'Sumberrejo', 'D0002', 'Nonaktif');

        $response = $this->post(route('register'), [
            'role' => 'masyarakat',
            'name' => 'Budi Santoso',
            'username' => 'budi.santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'dusun_id' => $nonaktifDusun->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors([
            'dusun_id' => 'Dusun yang dipilih tidak valid.',
        ]);
        $this->assertDatabaseMissing('users', ['username' => 'budi.santoso']);
    }

    public function test_mitra_registration_does_not_require_dusun(): void
    {
        $desa = $this->makeDesa();
        $this->makeDusun($desa, 'Gandu', 'D0001');

        $response = $this->post(route('register'), [
            'role' => 'mitra',
            'name' => 'Ahmad Hidayat',
            'username' => 'ahmad.hidayat',
            'email' => 'ahmad@example.test',
            'phone' => '081234567891',
            'nama_perusahaan' => 'PT Daur Ulang Sejahtera',
            'jenis_usaha' => 'Pengolahan Sampah Plastik',
            'alamat_perusahaan' => 'Jalan Merdeka No. 1, Karanganyar',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'ahmad.hidayat',
            'desa_id' => null,
            'dusun_id' => null,
            'role' => 'mitra',
            'status' => 'menunggu_verifikasi',
        ]);

        $mitra = User::where('username', 'ahmad.hidayat')->firstOrFail();

        $this->assertDatabaseHas('profil_mitra', [
            'user_id' => $mitra->id,
            'nama_perusahaan' => 'PT Daur Ulang Sejahtera',
        ]);

        $this->assertGuest();
    }

    public function test_registration_ignores_forged_desa_id_from_request(): void
    {
        $desa = $this->makeDesa();
        $dusun = $this->makeDusun($desa, 'Gandu', 'D0001');
        $forgedDesa = Desa::create([
            'nama_desa' => 'Desa Palsu',
            'kode_desa' => 'DS002',
            'kecamatan' => 'Karanganyar',
            'kabupaten' => 'Karanganyar',
            'provinsi' => 'Jawa Tengah',
            'status' => 'aktif',
        ]);

        $response = $this->post(route('register'), [
            'role' => 'masyarakat',
            'name' => 'Budi Santoso',
            'username' => 'budi.santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'dusun_id' => $dusun->id,
            'desa_id' => $forgedDesa->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'username' => 'budi.santoso',
            'desa_id' => $desa->id,
            'dusun_id' => $dusun->id,
        ]);
        $this->assertDatabaseMissing('users', [
            'username' => 'budi.santoso',
            'desa_id' => $forgedDesa->id,
        ]);
    }

    public function test_login_page_offers_email_or_username_field(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Username atau email');
        $response->assertSee('name="login"', false);
    }

    public function test_login_accepts_registered_email(): void
    {
        $user = User::factory()->create([
            'desa_id' => $this->makeDesa()->id,
            'username' => 'budi.santoso',
            'email' => 'budi@example.test',
            'role' => 'masyarakat',
            'status' => 'aktif',
        ]);

        $response = $this->post(route('post-login'), [
            'login' => 'budi@example.test',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('masyarakat.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_accepts_registered_username(): void
    {
        $user = User::factory()->create([
            'desa_id' => $this->makeDesa()->id,
            'username' => 'budi.santoso',
            'email' => 'budi@example.test',
            'role' => 'masyarakat',
            'status' => 'aktif',
        ]);

        $response = $this->post(route('post-login'), [
            'login' => 'budi.santoso',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('masyarakat.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_wrong_password_for_username(): void
    {
        User::factory()->create([
            'desa_id' => $this->makeDesa()->id,
            'username' => 'budi.santoso',
            'email' => 'budi@example.test',
            'role' => 'masyarakat',
            'status' => 'aktif',
        ]);

        $response = $this->post(route('post-login'), [
            'login' => 'budi.santoso',
            'password' => 'salah',
        ]);

        $response->assertSessionHasErrors([
            'login' => 'Email atau username, atau password salah.',
        ]);
        $this->assertGuest();
    }

    public function test_login_requires_email_or_username(): void
    {
        $response = $this->post(route('post-login'), [
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'login' => 'Email atau username wajib diisi.',
        ]);
        $this->assertGuest();
    }

    private function makeDesa(): Desa
    {
        return Desa::create([
            'nama_desa' => 'Desa Karanganyar',
            'kode_desa' => 'DS001',
            'kecamatan' => 'Karanganyar',
            'kabupaten' => 'Karanganyar',
            'provinsi' => 'Jawa Tengah',
            'status' => 'aktif',
        ]);
    }

    private function makeDusun(Desa $desa, string $namaDusun, string $kodeDusun, string $status = 'Aktif'): Dusun
    {
        return Dusun::create([
            'desa_id' => $desa->id,
            'nama_dusun' => $namaDusun,
            'kode_dusun' => $kodeDusun,
            'status' => $status,
        ]);
    }
}
