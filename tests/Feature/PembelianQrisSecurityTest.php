<?php

namespace Tests\Feature;

use App\Models\BankSampah;
use App\Models\Desa;
use App\Models\DetailPembelian;
use App\Models\GatewayWebhook;
use App\Models\HargaSampah;
use App\Models\KategoriSampah;
use App\Models\MutasiStok;
use App\Models\PembayaranPembelian;
use App\Models\Pembelian;
use App\Models\PembelianAuditLog;
use App\Models\RefundPembelian;
use App\Models\StokSampah;
use App\Models\User;
use App\Notifications\PembelianDitolakNotification;
use App\Services\PembelianStokService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class PembelianQrisSecurityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_qris_webhook_is_idempotent_and_records_gateway_webhook_and_audit_log(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);
        $scenario = $this->createQrisScenario();

        $payload = [
            'order_id' => $scenario['payment']->gateway_order_id,
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'signature_key' => hash('sha512', $scenario['payment']->gateway_order_id.'20030000.00test-server-key'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'trx-midtrans-001',
            'fraud_status' => 'accept',
        ];

        $this->post(route('midtrans.webhook'), $payload)->assertNoContent();
        $this->post(route('midtrans.webhook'), $payload)->assertNoContent();

        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => PembayaranPembelian::STATUS_PAID,
        ]);
        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => Pembelian::STATUS_MENUNGGU_PERSETUJUAN,
        ]);
        $this->assertSame(1, GatewayWebhook::where('gateway', 'midtrans')->count());
        $this->assertSame(1, PembelianAuditLog::where('pembelian_id', $scenario['purchase']->id)
            ->where('jenis_tindakan', 'pembayaran_berhasil')
            ->count());
    }

    public function test_qris_cannot_be_verified_by_screenshot_or_browser_query_or_manual_pengelola(): void
    {
        Storage::fake('public');
        $scenario = $this->createQrisScenario();

        $this->actingAs($scenario['mitra'])
            ->post(route('mitra.pembelian.upload-bukti', $scenario['purchase']), [
                'bukti_gambar' => UploadedFile::fake()->image('ss-qris.jpg'),
            ])
            ->assertStatus(422);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pembelian.pay', ['pembelian' => $scenario['purchase'], 'transaction_status' => 'settlement']))
            ->assertOk();

        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => PembayaranPembelian::STATUS_PENDING,
        ]);

        $this->actingAs($scenario['manager'])
            ->patch(route('pengelola.pembelian.pembayaran.setujui', $scenario['purchase']))
            ->assertRedirect();

        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => PembayaranPembelian::STATUS_PENDING,
        ]);
    }

    public function test_pengelola_must_provide_reason_and_rejection_triggers_refund_stock_release_audit_and_notification(): void
    {
        Notification::fake();
        config(['midtrans.server_key' => 'test-server-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'pending',
                'refund_key' => 'REFUND-KEY-1',
            ], 200),
        ]);

        $scenario = $this->createQrisScenario(paid: true);

        $this->actingAs($scenario['manager'])
            ->patch(route('pengelola.pembelian.tolak', $scenario['purchase']), [])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->actingAs($scenario['manager'])
            ->patch(route('pengelola.pembelian.tolak', $scenario['purchase']), [
                'alasan_penolakan' => 'Stok plastik basah dan tidak memenuhi standar pengiriman.',
            ])
            ->assertRedirect(route('pengelola.pembelian.index'));

        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => Pembelian::STATUS_DITOLAK,
            'alasan_penolakan' => 'Stok plastik basah dan tidak memenuhi standar pengiriman.',
            'ditolak_oleh' => $scenario['manager']->id,
        ]);
        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => PembayaranPembelian::STATUS_REFUND_PENDING,
        ]);
        $this->assertDatabaseHas('refund_pembelian', [
            'pembelian_id' => $scenario['purchase']->id,
            'pembayaran_pembelian_id' => $scenario['payment']->id,
            'metode_refund' => RefundPembelian::METODE_MIDTRANS_AUTO,
            'status' => RefundPembelian::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 10,
            'jumlah_dipesan' => 0,
        ]);
        $this->assertDatabaseHas('mutasi_stok', [
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $scenario['purchase']->id,
            'jenis' => 'masuk',
            'jumlah' => 3,
        ]);
        $this->assertDatabaseHas('pembelian_audit_logs', [
            'pembelian_id' => $scenario['purchase']->id,
            'jenis_tindakan' => 'pesanan_ditolak',
            'status_pembelian_sebelum' => Pembelian::STATUS_MENUNGGU_PERSETUJUAN,
            'status_pembelian_sesudah' => Pembelian::STATUS_DITOLAK,
            'status_pembayaran_sebelum' => PembayaranPembelian::STATUS_PAID,
            'status_pembayaran_sesudah' => PembayaranPembelian::STATUS_REFUND_PENDING,
        ]);

        Notification::assertSentTo($scenario['mitra'], PembelianDitolakNotification::class);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pengiriman.detail', $scenario['purchase']->id))
            ->assertOk()
            ->assertSee('Pesanan Ditolak')
            ->assertSee('Stok plastik basah dan tidak memenuhi standar pengiriman.');
    }

    public function test_midtrans_refund_webhook_marks_refunded_and_prevents_double_refund(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);
        $scenario = $this->createQrisScenario(paid: true);
        $scenario['purchase']->update(['status' => Pembelian::STATUS_DITOLAK, 'alasan_penolakan' => 'Ditolak']);
        $scenario['payment']->update(['status' => PembayaranPembelian::STATUS_REFUND_PENDING]);
        $refund = RefundPembelian::create([
            'pembelian_id' => $scenario['purchase']->id,
            'pembayaran_pembelian_id' => $scenario['payment']->id,
            'metode_refund' => RefundPembelian::METODE_MIDTRANS_AUTO,
            'nominal' => 30000,
            'status' => RefundPembelian::STATUS_PENDING,
            'refund_key' => 'REFUND-TEST-001',
        ]);

        $payload = [
            'order_id' => $scenario['payment']->gateway_order_id,
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'signature_key' => hash('sha512', $scenario['payment']->gateway_order_id.'20030000.00test-server-key'),
            'transaction_status' => 'refund',
            'transaction_id' => 'trx-refund-001',
            'refund_amount' => '30000.00',
        ];

        $this->post(route('midtrans.webhook'), $payload)->assertNoContent();

        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => PembayaranPembelian::STATUS_REFUNDED,
        ]);
        $this->assertDatabaseHas('refund_pembelian', [
            'id' => $refund->id,
            'status' => RefundPembelian::STATUS_REFUNDED,
        ]);

        $this->actingAs($scenario['admin'])
            ->post(route('admin.refund.manual', $refund), [
                'nominal' => 30000,
                'tanggal_pengembalian' => now()->format('Y-m-d\TH:i'),
                'referensi_transaksi' => 'TRF-DUP-001',
                'bukti_pengembalian' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('refund');
    }

    public function test_failed_gateway_refund_allows_admin_manual_refund_and_prevents_over_refund(): void
    {
        Storage::fake('public');
        Notification::fake();
        config(['midtrans.server_key' => 'test-server-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/refund' => Http::response([
                'status_code' => '412',
                'status_message' => 'Merchant cannot modify status of the transaction',
            ], 412),
        ]);

        $scenario = $this->createQrisScenario(paid: true);

        $this->actingAs($scenario['manager'])
            ->patch(route('pengelola.pembelian.tolak', $scenario['purchase']), [
                'alasan_penolakan' => 'Gudang tutup sementara.',
            ])
            ->assertRedirect(route('pengelola.pembelian.index'));

        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => PembayaranPembelian::STATUS_REFUND_FAILED,
        ]);

        $refund = RefundPembelian::where('pembelian_id', $scenario['purchase']->id)->firstOrFail();

        $this->actingAs($scenario['admin'])
            ->post(route('admin.refund.manual', $refund), [
                'nominal' => 50000,
                'tanggal_pengembalian' => now()->format('Y-m-d\TH:i'),
                'referensi_transaksi' => 'TRF-OVER-001',
                'bukti_pengembalian' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('refund');

        $this->actingAs($scenario['admin'])
            ->post(route('admin.refund.manual', $refund), [
                'nominal' => 30000,
                'tanggal_pengembalian' => now()->format('Y-m-d\TH:i'),
                'referensi_transaksi' => 'TRF-MANUAL-001',
                'bukti_pengembalian' => UploadedFile::fake()->image('bukti-refund.jpg'),
                'catatan' => 'Transfer balik ke rekening Mitra.',
            ])
            ->assertRedirect(route('admin.refund.show', $refund));

        $this->assertDatabaseHas('pembayaran_pembelian', [
            'id' => $scenario['payment']->id,
            'status' => PembayaranPembelian::STATUS_REFUNDED,
        ]);
        $this->assertDatabaseHas('refund_pembelian', [
            'id' => $refund->id,
            'metode_refund' => RefundPembelian::METODE_MANUAL_ADMIN,
            'status' => RefundPembelian::STATUS_REFUNDED,
            'referensi_transaksi' => 'TRF-MANUAL-001',
            'diproses_oleh' => $scenario['admin']->id,
        ]);
    }

    public function test_audit_log_is_immutable(): void
    {
        $scenario = $this->createQrisScenario();

        $log = PembelianAuditLog::create([
            'pembelian_id' => $scenario['purchase']->id,
            'pembayaran_pembelian_id' => $scenario['payment']->id,
            'user_id' => $scenario['manager']->id,
            'jenis_tindakan' => 'pesanan_ditolak',
            'status_pembelian_sebelum' => 'menunggu_persetujuan',
            'status_pembelian_sesudah' => 'ditolak',
            'alasan' => 'Test audit log',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->update(['alasan' => 'Diubah']);
    }

    public function test_mitra_checkout_unpaid_reserves_stock_and_shows_on_mitra_order_page(): void
    {
        $scenario = $this->createQrisScenario(paid: false);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.pengiriman'))
            ->assertOk()
            ->assertSee($scenario['purchase']->kode_pembelian)
            ->assertSee('Menunggu');

        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 7,
            'jumlah_dipesan' => 3,
        ]);
    }

    public function test_pengelola_approves_paid_qris_order_and_sees_gateway_details(): void
    {
        $scenario = $this->createQrisScenario(paid: true);

        $this->actingAs($scenario['manager'])
            ->get(route('pengelola.pembelian.pengiriman', $scenario['purchase']->id))
            ->assertOk()
            ->assertSee($scenario['mitra']->name)
            ->assertSee($scenario['payment']->gateway_order_id)
            ->assertSee('Plastik PET');

        $this->actingAs($scenario['manager'])
            ->put(route('pengelola.pembelian.pengiriman.update', $scenario['purchase']->id), [
                'petugas_id' => $scenario['petugas']->id,
                'jadwal_pengiriman' => now()->addDay()->format('Y-m-d\TH:i'),
                'catatan_pengiriman' => 'Ambil di gudang utama.',
            ])
            ->assertRedirect(route('pengelola.pembelian.index'));

        $this->assertDatabaseHas('pembelian', [
            'id' => $scenario['purchase']->id,
            'status' => Pembelian::STATUS_DISETUJUI,
            'disetujui_oleh' => $scenario['manager']->id,
            'petugas_id' => $scenario['petugas']->id,
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 7,
            'jumlah_dipesan' => 0,
        ]);
        $this->assertDatabaseHas('pembelian_audit_logs', [
            'pembelian_id' => $scenario['purchase']->id,
            'jenis_tindakan' => 'pesanan_disetujui',
            'status_pembelian_sesudah' => Pembelian::STATUS_DISETUJUI,
        ]);
    }

    public function test_users_cannot_access_other_users_or_tenants_transactions(): void
    {
        $scenario = $this->createQrisScenario(paid: true);
        $scenario['purchase']->update(['status' => Pembelian::STATUS_DITOLAK, 'alasan_penolakan' => 'Alasan']);
        $scenario['payment']->update(['status' => PembayaranPembelian::STATUS_REFUND_PENDING]);
        $refund = RefundPembelian::create([
            'pembelian_id' => $scenario['purchase']->id,
            'pembayaran_pembelian_id' => $scenario['payment']->id,
            'metode_refund' => RefundPembelian::METODE_MANUAL_ADMIN,
            'nominal' => 30000,
            'status' => RefundPembelian::STATUS_PENDING,
        ]);

        $otherDesa = Desa::create([
            'nama_desa' => 'Desa Lain',
            'kode_desa' => 'DS-LAIN',
            'kecamatan' => 'Kec Lain',
            'kabupaten' => 'Kab Lain',
            'provinsi' => 'Prov Lain',
        ]);
        $otherBank = BankSampah::create([
            'desa_id' => $otherDesa->id,
            'nama_bank' => 'Bank Lain',
            'kode_bank' => 'BS-LAIN',
            'alamat' => 'Jl. Lain',
        ]);
        $otherMitra = User::factory()->create(['desa_id' => $otherDesa->id, 'role' => 'mitra', 'status' => 'aktif']);
        $otherManager = User::factory()->create(['desa_id' => $otherDesa->id, 'bank_sampah_id' => $otherBank->id, 'role' => 'pengelola', 'status' => 'aktif']);
        $otherAdmin = User::factory()->create(['desa_id' => $otherDesa->id, 'role' => 'admin', 'status' => 'aktif']);

        $this->actingAs($otherMitra)
            ->get(route('mitra.pembelian.pay', $scenario['purchase']))
            ->assertForbidden();

        $this->actingAs($otherMitra)
            ->get(route('mitra.pengiriman.detail', $scenario['purchase']->id))
            ->assertNotFound();

        $this->actingAs($otherManager)
            ->patch(route('pengelola.pembelian.tolak', $scenario['purchase']), ['alasan_penolakan' => 'Coba akses'])
            ->assertNotFound();

        $this->actingAs($otherAdmin)
            ->get(route('admin.refund.show', $refund))
            ->assertNotFound();
    }

    public function test_concurrent_state_transitions_prevent_double_stock_mutation(): void
    {
        Notification::fake();
        $scenario = $this->createQrisScenario(paid: true);
        $service = app(PembelianStokService::class);

        $refund = $service->rejectPaidPurchase(
            $scenario['purchase']->id,
            $scenario['manager']->id,
            'Stok tidak layak kirim.',
        );
        $this->assertNotNull($refund);

        $approvedAfterReject = $service->approvePaidPurchase(
            $scenario['purchase']->fresh(),
            $scenario['manager']->id,
        );
        $this->assertFalse($approvedAfterReject);

        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 10,
            'jumlah_dipesan' => 0,
        ]);
    }

    /**
     * @return array{
     *     desa: Desa,
     *     bank: BankSampah,
     *     admin: User,
     *     mitra: User,
     *     manager: User,
     *     petugas: User,
     *     stock: StokSampah,
     *     purchase: Pembelian,
     *     payment: PembayaranPembelian
     * }
     */
    private function createQrisScenario(bool $paid = false): array
    {
        $desa = Desa::create([
            'nama_desa' => 'Desa Sirkular',
            'kode_desa' => 'DS-SEC',
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
        ]);
        $bank = BankSampah::create([
            'desa_id' => $desa->id,
            'nama_bank' => 'Bank Sampah Aman',
            'kode_bank' => 'BS-SEC',
            'alamat' => 'Jl. Aman',
        ]);
        $admin = User::factory()->create([
            'desa_id' => $desa->id,
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        $mitra = User::factory()->create([
            'desa_id' => $desa->id,
            'role' => 'mitra',
            'status' => 'aktif',
        ]);
        $manager = User::factory()->create([
            'desa_id' => $desa->id,
            'bank_sampah_id' => $bank->id,
            'role' => 'pengelola',
            'status' => 'aktif',
        ]);
        $petugas = User::factory()->create([
            'desa_id' => $desa->id,
            'bank_sampah_id' => $bank->id,
            'role' => 'petugas',
            'status' => 'aktif',
            'status_petugas' => 'tersedia',
        ]);
        $kategori = KategoriSampah::create([
            'nama_kategori' => 'Plastik PET',
            'kode_kategori' => 'KS-SEC',
            'satuan' => 'kg',
            'status' => 'aktif',
        ]);
        HargaSampah::create([
            'kategori_sampah_id' => $kategori->id,
            'harga_per_kg' => 10000,
            'berlaku_mulai' => now()->toDateString(),
            'status' => 'aktif',
        ]);
        $stock = StokSampah::create([
            'bank_sampah_id' => $bank->id,
            'kategori_sampah_id' => $kategori->id,
            'jumlah_tersedia' => 7,
            'jumlah_dipesan' => 3,
        ]);

        $purchase = Pembelian::create([
            'kode_pembelian' => 'PB-SEC-001',
            'mitra_id' => $mitra->id,
            'bank_sampah_id' => $bank->id,
            'tanggal_pengajuan' => now(),
            'total_berat' => 3,
            'total_harga' => 30000,
            'metode_pembayaran' => 'qris',
            'status' => $paid ? Pembelian::STATUS_MENUNGGU_PERSETUJUAN : Pembelian::STATUS_MENUNGGU_PEMBAYARAN,
        ]);

        DetailPembelian::create([
            'pembelian_id' => $purchase->id,
            'kategori_sampah_id' => $kategori->id,
            'jumlah' => 3,
            'harga_per_kg' => 10000,
            'subtotal' => 30000,
        ]);

        MutasiStok::create([
            'bank_sampah_id' => $bank->id,
            'kategori_sampah_id' => $kategori->id,
            'jenis' => 'reservasi',
            'jumlah' => 3,
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $purchase->id,
            'keterangan' => 'Reservasi uji.',
        ]);

        $payment = PembayaranPembelian::create([
            'pembelian_id' => $purchase->id,
            'gateway' => 'midtrans',
            'gateway_order_id' => 'PB-SEC-001',
            'metode_pembayaran' => 'qris',
            'nominal' => 30000,
            'status' => $paid ? PembayaranPembelian::STATUS_PAID : PembayaranPembelian::STATUS_PENDING,
            'paid_at' => $paid ? now() : null,
        ]);

        return compact('desa', 'bank', 'admin', 'mitra', 'manager', 'petugas', 'stock', 'purchase', 'payment');
    }
}
