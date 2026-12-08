<?php

namespace Tests\Feature;

use App\Models\BankSampah;
use App\Models\Desa;
use App\Models\DetailPembelian;
use App\Models\HargaSampah;
use App\Models\KategoriSampah;
use App\Models\MutasiStok;
use App\Models\PembayaranPembelian;
use App\Models\Pembelian;
use App\Models\ProfilMitra;
use App\Models\StokSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembelianStokTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_petugas_and_mitra_can_view_the_delivery_route_and_distance(): void
    {
        $scenario = $this->createPurchaseScenario(availableStock: 10, orderedStock: 0);
        $scenario['bank']->update([
            'latitude' => -7.5,
            'longitude' => 110.75,
        ]);
        ProfilMitra::create([
            'user_id' => $scenario['mitra']->id,
            'nama_perusahaan' => 'Mitra Uji',
            'latitude' => -7.6,
            'longitude' => 110.8,
        ]);
        $scenario['purchase']->petugas_id = $scenario['petugas']->id;
        $scenario['purchase']->jadwal_pengiriman = now()->addDay();
        $scenario['purchase']->save();

        $this->actingAs($scenario['petugas'])
            ->get(route('petugas.pengiriman.detail', $scenario['purchase']->id))
            ->assertOk()
            ->assertSee('Rute Bank Sampah ke Mitra')
            ->assertSeeHtml('data-origin-latitude="-7.5000000"')
            ->assertSeeHtml('data-destination-latitude="-7.6000000"')
            ->assertSee('Jarak garis lurus');

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pengiriman.detail', $scenario['purchase']->id))
            ->assertOk()
            ->assertSee('Rute Bank Sampah ke Mitra')
            ->assertSeeHtml('data-origin-longitude="110.7500000"')
            ->assertSeeHtml('data-destination-longitude="110.8000000"')
            ->assertSee('Buka Navigasi Jalan');
    }

    public function test_mitra_confirmation_only_updates_status_without_changing_stock(): void
    {
        $scenario = $this->createPurchaseScenario(availableStock: 10, orderedStock: 0);

        $scenario['purchase']->update([
            'status' => 'disetujui',
            'disetujui_oleh' => $scenario['manager']->id,
            'disetujui_at' => now(),
            'petugas_id' => $scenario['petugas']->id,
            'jadwal_pengiriman' => now()->addDay(),
        ]);
        $scenario['petugas']->status_petugas = 'bertugas';
        $scenario['petugas']->save();
        Pembelian::whereKey($scenario['purchase']->id)->update([
            'status_pengiriman' => 'terkirim',
            'foto_bukti_pengiriman' => 'bukti-pengiriman.jpg',
        ]);

        $response = $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pengiriman.konfirmasi', $scenario['purchase']->id));

        $response->assertRedirect(route('mitra.pengiriman.detail', $scenario['purchase']->id));
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => 'selesai',
        ]);
        $this->assertNotNull($scenario['purchase']->fresh()->selesai_at);
        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'tersedia',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 10,
            'jumlah_dipesan' => 0,
        ]);
        $this->assertSame(0, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pengiriman'))
            ->assertOk()
            ->assertSee('<label for="filter-status-pengiriman-mitra"', false)
            ->assertSee('option value="selesai">Selesai</option>', false)
            ->assertSee('data-status="selesai"', false);
    }

    public function test_mitra_can_see_pending_purchase_before_delivery_is_scheduled(): void
    {
        $scenario = $this->createPurchaseScenario(availableStock: 5, orderedStock: 0);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pengiriman'))
            ->assertOk()
            ->assertSee($scenario['purchase']->kode_pembelian)
            ->assertSee('data-status="menunggu"', false);
    }

    public function test_pengelola_assignment_consumes_reserved_stock_only_once(): void
    {
        $scenario = $this->createPurchaseScenario(availableStock: 4, orderedStock: 3, quantity: 3);
        $scenario['purchase']->update(['status' => 'menunggu_persetujuan']);
        $jadwalPengiriman = now()->addDay()->format('Y-m-d\TH:i');

        $response = $this->actingAs($scenario['manager'])
            ->put(route('pengelola.pembelian.pengiriman.update', $scenario['purchase']->id), [
                'petugas_id' => $scenario['petugas']->id,
                'jadwal_pengiriman' => $jadwalPengiriman,
            ]);

        $response->assertRedirect(route('pengelola.pembelian.index'));
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => 'disetujui',
            'disetujui_oleh' => $scenario['manager']->id,
            'petugas_id' => $scenario['petugas']->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $scenario['petugas']->id,
            'status_petugas' => 'bertugas',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 4,
            'jumlah_dipesan' => 0,
        ]);
        $this->assertSame(1, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());
        $petugasPengganti = $this->createUser($scenario['desa'], $scenario['bank'], 'petugas', 'petugas-pengganti');

        $this->actingAs($scenario['manager'])
            ->put(route('pengelola.pembelian.pengiriman.update', $scenario['purchase']->id), [
                'petugas_id' => $petugasPengganti->id,
                'jadwal_pengiriman' => $jadwalPengiriman,
            ])
            ->assertRedirect(route('pengelola.pembelian.index'));

        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 4,
        ]);
        $this->assertSame(1, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());
        $this->assertDatabaseHas('users', [
            'id' => $petugasPengganti->id,
            'status_petugas' => 'bertugas',
        ]);

        $purchaseLain = Pembelian::create([
            'kode_pembelian' => 'PB-STOK-002',
            'mitra_id' => $scenario['mitra']->id,
            'bank_sampah_id' => $scenario['bank']->id,
            'tanggal_pengajuan' => now(),
            'total_berat' => 1,
            'total_harga' => 100,
            'metode_pembayaran' => 'tunai',
            'status' => 'dibayar',
        ]);
        PembayaranPembelian::create([
            'pembelian_id' => $purchaseLain->id,
            'gateway' => 'manual',
            'gateway_order_id' => 'GW-STOK-002',
            'metode_pembayaran' => 'tunai',
            'nominal' => 100,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($scenario['manager'])
            ->put(route('pengelola.pembelian.pengiriman.update', $purchaseLain->id), [
                'petugas_id' => $petugasPengganti->id,
                'jadwal_pengiriman' => $jadwalPengiriman,
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('pembelian', [
            'id' => $purchaseLain->id,
            'petugas_id' => null,
            'status' => 'dibayar',
        ]);
    }

    public function test_checkout_reserves_stock_and_prevents_two_mitra_orders_from_overselling(): void
    {
        Http::preventStrayRequests();
        $scenario = $this->createInventoryScenario(availableStock: 3, orderedStock: 0);
        $this->createMitraLocation($scenario['mitra']);
        $items = [
            ['kategori_sampah_id' => $scenario['kategori']->id, 'jumlah_kg' => 1],
            ['kategori_sampah_id' => $scenario['kategori']->id, 'jumlah_kg' => 1],
        ];

        $firstMitraResponse = $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.store'), [
                'bank_sampah_id' => $scenario['bank']->id,
                'metode_pembayaran' => 'tunai',
                'items' => $items,
            ]);

        $firstPurchase = Pembelian::where('mitra_id', $scenario['mitra']->id)->firstOrFail();
        $firstMitraResponse->assertRedirect(route('mitra.pembelian.pay', $firstPurchase->id));
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);

        $mitraKedua = $this->createUser($scenario['desa'], $scenario['bank'], 'mitra', 'mitra-kedua');
        $this->createMitraLocation($mitraKedua);
        $secondMitraResponse = $this->actingAs($mitraKedua)
            ->post(route('mitra.pembelian.store'), [
                'bank_sampah_id' => $scenario['bank']->id,
                'metode_pembayaran' => 'tunai',
                'items' => [['kategori_sampah_id' => $scenario['kategori']->id, 'jumlah_kg' => 2]],
            ]);

        $secondMitraResponse->assertSessionHasErrors('items');
        $this->assertSame(1, Pembelian::count());
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
    }

    public function test_legacy_checkout_respects_stock_requested_by_pending_mitra_checkouts(): void
    {
        $scenario = $this->createInventoryScenario(availableStock: 3, orderedStock: 0);
        $this->createMitraLocation($scenario['mitra']);
        $pendingPurchase = Pembelian::create([
            'kode_pembelian' => 'PB-PENDING-LEGACY-001',
            'mitra_id' => $scenario['mitra']->id,
            'bank_sampah_id' => $scenario['bank']->id,
            'tanggal_pengajuan' => now(),
            'total_berat' => 2,
            'total_harga' => 200,
            'metode_pembayaran' => 'belum_dipilih',
            'status' => 'menunggu',
        ]);
        DetailPembelian::create([
            'pembelian_id' => $pendingPurchase->id,
            'kategori_sampah_id' => $scenario['kategori']->id,
            'jumlah' => 2,
            'harga_per_kg' => 100,
            'subtotal' => 200,
        ]);

        $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.store'), [
                'bank_sampah_id' => $scenario['bank']->id,
                'metode_pembayaran' => 'tunai',
                'items' => [[
                    'kategori_sampah_id' => $scenario['kategori']->id,
                    'jumlah_kg' => 2,
                ]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pembelian', 1);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 3,
            'jumlah_dipesan' => 0,
        ]);
    }

    public function test_mitra_without_map_location_is_redirected_to_profile_before_checkout(): void
    {
        Http::preventStrayRequests();
        $scenario = $this->createInventoryScenario(availableStock: 3, orderedStock: 0);

        ProfilMitra::create([
            'user_id' => $scenario['mitra']->id,
            'nama_perusahaan' => 'Mitra Tanpa Lokasi',
        ]);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.katalog.index'))
            ->assertSee('Lokasi gudang belum ditentukan');

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pembelian.create'))
            ->assertRedirect(route('mitra.profil'))
            ->assertSessionHas('error');

        $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.store'), [
                'bank_sampah_id' => $scenario['bank']->id,
                'metode_pembayaran' => 'tunai',
                'items' => [['kategori_sampah_id' => $scenario['kategori']->id, 'jumlah_kg' => 1]],
            ])
            ->assertRedirect(route('mitra.profil'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pembelian', 0);
    }

    public function test_rejected_midtrans_checkout_releases_reserved_stock(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);
        Http::preventStrayRequests();
        $scenario = $this->createInventoryScenario(availableStock: 3, orderedStock: 0);
        $this->createMitraLocation($scenario['mitra']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'error_messages' => ['Transaksi ditolak'],
            ], 400),
        ]);

        $response = $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.store'), [
                'bank_sampah_id' => $scenario['bank']->id,
                'metode_pembayaran' => 'qris',
                'items' => [[
                    'kategori_sampah_id' => $scenario['kategori']->id,
                    'jumlah_kg' => 2,
                ]],
            ]);

        $response->assertSessionHasErrors('midtrans');
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'gateway' => 'midtrans',
            'status' => 'failed',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'mitra_id' => $scenario['mitra']->id,
            'status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 3,
            'jumlah_dipesan' => 0,
        ]);
    }

    public function test_successful_payment_keeps_reservation_until_approval(): void
    {
        Http::preventStrayRequests();
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $scenario['purchase']->update(['status' => 'menunggu_pembayaran']);
        $scenario['payment']->update([
            'gateway' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'gateway_order_id' => 'GW-PAID-001',
            'status' => 'pending',
            'paid_at' => null,
        ]);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/GW-PAID-001/status' => Http::response([
                'order_id' => 'GW-PAID-001',
                'gross_amount' => '200.00',
                'transaction_status' => 'settlement',
            ]),
        ]);

        $response = $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.check-status', $scenario['purchase']->id));

        $response->assertRedirect(route('mitra.pembelian.pay', $scenario['purchase']->id));
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => 'menunggu_persetujuan',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
        $this->assertSame(0, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());

        $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.check-status', $scenario['purchase']->id))
            ->assertRedirect(route('mitra.pembelian.pay', $scenario['purchase']->id));
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
        $this->assertSame(0, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());
    }

    public function test_expired_payment_releases_reserved_stock(): void
    {
        Http::preventStrayRequests();
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $scenario['purchase']->update(['status' => 'menunggu_pembayaran']);
        $scenario['payment']->update([
            'gateway' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'gateway_order_id' => 'GW-EXPIRED-001',
            'status' => 'pending',
            'paid_at' => null,
        ]);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/GW-EXPIRED-001/status' => Http::response([
                'order_id' => 'GW-EXPIRED-001',
                'gross_amount' => '200.00',
                'transaction_status' => 'expire',
            ]),
        ]);

        $response = $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.check-status', $scenario['purchase']->id));

        $response->assertRedirect(route('mitra.pembelian.pay', $scenario['purchase']->id));
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'failed',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 3,
            'jumlah_dipesan' => 0,
        ]);
        $this->assertSame(1, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());
    }

    public function test_mitra_uploads_cash_payment_proof_for_manager_verification(): void
    {
        Storage::fake('public');
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $scenario['payment']->update([
            'gateway' => 'manual',
            'metode_pembayaran' => 'tunai',
            'status' => 'pending',
            'paid_at' => null,
        ]);

        $response = $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.upload-bukti', $scenario['purchase']->id), [
                'bukti_gambar' => UploadedFile::fake()->image('bukti.jpg'),
            ]);

        $response->assertRedirect(route('mitra.pembelian.pay', $scenario['purchase']->id));
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'metode_pembayaran' => 'tunai',
            'status' => 'menunggu_verifikasi',
        ]);

        $proofPath = Pembelian::whereKey($scenario['purchase']->id)->value('bukti_gambar');
        $this->assertIsString($proofPath);
        Storage::disk('public')->assertExists($proofPath);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pembelian.pay', $scenario['purchase']->id))
            ->assertOk()
            ->assertSee('MENUNGGU VERIFIKASI')
            ->assertDontSee('Kirim Bukti Pembayaran');
    }

    public function test_pengelola_verifies_manual_payment_without_releasing_reservation(): void
    {
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $this->prepareManualPaymentVerification($scenario);
        $this->actingAs($scenario['manager'])
            ->get(route('pengelola.pembelian.index'))
            ->assertOk()
            ->assertSee('Setujui pembayaran tunai')
            ->assertSee(route('pengelola.pembelian.pembayaran.setujui', $scenario['purchase']));

        $response = $this->actingAs($scenario['manager'])
            ->patch(route('pengelola.pembelian.pembayaran.setujui', $scenario['purchase']));

        $response->assertRedirect(route('pengelola.pembelian.index'));
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => 'menunggu_persetujuan',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
        $this->assertSame(0, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());

        $duplicateResponse = $this->actingAs($scenario['manager'])
            ->patch(route('pengelola.pembelian.pembayaran.setujui', $scenario['purchase']));

        $duplicateResponse->assertSessionHas('error');
        $this->assertSame(0, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());
    }

    public function test_pengelola_rejection_releases_manual_payment_reservation(): void
    {
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $this->prepareManualPaymentVerification($scenario);

        $response = $this->actingAs($scenario['manager'])
            ->patch(route('pengelola.pembelian.pembayaran.tolak', $scenario['purchase']));

        $response->assertRedirect(route('pengelola.pembelian.index'));
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'failed',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 3,
            'jumlah_dipesan' => 0,
        ]);
        $this->assertSame(1, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pembelian.pay', $scenario['purchase']->id))
            ->assertOk()
            ->assertSee('Pembayaran ditolak atau kedaluwarsa')
            ->assertSee('Kembali ke Katalog')
            ->assertDontSee('Kirim Bukti Pembayaran');
    }

    public function test_non_pengelola_cannot_verify_manual_payment(): void
    {
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $this->prepareManualPaymentVerification($scenario);

        $response = $this->actingAs($scenario['mitra'])
            ->patch(route('pengelola.pembelian.pembayaran.setujui', $scenario['purchase']));

        $response->assertForbidden();
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
    }

    public function test_midtrans_webhook_marks_payment_paid_without_mitra_login(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $scenario['purchase']->update(['status' => 'menunggu_pembayaran']);
        $scenario['payment']->update([
            'gateway' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'gateway_order_id' => 'GW-WEBHOOK-PAID',
            'status' => 'pending',
            'paid_at' => null,
        ]);
        $payload = [
            'order_id' => 'GW-WEBHOOK-PAID',
            'status_code' => '200',
            'gross_amount' => '200.00',
            'signature_key' => hash('sha512', 'GW-WEBHOOK-PAID200200.00test-server-key'),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];

        $response = $this->post(route('midtrans.webhook'), $payload);

        $response->assertNoContent();
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => 'menunggu_persetujuan',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
        $this->assertSame(0, MutasiStok::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $scenario['purchase']->id)
            ->count());
    }

    public function test_midtrans_webhook_rejects_invalid_signature_without_changing_stock(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $scenario['payment']->update([
            'gateway' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'gateway_order_id' => 'GW-WEBHOOK-INVALID',
            'status' => 'pending',
            'paid_at' => null,
        ]);
        $payload = [
            'order_id' => 'GW-WEBHOOK-INVALID',
            'status_code' => '200',
            'gross_amount' => '200.00',
            'signature_key' => str_repeat('0', 128),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];

        $response = $this->post(route('midtrans.webhook'), $payload);

        $response->assertForbidden();
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
    }

    public function test_midtrans_webhook_rejects_a_signed_amount_that_differs_from_the_payment(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);
        $scenario = $this->createPurchaseScenario(availableStock: 1, orderedStock: 2, quantity: 2);
        $scenario['payment']->update([
            'gateway' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'gateway_order_id' => 'GW-WEBHOOK-WRONG-AMOUNT',
            'status' => 'pending',
            'paid_at' => null,
        ]);
        $payload = [
            'order_id' => 'GW-WEBHOOK-WRONG-AMOUNT',
            'status_code' => '200',
            'gross_amount' => '201.00',
            'signature_key' => hash('sha512', 'GW-WEBHOOK-WRONG-AMOUNT200201.00test-server-key'),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];

        $response = $this->post(route('midtrans.webhook'), $payload);

        $response->assertStatus(422);
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 1,
            'jumlah_dipesan' => 2,
        ]);
    }

    /**
     * @return array{
     *     desa: Desa,
     *     bank: BankSampah,
     *     mitra: User,
     *     manager: User,
     *     petugas: User,
     *     kategori: KategoriSampah,
     *     purchase: Pembelian,
     *     payment: PembayaranPembelian,
     *     stock: StokSampah
     * }
     */
    private function createPurchaseScenario(float $availableStock, float $orderedStock, float $quantity = 3): array
    {
        $scenario = $this->createInventoryScenario($availableStock, $orderedStock);

        $purchase = Pembelian::create([
            'kode_pembelian' => 'PB-STOK-001',
            'mitra_id' => $scenario['mitra']->id,
            'bank_sampah_id' => $scenario['bank']->id,
            'tanggal_pengajuan' => now(),
            'total_berat' => $quantity,
            'total_harga' => $quantity * 100,
            'metode_pembayaran' => 'tunai',
            'status' => 'menunggu',
        ]);
        DetailPembelian::create([
            'pembelian_id' => $purchase->id,
            'kategori_sampah_id' => $scenario['kategori']->id,
            'jumlah' => $quantity,
            'harga_per_kg' => 100,
            'subtotal' => $quantity * 100,
        ]);
        $payment = PembayaranPembelian::create([
            'pembelian_id' => $purchase->id,
            'gateway' => 'manual',
            'gateway_order_id' => 'GW-STOK-001',
            'metode_pembayaran' => 'tunai',
            'nominal' => $quantity * 100,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return [...$scenario, 'purchase' => $purchase, 'payment' => $payment];
    }

    /**
     * @return array{
     *     desa: Desa,
     *     bank: BankSampah,
     *     mitra: User,
     *     manager: User,
     *     petugas: User,
     *     kategori: KategoriSampah,
     *     stock: StokSampah
     * }
     */
    private function createInventoryScenario(float $availableStock, float $orderedStock): array
    {
        $desa = Desa::create([
            'nama_desa' => 'Desa Uji Stok',
            'kode_desa' => 'DS-STOK',
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
        ]);
        $bank = BankSampah::create([
            'desa_id' => $desa->id,
            'nama_bank' => 'Bank Sampah Uji',
            'kode_bank' => 'BS-STOK',
            'alamat' => 'Alamat Uji',
        ]);
        $mitra = $this->createUser($desa, $bank, 'mitra', 'mitra-uji');
        $manager = $this->createUser($desa, $bank, 'pengelola', 'pengelola-uji');
        $petugas = $this->createUser($desa, $bank, 'petugas', 'petugas-uji');
        $kategori = KategoriSampah::create([
            'nama_kategori' => 'Plastik',
            'kode_kategori' => 'KS-STOK',
            'satuan' => 'kg',
            'status' => 'aktif',
        ]);
        HargaSampah::create([
            'kategori_sampah_id' => $kategori->id,
            'harga_per_kg' => 100,
            'berlaku_mulai' => now()->toDateString(),
            'status' => 'aktif',
        ]);
        $stock = StokSampah::create([
            'bank_sampah_id' => $bank->id,
            'kategori_sampah_id' => $kategori->id,
            'jumlah_tersedia' => $availableStock,
            'jumlah_dipesan' => $orderedStock,
        ]);

        return compact('desa', 'bank', 'mitra', 'manager', 'petugas', 'kategori', 'stock');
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

    private function createMitraLocation(User $mitra): ProfilMitra
    {
        return ProfilMitra::create([
            'user_id' => $mitra->id,
            'nama_perusahaan' => 'Mitra '.$mitra->username,
            'alamat_perusahaan' => 'Alamat Gudang Mitra',
            'latitude' => -7.6,
            'longitude' => 110.8,
        ]);
    }

    /**
     * @param array{
     *     purchase: Pembelian,
     *     payment: PembayaranPembelian
     * } $scenario
     */
    private function prepareManualPaymentVerification(array $scenario): void
    {
        $scenario['purchase']->update([
            'status' => 'menunggu_verifikasi',
            'bukti_gambar' => 'bukti-pembayaran/test.jpg',
        ]);
        $scenario['payment']->update([
            'gateway' => 'manual',
            'metode_pembayaran' => 'tunai',
            'status' => 'pending',
            'paid_at' => null,
        ]);
    }
}
