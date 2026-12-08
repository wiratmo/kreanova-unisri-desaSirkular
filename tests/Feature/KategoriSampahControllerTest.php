<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\HargaSampah;
use App\Models\KategoriSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KategoriSampahControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_index_displays_price_from_related_harga_table(): void
    {
        $admin = $this->adminUser();
        $kategori = $this->makeKategori('KS100');
        $this->makeHarga($kategori, 3500);

        $response = $this->actingAs($admin)->get(route('admin.kategori-sampah.index'));

        $response->assertOk();
        $response->assertSee('KS100');
        $response->assertSee('Rp3.500');
        $response->assertSee('/kg');
    }

    public function test_store_creates_kategori_and_related_harga(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->post(route('admin.kategori-sampah.store'), [
            'nama_kategori' => 'Kain Bekas',
            'kode_kategori' => 'ks101',
            'harga_per_kg' => 4500,
            'satuan' => 'kg',
            'status' => 'aktif',
            'deskripsi' => 'Pakaian dan kain bekas bersih',
        ]);

        $response->assertRedirect();

        $kategori = KategoriSampah::where('kode_kategori', 'KS101')->firstOrFail();

        $this->assertDatabaseHas('kategori_sampah', [
            'id' => $kategori->id,
            'nama_kategori' => 'Kain Bekas',
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('harga_sampah', [
            'kategori_sampah_id' => $kategori->id,
            'harga_per_kg' => 4500,
            'status' => 'aktif',
        ]);
    }

    public function test_update_adds_harga_for_kategori_that_has_none(): void
    {
        $admin = $this->adminUser();
        $kategori = $this->makeKategori('KS102');

        $response = $this->actingAs($admin)->put(route('admin.kategori-sampah.update', $kategori->id), [
            'nama_kategori' => $kategori->nama_kategori,
            'kode_kategori' => $kategori->kode_kategori,
            'harga_per_kg' => 7500,
            'satuan' => 'kg',
            'status' => 'aktif',
            'deskripsi' => $kategori->deskripsi,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('harga_sampah', [
            'kategori_sampah_id' => $kategori->id,
            'harga_per_kg' => 7500,
            'status' => 'aktif',
        ]);
    }

    public function test_update_changes_existing_active_harga(): void
    {
        $admin = $this->adminUser();
        $kategori = $this->makeKategori('KS103');
        $harga = $this->makeHarga($kategori, 3500);

        $response = $this->actingAs($admin)->put(route('admin.kategori-sampah.update', $kategori->id), [
            'nama_kategori' => $kategori->nama_kategori,
            'kode_kategori' => $kategori->kode_kategori,
            'harga_per_kg' => 4000,
            'satuan' => 'kg',
            'status' => 'aktif',
            'deskripsi' => $kategori->deskripsi,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('harga_sampah', [
            'id' => $harga->id,
            'harga_per_kg' => 4000,
        ]);
        $this->assertSame(1, HargaSampah::where('kategori_sampah_id', $kategori->id)->count());
    }

    public function test_destroy_removes_related_harga(): void
    {
        $admin = $this->adminUser();
        $kategori = $this->makeKategori('KS104');
        $harga = $this->makeHarga($kategori, 2500);

        $response = $this->actingAs($admin)->delete(route('admin.kategori-sampah.destroy', $kategori->id));

        $response->assertRedirect();

        $this->assertDatabaseMissing('kategori_sampah', ['id' => $kategori->id]);
        $this->assertDatabaseMissing('harga_sampah', ['id' => $harga->id]);
    }

    public function test_store_requires_harga_per_kg(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->post(route('admin.kategori-sampah.store'), [
            'nama_kategori' => 'Kategori Tanpa Harga',
            'kode_kategori' => 'KS105',
            'satuan' => 'kg',
            'status' => 'aktif',
        ]);

        $response->assertSessionHasErrors(['harga_per_kg' => 'Harga per kilogram wajib diisi.']);
        $this->assertDatabaseMissing('kategori_sampah', ['kode_kategori' => 'KS105']);
    }

    public function test_store_saves_uploaded_gambar(): void
    {
        Storage::fake('public');
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->post(route('admin.kategori-sampah.store'), [
            'nama_kategori' => 'Plastik PET',
            'kode_kategori' => 'KS106',
            'harga_per_kg' => 5000,
            'satuan' => 'kg',
            'status' => 'aktif',
            'gambar' => UploadedFile::fake()->image('pet.jpg', 400, 300),
        ]);

        $response->assertRedirect();

        $kategori = KategoriSampah::where('kode_kategori', 'KS106')->firstOrFail();
        $this->assertNotNull($kategori->gambar);
        Storage::disk('public')->assertExists($kategori->gambar);
    }

    public function test_update_replaces_old_gambar(): void
    {
        Storage::fake('public');
        $admin = $this->adminUser();
        $kategori = $this->makeKategori('KS107');
        $this->makeHarga($kategori, 5000);

        $gambarLama = UploadedFile::fake()->image('lama.jpg')->store('kategori-sampah', 'public');
        $kategori->update(['gambar' => $gambarLama]);

        $response = $this->actingAs($admin)->put(route('admin.kategori-sampah.update', $kategori->id), [
            'nama_kategori' => $kategori->nama_kategori,
            'kode_kategori' => $kategori->kode_kategori,
            'harga_per_kg' => 5000,
            'satuan' => 'kg',
            'status' => 'aktif',
            'deskripsi' => $kategori->deskripsi,
            'gambar' => UploadedFile::fake()->image('baru.jpg'),
        ]);

        $response->assertRedirect();

        $kategori->refresh();
        $this->assertNotSame($gambarLama, $kategori->gambar);
        Storage::disk('public')->assertMissing($gambarLama);
        Storage::disk('public')->assertExists($kategori->gambar);
    }

    public function test_destroy_removes_uploaded_gambar(): void
    {
        Storage::fake('public');
        $admin = $this->adminUser();
        $kategori = $this->makeKategori('KS108');

        $gambar = UploadedFile::fake()->image('hapus.jpg')->store('kategori-sampah', 'public');
        $kategori->update(['gambar' => $gambar]);

        $response = $this->actingAs($admin)->delete(route('admin.kategori-sampah.destroy', $kategori->id));

        $response->assertRedirect();
        Storage::disk('public')->assertMissing($gambar);
    }

    private function adminUser(): User
    {
        $desa = Desa::create([
            'nama_desa' => 'Desa Karanganyar',
            'kode_desa' => 'DS100',
            'kecamatan' => 'Karanganyar',
            'kabupaten' => 'Karanganyar',
            'provinsi' => 'Jawa Tengah',
            'status' => 'aktif',
        ]);

        return User::factory()->create([
            'desa_id' => $desa->id,
            'username' => 'admin',
            'role' => 'admin',
            'status' => 'aktif',
        ]);
    }

    private function makeKategori(string $kode): KategoriSampah
    {
        return KategoriSampah::create([
            'nama_kategori' => 'Kategori '.$kode,
            'kode_kategori' => $kode,
            'deskripsi' => 'Kategori untuk pengujian',
            'satuan' => 'kg',
            'status' => 'aktif',
        ]);
    }

    private function makeHarga(KategoriSampah $kategori, float $hargaPerKg): HargaSampah
    {
        return HargaSampah::create([
            'kategori_sampah_id' => $kategori->id,
            'harga_per_kg' => $hargaPerKg,
            'berlaku_mulai' => now()->toDateString(),
            'berlaku_sampai' => null,
            'status' => 'aktif',
        ]);
    }
}
