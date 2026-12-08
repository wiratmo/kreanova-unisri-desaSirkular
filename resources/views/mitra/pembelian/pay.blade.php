@extends('layouts.app')

@section('title', 'Pembayaran & Bukti Transaksi - DESA-SIRKULAR')
@section('page-title', 'Pembayaran Transaksi Pembelian')
@section('page-description', 'Selesaikan pembayaran. Pesanan diteruskan ke Pengelola setelah pembayaran diverifikasi.')

@section('content')
    

    @if (session('info'))
        <div role="alert" class="mb-lg p-md rounded-md border border-primary/30 bg-primary-container text-primary text-body-sm flex items-center gap-sm">
            <i data-lucide="info" class="w-4 h-4 shrink-0"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif

    @php
        $metodeBayar = $pembayaran->metode_pembayaran ?? $pembelian->metode_pembayaran ?? 'qris';
        $menungguVerifikasiTunai = $pembayaran?->gateway === 'manual'
            && in_array($pembayaran?->status, ['pending', 'menunggu_verifikasi'], true)
            && in_array($pembelian->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true);
    @endphp

    @if (($checkoutPayments ?? collect())->isNotEmpty())
        <section class="flex flex-col gap-sm rounded-md border border-outline-variant bg-surface-container p-lg">
            <div>
                <h2 class="font-headline text-title-md text-on-surface">Pembayaran checkout</h2>
                <p class="font-body text-body-sm text-on-surface-variant">Setiap Bank Sampah memiliki transaksi pembayaran sendiri.</p>
            </div>
            @foreach ($checkoutPayments as $checkoutPayment)
                <div class="flex flex-wrap items-center justify-between gap-sm rounded border border-outline-variant bg-surface px-md py-sm">
                    <div>
                        <span class="block font-title text-label-md text-on-surface">{{ $checkoutPayment->bankSampah->nama_bank ?? 'Bank Sampah' }}</span>
                        <span class="font-mono text-mono-sm text-on-surface-variant">{{ $checkoutPayment->kode_pembelian }}</span>
                        <span class="ml-sm font-label text-label-sm text-on-surface-variant">{{ strtoupper($checkoutPayment->pembayaranPembelian?->status ?? $checkoutPayment->status) }}</span>
                    </div>
                    <div class="flex items-center gap-sm">
                        <span class="font-title text-label-md text-primary">Rp{{ number_format($checkoutPayment->total_harga, 0, ',', '.') }}</span>
                        @if ((int) $checkoutPayment->id !== (int) $pembelian->id)
                            <a href="{{ route('mitra.pembelian.pay', $checkoutPayment) }}" class="inline-flex min-h-[44px] items-center rounded border border-primary px-md py-xs font-label text-label-sm text-primary hover:bg-primary-container">
                                Buka pembayaran
                            </a>
                        @else
                            <span class="font-body text-body-sm text-on-surface-variant">Transaksi ini</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-start">
        <!-- Kolom Kiri (7 Kolom): Rincian Tagihan & Bukti yang Sudah Diunggah -->
        <section class="lg:col-span-7 bg-surface-container border border-outline-variant rounded-md shadow-sm overflow-hidden">
            <header class="px-xl py-lg border-b border-outline-variant flex items-center justify-between">
                <div>
                    <span class="font-mono text-mono-sm font-semibold text-primary">{{ $pembelian->kode_pembelian }}</span>
                    <h2 class="font-headline text-title-lg text-on-surface mt-xs">Rincian Pembelian Sampah</h2>
                </div>
                <span class="px-sm py-xs rounded-full {{ in_array($pembayaran?->status, ['paid', 'refunded'], true) ? 'bg-success-container text-on-success-container' : (in_array($pembayaran?->status, ['failed', 'refund_failed'], true) ? 'bg-error-container text-on-error-container' : 'bg-warning-container text-on-warning-container') }} font-label text-label-sm">
                    {{ $pembayaran?->statusLabel() ?? 'MENUNGGU PEMBAYARAN' }}
                </span>
            </header>

            <div class="p-xl flex flex-col gap-md">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-md p-md rounded bg-surface border border-outline-variant text-body-sm">
                    <div>
                        <span class="text-on-surface-variant block">Unit Bank Sampah</span>
                        <strong class="text-on-surface">{{ $pembelian->bankSampah->nama_bank ?? '-' }}</strong>
                    </div>
                    <div>
                        <span class="text-on-surface-variant block">Metode Pembayaran</span>
                        <strong class="uppercase text-primary">{{ $metodeBayar }}</strong>
                    </div>
                    <div>
                        <span class="text-on-surface-variant block">Order ID</span>
                        <span class="font-mono text-mono-sm text-on-surface">{{ $pembayaran->gateway_order_id ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-on-surface-variant block">Status pesanan</span>
                        <strong class="text-on-surface">{{ str_replace('_', ' ', strtoupper($pembelian->status)) }}</strong>
                    </div>
                </div>

                <div class="rounded border border-outline-variant overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface border-b border-outline-variant">
                            <tr>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant">Jenis Sampah</th>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant text-right">Berat</th>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant text-right">Harga/kg</th>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @foreach ($pembelian->detailPembelian as $det)
                                <tr>
                                    <td class="px-md py-sm text-body-sm font-medium text-on-surface">{{ $det->kategoriSampah->nama_kategori ?? '-' }}</td>
                                    <td class="px-md py-sm text-right font-mono text-mono-sm tabular-nums">{{ rtrim(rtrim(number_format($det->jumlah, 2, ',', '.'), '0'), ',') }} kg</td>
                                    <td class="px-md py-sm text-right font-mono text-mono-sm tabular-nums">Rp {{ number_format($det->harga_per_kg, 0, ',', '.') }}</td>
                                    <td class="px-md py-sm text-right font-mono text-mono-sm font-semibold tabular-nums">Rp {{ number_format($det->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-surface border-t border-outline-variant">
                            <tr>
                                <td colspan="3" class="px-md py-md font-label text-label-md text-on-surface">Total Pembayaran</td>
                                <td class="px-md py-md text-right font-headline text-title-lg text-primary tabular-nums">
                                    Rp {{ number_format($pembelian->total_harga, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>
        </section>

        <!-- Kolom Kanan (5 Kolom): Panel Pembayaran & Upload Bukti -->
        <section class="lg:col-span-5 bg-surface-container border border-outline-variant rounded-md p-xl shadow-sm flex flex-col items-center text-center gap-md">
            <div class="w-12 h-12 rounded-full bg-primary-container text-primary flex items-center justify-center">
                <i data-lucide="{{ $metodeBayar === 'tunai' ? 'banknote' : 'qr-code' }}" class="w-6 h-6"></i>
            </div>

            <div>
                <h2 class="font-headline text-title-lg text-on-surface">
                    {{ $metodeBayar === 'tunai' ? 'Pembayaran Tunai' : 'Pembayaran QRIS' }}
                </h2>
                <p class="font-body text-body-sm text-on-surface-variant mt-xs">
                    {{ $metodeBayar === 'tunai'
                        ? 'Serahkan uang tunai kepada Pengelola. Status berubah setelah uang diterima dan diverifikasi.'
                        : 'Scan kode QRIS melalui aplikasi pembayaran Anda. Status pembayaran diverifikasi otomatis oleh payment gateway.' }}
                </p>
            </div>

            <div class="w-full p-lg rounded bg-surface border border-outline-variant">
                <span class="font-label text-label-sm text-on-surface-variant block">Total Tagihan</span>
                <span class="font-headline text-display-md text-primary tabular-nums">
                    Rp {{ number_format($pembelian->total_harga, 0, ',', '.') }}
                </span>
            </div>

            @if ($pembayaran && $pembayaran->status === 'paid')
                <div class="w-full p-md rounded bg-success-container text-on-success-container font-label text-label-md">
                    Pembayaran Lunas pada {{ $pembayaran->paid_at ? \Carbon\Carbon::parse($pembayaran->paid_at)->translatedFormat('d M Y H:i') : '-' }} WIB
                </div>
                <div role="status" class="w-full p-md rounded border border-outline-variant bg-surface text-on-surface text-body-sm">
                    Pesanan menunggu persetujuan Pengelola. Status pembayaran tercatat terpisah dari status pesanan.
                </div>
                <a href="{{ route('mitra.dashboard') }}" class="w-full py-sm px-lg rounded bg-primary text-on-primary font-label text-label-lg">
                    Kembali ke Dashboard
                </a>
            @elseif ($pembayaran?->status === 'refund_pending')
                <div role="status" class="w-full p-md rounded border border-warning/30 bg-warning-container text-on-warning-container text-body-sm text-left space-y-xs">
                    <p class="font-semibold">Pesanan ditolak Pengelola. Pengembalian dana sedang diproses.</p>
                    @if ($pembelian->alasan_penolakan)
                        <p>Alasan penolakan: {{ $pembelian->alasan_penolakan }}</p>
                    @endif
                </div>
            @elseif ($pembayaran?->status === 'refund_failed')
                <div role="status" class="w-full p-md rounded border border-error/30 bg-error-container text-on-error-container text-body-sm text-left space-y-xs">
                    <p class="font-semibold">Pesanan ditolak Pengelola. Pengembalian otomatis gateway gagal dan sedang ditangani manual oleh Admin Desa.</p>
                    @if ($pembelian->alasan_penolakan)
                        <p>Alasan penolakan: {{ $pembelian->alasan_penolakan }}</p>
                    @endif
                </div>
            @elseif ($pembayaran?->status === 'refunded')
                <div role="status" class="w-full p-md rounded bg-success-container text-on-success-container text-body-sm text-left space-y-xs">
                    <p class="font-semibold">Pesanan ditolak dan pengembalian dana telah dikonfirmasi selesai.</p>
                    @if ($pembelian->alasan_penolakan)
                        <p>Alasan penolakan: {{ $pembelian->alasan_penolakan }}</p>
                    @endif
                    @if ($pembelian->refundTerbaru?->referensi_transaksi)
                        <p>Referensi pengembalian: <span class="font-mono">{{ $pembelian->refundTerbaru->referensi_transaksi }}</span></p>
                    @endif
                </div>
            @elseif ($pembayaran?->status === 'failed')
                <div role="alert" class="w-full p-md rounded border border-error/30 bg-error-container text-on-error-container text-body-sm">
                    Pembayaran ditolak atau kedaluwarsa. Cadangan stok sudah dilepas. Silakan buat pesanan baru.
                </div>
                <a href="{{ route('mitra.katalog.index') }}"
                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded bg-primary px-lg py-sm font-label text-label-lg text-on-primary transition-colors hover:bg-primary-hover active:opacity-80 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    Kembali ke Katalog
                </a>
            @elseif ($menungguVerifikasiTunai)
                <div role="status" aria-live="polite" class="w-full p-md rounded bg-warning-container text-on-warning-container text-body-sm">
                    Menunggu Pengelola menerima uang tunai. Pesanan belum diteruskan untuk persetujuan.
                </div>
            @else
                <!-- Langkah 1: Aksi Bayar QRIS atau Info Tunai -->
                @if ($metodeBayar === 'qris')
                    <button type="button" id="btn-pay-qris"
                        class="w-full inline-flex items-center justify-center gap-sm py-md px-lg rounded bg-primary text-on-primary hover:bg-primary-hover font-label text-label-lg">
                        <i data-lucide="scan-line" class="w-5 h-5"></i>
                        <span>1. Tampilkan Kode QRIS Sekarang</span>
                    </button>

                    <form action="{{ route('mitra.pembelian.check-status', $pembelian->id) }}" method="POST" class="w-full">
                        @csrf
                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-xs py-sm px-lg rounded border border-outline-variant bg-surface text-on-surface hover:bg-surface-container-low font-label text-label-md">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            <span>Cek Status Pembayaran Otomatis</span>
                        </button>
                    </form>
                @else
                    <div class="w-full p-md rounded bg-warning-container text-on-warning-container text-body-sm">
                        Silakan lakukan pembayaran tunai kepada pengelola <strong>{{ $pembelian->bankSampah->nama_bank ?? 'Bank Sampah' }}</strong>.
                    </div>
                @endif
            @endif
        </section>
    </div>

    <script>
        function previewBuktiSS(input) {
            const wrapper = document.getElementById('ss-preview-wrapper');
            const img = document.getElementById('ss-preview-img');
            const label = document.getElementById('ss-label-text');

            if (input.files && input.files[0]) {
                label.textContent = input.files[0].name;
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                    wrapper.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>

    @if ($metodeBayar === 'qris' && $pembayaran && $pembayaran->status === 'pending' && $pembayaran->gateway_transaction_id)
        <script src="{{ config('midtrans.snap_js_url', 'https://app.sandbox.midtrans.com/snap/snap.js') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.lucide) lucide.createIcons();

                const snapToken = @json($pembayaran->gateway_transaction_id);
                const btnPay    = document.getElementById('btn-pay-qris');

                function triggerSnap() {
                    if (!window.snap || !snapToken) return;
                    window.snap.pay(snapToken, {
                        onSuccess: function () {
                            document.querySelector('form[action*="check-status"]').submit();
                        },
                        onPending: function () {},
                        onError: function () {
                            alert('Terjadi kesalahan saat memproses pembayaran QRIS.');
                        }
                    });
                }

                btnPay?.addEventListener('click', triggerSnap);
                @if (!$pembelian->bukti_gambar)
                    triggerSnap();
                @endif
            });
        </script>
    @else
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.lucide) lucide.createIcons();
            });
        </script>
    @endif
@endsection
