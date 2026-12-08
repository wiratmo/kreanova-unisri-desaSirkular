<?php

namespace Tests\Feature;

use App\Models\BankSampah;
use App\Models\Desa;
use App\Models\PermintaanPenjemputan;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TugasPetugasTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_petugas_can_claim_one_request_and_cannot_take_a_second_active_task(): void
    {
        $scenario = $this->createScenario();
        $firstRequest = $this->createPickupRequest($scenario, 'JPT-TEST-001');
        $secondRequest = $this->createPickupRequest($scenario, 'JPT-TEST-002');

        $this->actingAs($scenario['petugas'])
            ->post(route('petugas.daftar-tugas.ambil', $firstRequest->id))
            ->assertRedirect();

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $firstRequest->id,
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dijadwalkan',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'bertugas',
        ]);

        $this->actingAs($scenario['petugas'])
            ->post(route('petugas.daftar-tugas.ambil', $secondRequest->id))
            ->assertSessionHasErrors('penjemputan');

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $secondRequest->id,
            'petugas_id' => null,
            'status' => 'menunggu',
        ]);

        $this->actingAs($scenario['petugas'])
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Bertugas')
            ->assertDontSee('Ambil tugas');
    }

    public function test_active_pickup_displays_map_and_distance_from_petugas_device_to_masyarakat(): void
    {
        $scenario = $this->createScenario();
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-009');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dijadwalkan',
            'latitude' => -7.5,
            'longitude' => 110.75,
        ]);

        $response = $this->actingAs($scenario['petugas'])
            ->get(route('petugas.berlangsung.index', $request->id));

        $response->assertOk()
            ->assertSee('Jarak Petugas ke Lokasi Masyarakat')
            ->assertSee('Gunakan Lokasi Petugas')
            ->assertSee('data-use-device-location="true"', false)
            ->assertSee('data-destination-latitude="-7.5000000"', false)
            ->assertSee('data-destination-longitude="110.7500000"', false)
            ->assertSee('data-destination-label="Lokasi Masyarakat"', false);
    }

    public function test_petugas_can_switch_pickup_map_to_assigned_bank_after_collecting_waste(): void
    {
        $scenario = $this->createScenario();
        $scenario['bank']->update([
            'latitude' => -7.6,
            'longitude' => 110.8,
        ]);
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-010');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dalam_perjalanan',
            'latitude' => -7.5,
            'longitude' => 110.75,
        ]);

        $this->actingAs($scenario['petugas'])
            ->get(route('petugas.berlangsung.index', $request->id))
            ->assertOk()
            ->assertSee('Sampah Sudah Dijemput, Lanjut ke Bank Sampah')
            ->assertSee('data-destination-label="Lokasi Masyarakat"', false);

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.ke-bank', $request->id))
            ->assertRedirect(route('petugas.berlangsung.index', $request->id));

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_bank_sampah',
        ]);

        $this->actingAs($scenario['petugas'])
            ->get(route('petugas.berlangsung.index', $request->id))
            ->assertOk()
            ->assertSee('Jarak Petugas ke Bank Sampah')
            ->assertSee('data-destination-latitude="-7.6000000"', false)
            ->assertSee('data-destination-longitude="110.8000000"', false)
            ->assertSee('data-destination-label="Bank Sampah Uji"', false);
    }

    public function test_petugas_cannot_switch_pickup_map_before_starting_the_task(): void
    {
        $scenario = $this->createScenario();
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-011');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dijadwalkan',
        ]);

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.ke-bank', $request->id))
            ->assertSessionHasErrors('tahap_penjemputan');

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'status' => 'dijadwalkan',
            'tahap_penjemputan' => 'ke_masyarakat',
        ]);
    }

    public function test_another_petugas_cannot_switch_the_pickup_map_for_a_task_they_do_not_own(): void
    {
        $scenario = $this->createScenario();
        $petugasLain = $this->createUser($scenario['desa'], $scenario['bank'], 'petugas', 'petugas-lain');
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-012');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dalam_perjalanan',
        ]);

        $this->actingAs($petugasLain)
            ->patch(route('petugas.berlangsung.ke-bank', $request->id))
            ->assertNotFound();

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'petugas_id' => $scenario['petugas']->id,
            'tahap_penjemputan' => 'ke_masyarakat',
        ]);
    }

    public function test_petugas_cannot_save_bank_arrival_photo_before_switching_to_the_bank_route(): void
    {
        Storage::fake('public');
        $scenario = $this->createScenario();
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-013');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_masyarakat',
        ]);

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.update-status', $request->id), [
                'status' => 'dalam_perjalanan',
                'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('tahap_penjemputan');

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_masyarakat',
            'foto_bukti' => null,
        ]);
    }

    public function test_petugas_cannot_complete_pickup_before_switching_to_the_bank_route(): void
    {
        $scenario = $this->createScenario();
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-014');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_masyarakat',
            'foto_bukti' => 'bukti-penjemputan/bukti.jpg',
        ]);
        $scenario['petugas']->status_petugas = 'bertugas';
        $scenario['petugas']->save();

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.update-status', $request->id), [
                'status' => 'selesai',
            ])
            ->assertSessionHasErrors('tahap_penjemputan');

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_masyarakat',
            'foto_bukti' => 'bukti-penjemputan/bukti.jpg',
        ]);
    }

    public function test_another_petugas_cannot_claim_a_request_already_taken(): void
    {
        $scenario = $this->createScenario();
        $petugasLain = $this->createUser($scenario['desa'], $scenario['bank'], 'petugas', 'petugas-lain');
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-003');

        $this->actingAs($scenario['petugas'])
            ->post(route('petugas.daftar-tugas.ambil', $request->id))
            ->assertRedirect();

        $this->actingAs($petugasLain)
            ->post(route('petugas.daftar-tugas.ambil', $request->id))
            ->assertNotFound();

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'petugas_id' => $scenario['petugas']->id,
        ]);
    }

    public function test_petugas_cannot_claim_request_from_another_bank(): void
    {
        $scenario = $this->createScenario();
        $desaLain = $this->createDesa('DS-UJI-2');
        $bankLain = $this->createBank($desaLain, 'BS-UJI-2');
        $requestLain = PermintaanPenjemputan::create([
            'kode_penjemputan' => 'JPT-TEST-004',
            'masyarakat_id' => $scenario['masyarakat']->id,
            'bank_sampah_id' => $bankLain->id,
            'alamat_penjemputan' => 'Alamat uji',
            'jadwal_penjemputan' => now()->addDay(),
            'status' => 'menunggu',
        ]);

        $this->actingAs($scenario['petugas'])
            ->post(route('petugas.daftar-tugas.ambil', $requestLain->id))
            ->assertNotFound();

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $requestLain->id,
            'petugas_id' => null,
            'status' => 'menunggu',
        ]);
    }

    public function test_petugas_with_null_availability_is_reconciled_on_dashboard_and_task_list(): void
    {
        $scenario = $this->createScenario();
        $this->createPickupRequest($scenario, 'JPT-TEST-008');

        $scenario['petugas']->status_petugas = null;
        $scenario['petugas']->save();

        $this->actingAs($scenario['petugas'])
            ->get(route('petugas.dashboard'))
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'tersedia',
        ]);

        $scenario['petugas']->status_petugas = null;
        $scenario['petugas']->save();

        $this->actingAs($scenario['petugas'])
            ->get(route('petugas.daftar-tugas'))
            ->assertOk()
            ->assertDontSee('Status Petugas Anda belum tersedia.')
            ->assertSee('Ambil Tugas');

        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'tersedia',
        ]);
    }

    public function test_uploading_arrival_proof_does_not_finish_the_pickup_until_confirmed(): void
    {
        Storage::fake('public');
        $scenario = $this->createScenario();
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-005');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_bank_sampah',
        ]);
        $scenario['petugas']->status_petugas = 'bertugas';
        $scenario['petugas']->save();

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.update-status', $request->id), [
                'status' => 'dalam_perjalanan',
                'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertRedirect(route('petugas.berlangsung.index', $request->id));

        $request->refresh();
        $this->assertSame('dalam_perjalanan', $request->status);
        $this->assertNotEmpty($request->foto_bukti);
        Storage::disk('public')->assertExists($request->foto_bukti);
        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'bertugas',
        ]);

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.update-status', $request->id), [
                'status' => 'selesai',
            ])
            ->assertRedirect(route('petugas.berlangsung.index'));

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'status' => 'selesai',
            'petugas_id' => $scenario['petugas']->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'tersedia',
        ]);
    }

    public function test_photo_upload_and_completion_cannot_be_submitted_as_one_action(): void
    {
        Storage::fake('public');
        $scenario = $this->createScenario();
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-006');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_bank_sampah',
        ]);
        $scenario['petugas']->status_petugas = 'bertugas';
        $scenario['petugas']->save();

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.update-status', $request->id), [
                'status' => 'selesai',
                'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('foto_bukti');

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'status' => 'dalam_perjalanan',
            'foto_bukti' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'bertugas',
        ]);
    }

    public function test_pickup_cannot_be_confirmed_without_a_previously_saved_photo(): void
    {
        $scenario = $this->createScenario();
        $request = $this->createPickupRequest($scenario, 'JPT-TEST-007');
        $request->update([
            'petugas_id' => $scenario['petugas']->id,
            'status' => 'dalam_perjalanan',
            'tahap_penjemputan' => 'ke_bank_sampah',
        ]);
        $scenario['petugas']->status_petugas = 'bertugas';
        $scenario['petugas']->save();

        $this->actingAs($scenario['petugas'])
            ->patch(route('petugas.berlangsung.update-status', $request->id), [
                'status' => 'selesai',
            ])
            ->assertSessionHasErrors('foto_bukti');

        $this->assertDatabaseHas('permintaan_penjemputan', [
            'id' => $request->id,
            'status' => 'dalam_perjalanan',
            'foto_bukti' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'bertugas',
        ]);
    }

    /**
     * @return array{desa: Desa, bank: BankSampah, masyarakat: User, petugas: User}
     */
    private function createScenario(): array
    {
        $desa = $this->createDesa('DS-UJI-1');
        $bank = $this->createBank($desa, 'BS-UJI-1');

        return [
            'desa' => $desa,
            'bank' => $bank,
            'masyarakat' => $this->createUser($desa, $bank, 'masyarakat', 'masyarakat-uji'),
            'petugas' => $this->createUser($desa, $bank, 'petugas', 'petugas-uji'),
        ];
    }

    private function createDesa(string $kode): Desa
    {
        return Desa::create([
            'nama_desa' => 'Desa Uji',
            'kode_desa' => $kode,
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
        ]);
    }

    private function createBank(Desa $desa, string $kode): BankSampah
    {
        return BankSampah::create([
            'desa_id' => $desa->id,
            'nama_bank' => 'Bank Sampah Uji',
            'kode_bank' => $kode,
            'alamat' => 'Alamat Uji',
        ]);
    }

    private function createUser(Desa $desa, BankSampah $bank, string $role, string $username): User
    {
        $user = User::factory()->create([
            'desa_id' => $desa->id,
            'bank_sampah_id' => $bank->id,
            'username' => $username,
            'role' => $role,
            'status' => 'aktif',
        ]);

        if ($role === 'petugas') {
            $user->status_petugas = 'tersedia';
            $user->save();
        }

        return $user;
    }

    /**
     * @param  array{desa: Desa, bank: BankSampah, masyarakat: User, petugas: User}  $scenario
     */
    private function createPickupRequest(array $scenario, string $kode): PermintaanPenjemputan
    {
        return PermintaanPenjemputan::create([
            'kode_penjemputan' => $kode,
            'masyarakat_id' => $scenario['masyarakat']->id,
            'bank_sampah_id' => $scenario['bank']->id,
            'alamat_penjemputan' => 'Alamat uji',
            'jadwal_penjemputan' => now()->addDay(),
            'status' => 'menunggu',
        ]);
    }
}
