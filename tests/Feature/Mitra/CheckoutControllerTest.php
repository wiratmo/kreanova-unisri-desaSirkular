<?php

namespace Tests\Feature\Mitra;

use App\Models\BankSampah;
use App\Models\Desa;
use App\Models\DetailPembelian;
use App\Models\HargaSampah;
use App\Models\KategoriSampah;
use App\Models\Pembelian;
use App\Models\StokSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CheckoutControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_checkout_shows_items_grouped_by_bank_with_server_totals(): void
    {
        $scenario = $this->createStockScenario();
        $this->actingAs($scenario['mitra']);
        $this->addToCart($scenario['stock'], '2.00');
        $this->addToCart($scenario['other_stock'], '3.00');

        $response = $this->get(route('mitra.checkout.index'))
            ->assertOk()
            ->assertSee('Bank Sampah Uji')
            ->assertSee('Bank Sampah Uji Dua')
            ->assertSee('Informasi Mitra')
            ->assertSee('Produk dikelompokkan menurut Bank Sampah.')
            ->assertSee('Rp200')
            ->assertSee('Rp300');

        $this->assertSame(2, substr_count($response->getContent(), '1 transaksi'));
        $this->assertNotEmpty($response->viewData('checkoutKey'));
    }

    public function test_checkout_creates_one_purchase_per_bank_using_current_database_prices(): void
    {
        $scenario = $this->createStockScenario();
        $this->actingAs($scenario['mitra']);
        $this->addToCart($scenario['stock'], '2.00');
        $this->addToCart($scenario['other_stock'], '3.00');

        $checkoutResponse = $this->get(route('mitra.checkout.index'))->assertOk();
        $checkoutKey = (string) $checkoutResponse->viewData('checkoutKey');
        $this->assertNotEmpty($checkoutKey);
        $scenario['price']->update(['harga_per_kg' => 150]);

        $this->from(route('mitra.checkout.index'))
            ->post(route('mitra.checkout.store'), ['checkout_key' => $checkoutKey])
            ->assertRedirect(route('mitra.checkout.payment'));

        $this->post(route('mitra.checkout.payment.store'), [
            'checkout_key' => $checkoutKey,
            'metode_pembayaran' => 'tunai',
        ])->assertRedirect();

        $this->assertDatabaseCount('pembelian', 2);
        $this->assertDatabaseCount('detail_pembelian', 2);
        $this->assertDatabaseCount('pembayaran_pembelian', 2);

        $firstPurchase = Pembelian::query()->where('bank_sampah_id', $scenario['bank']->id)->firstOrFail();
        $secondPurchase = Pembelian::query()->where('bank_sampah_id', $scenario['other_bank']->id)->firstOrFail();

        $this->assertNotSame($firstPurchase->kode_pembelian, $secondPurchase->kode_pembelian);
        $this->assertSame((int) $scenario['mitra']->id, (int) $firstPurchase->mitra_id);
        $this->assertSame((int) $scenario['mitra']->id, (int) $secondPurchase->mitra_id);
        $this->assertSame('menunggu_pembayaran', $firstPurchase->status);
        $this->assertSame('tunai', $firstPurchase->metode_pembayaran);
        $this->assertSame('2.00', $firstPurchase->total_berat);
        $this->assertSame('300.00', $firstPurchase->total_harga);
        $this->assertSame('3.00', $secondPurchase->total_berat);
        $this->assertSame('450.00', $secondPurchase->total_harga);
        $this->assertSame('2.00', $firstPurchase->detailPembelian->sole()->jumlah);
        $this->assertSame('150.00', $firstPurchase->detailPembelian->sole()->harga_per_kg);
        $this->assertSame('450.00', $secondPurchase->detailPembelian->sole()->subtotal);

        $this->assertDatabaseHas('pembayaran_pembelian', [
            'pembelian_id' => $firstPurchase->id,
            'gateway' => 'manual',
            'metode_pembayaran' => 'tunai',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 8,
            'jumlah_dipesan' => 2,
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['other_stock']->id,
            'jumlah_tersedia' => 7,
            'jumlah_dipesan' => 3,
        ]);

        $this->getJson(route('mitra.cart.index'))
            ->assertOk()
            ->assertJsonPath('item_count', 0);
    }

    public function test_checkout_rejects_quantity_above_stock_after_other_pending_orders(): void
    {
        $scenario = $this->createStockScenario();
        $this->actingAs($scenario['mitra']);
        $this->addToCart($scenario['stock'], '2.00');
        $this->addToCart($scenario['other_stock'], '5.00');

        $existingPurchase = Pembelian::create([
            'kode_pembelian' => 'PB-PENDING-TEST-001',
            'mitra_id' => $scenario['mitra']->id,
            'bank_sampah_id' => $scenario['other_bank']->id,
            'tanggal_pengajuan' => now(),
            'total_berat' => 6,
            'total_harga' => 600,
            'metode_pembayaran' => 'belum_dipilih',
            'status' => 'menunggu',
        ]);
        DetailPembelian::create([
            'pembelian_id' => $existingPurchase->id,
            'kategori_sampah_id' => $scenario['category']->id,
            'jumlah' => 6,
            'harga_per_kg' => 100,
            'subtotal' => 600,
        ]);

        $checkoutResponse = $this->get(route('mitra.checkout.index'))
            ->assertOk()
            ->assertSee('Stok yang dapat diajukan saat ini 4,00 kg.');
        $checkoutKey = (string) $checkoutResponse->viewData('checkoutKey');
        $this->assertNotEmpty($checkoutKey);

        $this->from(route('mitra.checkout.index'))
            ->post(route('mitra.checkout.store'), ['checkout_key' => $checkoutKey])
            ->assertRedirect(route('mitra.checkout.payment'));

        $this->from(route('mitra.checkout.payment'))
            ->post(route('mitra.checkout.payment.store'), [
                'checkout_key' => $checkoutKey,
                'metode_pembayaran' => 'tunai',
            ])
            ->assertRedirect(route('mitra.checkout.payment'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pembelian', 1);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['stock']->id,
            'jumlah_tersedia' => 10,
            'jumlah_dipesan' => 0,
        ]);
        $this->assertDatabaseHas('stok_sampah', [
            'id' => $scenario['other_stock']->id,
            'jumlah_tersedia' => 10,
            'jumlah_dipesan' => 0,
        ]);
    }

    public function test_cart_changes_invalidate_an_open_checkout_key(): void
    {
        $scenario = $this->createStockScenario();
        $this->actingAs($scenario['mitra']);
        $this->addToCart($scenario['stock'], '2.00');

        $checkoutResponse = $this->get(route('mitra.checkout.index'))->assertOk();
        $checkoutKey = (string) $checkoutResponse->viewData('checkoutKey');
        $this->addToCart($scenario['other_stock'], '1.00');

        $this->from(route('mitra.checkout.index'))
            ->post(route('mitra.checkout.store'), ['checkout_key' => $checkoutKey])
            ->assertRedirect(route('mitra.checkout.index'))
            ->assertSessionHasErrors('checkout_key');

        $this->assertDatabaseCount('pembelian', 0);
    }

    public function test_dashboard_displays_stock_after_pending_purchase_quantities_are_reserved(): void
    {
        $scenario = $this->createStockScenario();
        $purchase = Pembelian::create([
            'kode_pembelian' => 'PB-DASH-PENDING-001',
            'mitra_id' => $scenario['mitra']->id,
            'bank_sampah_id' => $scenario['bank']->id,
            'tanggal_pengajuan' => now(),
            'total_berat' => 6,
            'total_harga' => 600,
            'metode_pembayaran' => 'belum_dipilih',
            'status' => 'menunggu',
        ]);
        DetailPembelian::create([
            'pembelian_id' => $purchase->id,
            'kategori_sampah_id' => $scenario['category']->id,
            'jumlah' => 6,
            'harga_per_kg' => 100,
            'subtotal' => 600,
        ]);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.dashboard'))
            ->assertOk()
            ->assertSee('Stok 4,0 kg');

        $this->get(route('mitra.katalog.index'))
            ->assertOk()
            ->assertSee('Stok 4 kg');
    }

    public function test_repeated_checkout_submission_does_not_create_duplicate_purchases(): void
    {
        $scenario = $this->createStockScenario();
        $this->actingAs($scenario['mitra']);
        $this->addToCart($scenario['stock'], '2.00');
        $checkoutResponse = $this->get(route('mitra.checkout.index'))->assertOk();
        $checkoutKey = (string) $checkoutResponse->viewData('checkoutKey');
        $this->assertNotEmpty($checkoutKey);

        $this->post(route('mitra.checkout.store'), ['checkout_key' => $checkoutKey])
            ->assertRedirect(route('mitra.checkout.payment'));

        $this->post(route('mitra.checkout.payment.store'), [
            'checkout_key' => $checkoutKey,
            'metode_pembayaran' => 'tunai',
        ])->assertRedirect();

        $this->assertDatabaseCount('pembelian', 1);
        $this->assertDatabaseCount('detail_pembelian', 1);

        $this->withSession([
            'mitra_cart.'.$scenario['mitra']->id => [
                (string) $scenario['stock']->id => [
                    'stock_id' => (int) $scenario['stock']->id,
                    'bank_sampah_id' => (int) $scenario['bank']->id,
                    'quantity' => '2.00',
                ],
            ],
            'mitra_checkout_key.'.$scenario['mitra']->id => $checkoutKey,
            'mitra_checkout_pending_key.'.$scenario['mitra']->id => $checkoutKey,
        ])
            ->from(route('mitra.checkout.payment'))
            ->post(route('mitra.checkout.payment.store'), [
                'checkout_key' => $checkoutKey,
                'metode_pembayaran' => 'tunai',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('pembelian', 1);
        $this->assertDatabaseCount('detail_pembelian', 1);
    }

    public function test_guest_is_redirected_to_login_for_checkout(): void
    {
        $this->get(route('mitra.checkout.index'))
            ->assertRedirect(route('login'));
    }

    public function test_non_mitra_cannot_view_checkout(): void
    {
        $scenario = $this->createStockScenario();
        $scenario['mitra']->update(['role' => 'masyarakat']);

        $this->actingAs($scenario['mitra'])
            ->get(route('mitra.checkout.index'))
            ->assertForbidden();
    }

    /**
     * @return array{
     *     desa: Desa,
     *     bank: BankSampah,
     *     other_bank: BankSampah,
     *     mitra: User,
     *     category: KategoriSampah,
     *     price: HargaSampah,
     *     stock: StokSampah,
     *     other_stock: StokSampah
     * }
     */
    private function createStockScenario(): array
    {
        $desa = Desa::create([
            'nama_desa' => 'Desa Uji Checkout',
            'kode_desa' => 'DS-CHK',
            'kecamatan' => 'Kecamatan Uji',
            'kabupaten' => 'Kabupaten Uji',
            'provinsi' => 'Provinsi Uji',
        ]);
        $bank = BankSampah::create([
            'desa_id' => $desa->id,
            'nama_bank' => 'Bank Sampah Uji',
            'kode_bank' => 'BS-CHK-001',
            'alamat' => 'Alamat Uji',
        ]);
        $otherBank = BankSampah::create([
            'desa_id' => $desa->id,
            'nama_bank' => 'Bank Sampah Uji Dua',
            'kode_bank' => 'BS-CHK-002',
            'alamat' => 'Alamat Uji',
        ]);
        $mitra = User::factory()->create([
            'desa_id' => $desa->id,
            'bank_sampah_id' => $bank->id,
            'role' => 'mitra',
            'status' => 'aktif',
        ]);
        $category = KategoriSampah::create([
            'nama_kategori' => 'Plastik Checkout',
            'kode_kategori' => 'KS-CHK',
            'satuan' => 'kg',
            'status' => 'aktif',
        ]);
        $price = HargaSampah::create([
            'kategori_sampah_id' => $category->id,
            'harga_per_kg' => 100,
            'berlaku_mulai' => now()->toDateString(),
            'status' => 'aktif',
        ]);
        $stock = StokSampah::create([
            'bank_sampah_id' => $bank->id,
            'kategori_sampah_id' => $category->id,
            'jumlah_tersedia' => 10,
            'jumlah_dipesan' => 0,
        ]);
        $otherStock = StokSampah::create([
            'bank_sampah_id' => $otherBank->id,
            'kategori_sampah_id' => $category->id,
            'jumlah_tersedia' => 10,
            'jumlah_dipesan' => 0,
        ]);

        return [
            'desa' => $desa,
            'bank' => $bank,
            'other_bank' => $otherBank,
            'mitra' => $mitra,
            'category' => $category,
            'price' => $price,
            'stock' => $stock,
            'other_stock' => $otherStock,
        ];
    }

    private function addToCart(StokSampah $stock, string $quantity): void
    {
        $this->postJson(route('mitra.cart.items.store'), [
            'stock_id' => $stock->id,
            'quantity' => $quantity,
        ])->assertOk();
    }
}
