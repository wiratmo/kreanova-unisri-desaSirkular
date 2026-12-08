<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\ProfilMitra;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_cannot_open_the_profile_page(): void
    {
        $this->get(route('profil.index'))
            ->assertRedirect(route('login'));
    }

    public function test_each_non_mitra_role_can_open_the_profile_page(): void
    {
        foreach (['admin', 'masyarakat', 'pengelola', 'petugas'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)
                ->get(route('profil.index'))
                ->assertOk()
                ->assertSee($user->name)
                ->assertSee($user->role_label)
                ->assertSee('Informasi Profil');
        }
    }

    public function test_mitra_is_redirected_to_the_company_profile_page(): void
    {
        $user = $this->makeUser('mitra');

        $this->actingAs($user)
            ->get(route('profil.index'))
            ->assertRedirect(route('mitra.profil'));
    }

    public function test_user_can_update_profile_information(): void
    {
        $user = $this->makeUser('masyarakat');

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => 'Nama Diperbarui',
                'phone' => '081234567890',
                'address' => 'Jalan Baru Nomor 10',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Diperbarui',
            'phone' => '081234567890',
            'address' => 'Jalan Baru Nomor 10',
        ]);
    }

    public function test_user_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = $this->makeUser('petugas');

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => $user->name,
                'foto_profil' => UploadedFile::fake()->image('foto.jpg', 200, 200),
            ])
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertNotNull($user->foto_profil);
        Storage::disk('public')->assertExists($user->foto_profil);
        $this->assertNotNull($user->avatar_url);
    }

    public function test_user_can_replace_and_remove_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = $this->makeUser('pengelola');
        Storage::disk('public')->put('foto-profil/foto-lama.jpg', 'isi lama');
        $user->update(['foto_profil' => 'foto-profil/foto-lama.jpg']);

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => $user->name,
                'foto_profil' => UploadedFile::fake()->image('foto-baru.jpg', 200, 200),
            ])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('foto-profil/foto-lama.jpg');

        $user->refresh();
        $fotoBaru = $user->foto_profil;

        $this->assertNotNull($fotoBaru);
        Storage::disk('public')->assertExists($fotoBaru);

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => $user->name,
                'hapus_foto_profil' => '1',
            ])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($fotoBaru);
        $this->assertNull($user->refresh()->foto_profil);
    }

    public function test_profile_photo_must_be_a_supported_image(): void
    {
        Storage::fake('public');
        $user = $this->makeUser('masyarakat');

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => $user->name,
                'foto_profil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto_profil');

        $this->assertNull($user->refresh()->foto_profil);
    }

    public function test_mitra_profile_page_shows_account_company_and_location_sections(): void
    {
        $user = $this->makeUser('mitra');
        $user->update(['name' => 'Penanggung Jawab Mitra']);

        $profil = ProfilMitra::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Daur Ulang Uji',
            'jenis_usaha' => 'Pengolahan plastik',
            'alamat_perusahaan' => 'Jalan Industri Nomor 5',
            'nomor_telepon' => '081200000000',
            'latitude' => -7.5965,
            'longitude' => 110.9508,
        ]);

        $this->actingAs($user)
            ->get(route('mitra.profil'))
            ->assertOk()
            ->assertSee('Akun Penanggung Jawab')
            ->assertSee('Informasi Perusahaan')
            ->assertSee('Lokasi Gudang')
            ->assertSee($user->name)
            ->assertSee($profil->nama_perusahaan)
            ->assertSee('-7.5965')
            ->assertSee('110.9508');
    }

    public function test_mitra_can_update_account_company_profile_and_photo(): void
    {
        Storage::fake('public');
        $user = $this->makeUser('mitra');

        ProfilMitra::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Lama',
        ]);

        $this->actingAs($user)
            ->put(route('mitra.profil.update'), [
                'name' => 'Nama PIC Baru',
                'phone' => '081298765432',
                'nama_perusahaan' => 'PT Baru',
                'jenis_usaha' => 'Pengolahan kertas',
                'alamat_perusahaan' => 'Jalan Baru Nomor 1',
                'nomor_telepon' => '081211112222',
                'deskripsi' => 'Deskripsi perusahaan baru.',
                'latitude' => '-7.6',
                'longitude' => '110.9',
                'foto_profil' => UploadedFile::fake()->image('mitra.jpg', 200, 200),
            ])
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Nama PIC Baru', $user->name);
        $this->assertSame('081298765432', $user->phone);
        $this->assertNotNull($user->foto_profil);
        Storage::disk('public')->assertExists($user->foto_profil);

        $profil = ProfilMitra::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('PT Baru', $profil->nama_perusahaan);
        $this->assertSame('Pengolahan kertas', $profil->jenis_usaha);
        $this->assertSame('Jalan Baru Nomor 1', $profil->alamat_perusahaan);
        $this->assertSame('081211112222', $profil->nomor_telepon);
        $this->assertSame('Deskripsi perusahaan baru.', $profil->deskripsi);
        $this->assertEquals(-7.6, (float) $profil->latitude);
        $this->assertEquals(110.9, (float) $profil->longitude);
    }

    public function test_mitra_can_remove_the_profile_photo_from_the_company_profile(): void
    {
        Storage::fake('public');
        $user = $this->makeUser('mitra');
        Storage::disk('public')->put('foto-profil/foto-mitra.jpg', 'isi foto');
        $user->update(['foto_profil' => 'foto-profil/foto-mitra.jpg']);

        ProfilMitra::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Daur Ulang Uji',
        ]);

        $this->actingAs($user)
            ->put(route('mitra.profil.update'), [
                'name' => $user->name,
                'nama_perusahaan' => 'PT Daur Ulang Uji',
                'latitude' => '-7.6',
                'longitude' => '110.9',
                'hapus_foto_profil' => '1',
            ])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('foto-profil/foto-mitra.jpg');
        $this->assertNull($user->refresh()->foto_profil);
    }

    public function test_mitra_profile_requires_map_coordinates(): void
    {
        $user = $this->makeUser('mitra');

        ProfilMitra::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'PT Tanpa Lokasi',
        ]);

        $this->actingAs($user)
            ->put(route('mitra.profil.update'), [
                'name' => $user->name,
                'nama_perusahaan' => 'PT Tanpa Lokasi',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $profil = ProfilMitra::where('user_id', $user->id)->firstOrFail();

        $this->assertNull($profil->latitude);
        $this->assertNull($profil->longitude);
    }

    public function test_name_is_required_when_updating_the_profile(): void
    {
        $user = $this->makeUser('admin');

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => '',
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
        ]);
    }

    public function test_user_cannot_update_another_users_profile(): void
    {
        $user = $this->makeUser('masyarakat');
        $otherUser = $this->makeUser('masyarakat');

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'id' => $otherUser->id,
                'name' => 'Nama Pengguna Lain',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Pengguna Lain',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'name' => $otherUser->name,
        ]);
    }

    private function makeUser(string $role): User
    {
        return User::factory()->create([
            'desa_id' => $this->makeDesa()->id,
            'username' => $role.'.'.fake()->unique()->numerify('####'),
            'role' => $role,
            'status' => 'aktif',
        ]);
    }

    private function makeDesa(): Desa
    {
        return Desa::create([
            'nama_desa' => 'Desa Uji Profil',
            'kode_desa' => fake()->unique()->numerify('DS####'),
            'kecamatan' => 'Karanganyar',
            'kabupaten' => 'Karanganyar',
            'provinsi' => 'Jawa Tengah',
            'status' => 'aktif',
        ]);
    }
}
