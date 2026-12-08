@extends('layouts.mitra')

@section('title', 'Detail Pengiriman - DESA-SIRKULAR')
@section('page-title', 'Detail Pengiriman')
@section('page-description', 'Informasi lengkap proses pengiriman pembelian Anda dari unit bank sampah.')

@section('content')
    @php
        $status = $pembelian->status_pengiriman ?? 'menunggu';
        $namaBank = $pembelian->bankSampah->nama_bank_sampah ?? $pembelian->bankSampah->nama_bank ?? '-';
    @endphp

    <!-- Navigasi Kembali -->
    <div class="mb-lg flex flex-wrap items-center justify-between gap-md">
        <a href="{{ route('mitra.pengiriman') }}"
            class="inline-flex items-center gap-xs font-label text-label-md text-on-surface-variant hover:text-primary">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Daftar Pengiriman</span>
        </a>
    </div>

    <!-- Notifikasi Success -->
    @if (session('success'))
        <div role="alert" class="mb-lg p-md rounded-md border border-success/30 bg-success-container text-on-success-container text-body-sm flex items-center gap-sm">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-success shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Notifikasi Error -->
    @if ($errors->any())
        <div role="alert" class="mb-lg p-md rounded-md border border-error/30 bg-error-container text-on-error-container text-body-sm">
            <ul class="list-disc list-inside space-y-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Banner Ringkasan Kode & Status Pengiriman -->
    <section class="bg-surface-container border border-outline-variant rounded-md p-xl shadow-sm mb-lg flex flex-wrap items-center justify-between gap-md">
        <div>
            <span class="font-label text-label-sm text-on-surface-variant block">Kode Pembelian</span>
            <h2 class="font-mono text-title-lg font-semibold text-primary mt-xs">
                {{ $pembelian->kode_pembelian }}
            </h2>
        </div>

        @if ($pembelian->status === 'selesai')
            <span class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-success-container text-on-success-container font-label text-label-md">
                <i data-lucide="package-check" class="w-4 h-4"></i>
                <span>Selesai &amp; Diterima</span>
            </span>
        @elseif ($pembelian->status === 'ditolak')
            <span class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-error-container text-on-error-container font-label text-label-md">
                <i data-lucide="x-circle" class="w-4 h-4"></i>
                <span>Pesanan Ditolak</span>
            </span>
        @elseif ($pembelian->status === 'dibatalkan')
            <span class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-error-container text-on-error-container font-label text-label-md">
                <i data-lucide="ban" class="w-4 h-4"></i>
                <span>Pesanan Dibatalkan</span>
            </span>
        @elseif ($status === 'terkirim')
            <span class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-success-container text-on-success-container font-label text-label-md">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span>Terkirim</span>
            </span>
        @elseif ($status === 'dalam_pengiriman')
            <span class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-primary-container text-primary font-label text-label-md">
                <i data-lucide="truck" class="w-4 h-4"></i>
                <span>Dalam Pengiriman</span>
            </span>
        @else
            <span class="inline-flex items-center gap-xs px-md py-xs rounded-full bg-warning-container text-on-warning-container font-label text-label-md">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span>Menunggu Pengiriman</span>
            </span>
        @endif
    </section>

    @if ($pembelian->status === 'ditolak')
        @php
            $bayarDetail = $pembelian->pembayaranPembelian;
            $refundDetail = $pembelian->refundTerbaru;
        @endphp
        <section role="alert" class="mb-lg rounded-md border border-error/30 bg-error-container p-xl text-on-error-container flex flex-col gap-sm">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h3 class="font-headline text-title-md">Pesanan Ditolak oleh Pengelola</h3>
                @if ($bayarDetail)
                    <span class="px-sm py-xs rounded-full bg-surface text-on-surface font-label text-label-sm">
                        Status Pembayaran: {{ $bayarDetail->statusLabel() }}
                    </span>
                @endif
            </div>
            @if ($pembelian->alasan_penolakan)
                <p class="font-body text-body-sm">
                    <strong>Alasan penolakan:</strong> {{ $pembelian->alasan_penolakan }}
                </p>
            @endif
            @if ($refundDetail)
                <p class="font-body text-body-sm">
                    <strong>Nominal pengembalian:</strong> Rp {{ number_format((float) $refundDetail->nominal, 0, ',', '.') }}
                    @if ($refundDetail->referensi_transaksi)
                        · <strong>Referensi:</strong> <span class="font-mono">{{ $refundDetail->referensi_transaksi }}</span>
                    @endif
                </p>
            @endif
            <div>
                <a href="{{ route('mitra.pembelian.pay', $pembelian->id) }}"
                    class="inline-flex items-center gap-xs px-md py-xs rounded bg-primary text-on-primary font-label text-label-sm hover:bg-primary-hover">
                    Lihat Status Pembayaran &amp; Refund
                </a>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-lg items-start">
        <!-- Kolom Kiri (7 Kolom): Informasi Pengiriman & Detail Barang -->
        <div class="lg:col-span-7 flex flex-col gap-lg">
            <!-- Informasi Pengiriman -->
            <section class="bg-surface-container border border-outline-variant rounded-md shadow-sm overflow-hidden">
                <header class="px-xl py-lg border-b border-outline-variant flex items-center justify-between">
                    <div>
                        <h3 class="font-headline text-title-lg text-on-surface">Informasi Pengiriman</h3>
                        <p class="font-body text-body-sm text-on-surface-variant">Data unit bank sampah, petugas pengantar, dan jadwal kirim.</p>
                    </div>
                    <div class="w-10 h-10 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="truck" class="w-5 h-5"></i>
                    </div>
                </header>

                <div class="p-xl flex flex-col gap-md">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-md p-md rounded bg-surface border border-outline-variant text-body-sm">
                        <div>
                            <span class="font-label text-label-sm text-on-surface-variant block">Bank Sampah</span>
                            <strong class="text-on-surface">{{ $namaBank }}</strong>
                        </div>
                        <div>
                            <span class="font-label text-label-sm text-on-surface-variant block">Nama Petugas</span>
                            <strong class="text-on-surface">{{ $pembelian->petugas->name ?? 'Belum ditugaskan' }}</strong>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="font-label text-label-sm text-on-surface-variant block">Jadwal Pengiriman</span>
                            <strong class="text-on-surface tabular-nums">
                                {{ $pembelian->jadwal_pengiriman
                                    ? \Carbon\Carbon::parse($pembelian->jadwal_pengiriman)->translatedFormat('d F Y, H:i') . ' WIB'
                                    : '-' }}
                            </strong>
                        </div>
                    </div>

                    <div class="p-md rounded bg-surface border border-outline-variant">
                        <span class="font-label text-label-sm text-on-surface-variant block mb-xs">Catatan Pengiriman</span>
                        <p class="font-body text-body-sm text-on-surface">
                            {{ $pembelian->catatan_pengiriman ?: 'Tidak ada catatan.' }}
                        </p>
                    </div>

                    <x-route-map
                        id="delivery-route-map"
                        title="Rute Bank Sampah ke Mitra"
                        description="Lihat jarak dari lokasi asal barang ke alamat usaha Anda."
                        origin-label="Bank Sampah"
                        destination-label="Lokasi Mitra"
                        :origin-latitude="$pembelian->bankSampah?->latitude"
                        :origin-longitude="$pembelian->bankSampah?->longitude"
                        :destination-latitude="$pembelian->mitra?->Mitra?->latitude"
                        :destination-longitude="$pembelian->mitra?->Mitra?->longitude"
                    />
                </div>
            </section>

    @if ($pembelian->status === 'ditolak')
        @php
            $bayarDetail = $pembelian->pembayaranPembelian;
            $refundDetail = $pembelian->refundTerbaru;
        @endphp
        <section role="alert" class="mb-lg rounded-md border border-error/30 bg-error-container p-xl text-on-error-container flex flex-col gap-sm">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h3 class="font-headline text-title-md">Pesanan Ditolak oleh Pengelola</h3>
                @if ($bayarDetail)
                    <span class="px-sm py-xs rounded-full bg-surface text-on-surface font-label text-label-sm">
                        Status Pembayaran: {{ $bayarDetail->statusLabel() }}
                    </span>
                @endif
            </div>
            @if ($pembelian->alasan_penolakan)
                <p class="font-body text-body-sm">
                    <strong>Alasan penolakan:</strong> {{ $pembelian->alasan_penolakan }}
                </p>
            @endif
            @if ($refundDetail)
                <p class="font-body text-body-sm">
                    <strong>Nominal pengembalian:</strong> Rp {{ number_format((float) $refundDetail->nominal, 0, ',', '.') }}
                    @if ($refundDetail->referensi_transaksi)
                        · <strong>Referensi:</strong> <span class="font-mono">{{ $refundDetail->referensi_transaksi }}</span>
                    @endif
                </p>
            @endif
            <div>
                <a href="{{ route('mitra.pembelian.pay', $pembelian->id) }}"
                    class="inline-flex items-center gap-xs px-md py-xs rounded bg-primary text-on-primary font-label text-label-sm hover:bg-primary-hover">
                    Lihat Status Pembayaran &amp; Refund
                </a>
            </div>
        </section>
    @endif

            <!-- Detail Barang Pembelian -->
            <section class="bg-surface-container border border-outline-variant rounded-md shadow-sm overflow-hidden">
                <header class="px-xl py-lg border-b border-outline-variant">
                    <h3 class="font-headline text-title-lg text-on-surface">Detail Barang Pembelian</h3>
                    <p class="font-body text-body-sm text-on-surface-variant">Rincian jenis dan berat sampah yang dikirimkan.</p>
                </header>

                <div class="p-xl flex flex-col gap-md">
                    <div class="rounded border border-outline-variant overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-surface border-b border-outline-variant">
                                <tr>
                                    <th class="px-md py-sm font-label text-label-sm text-on-surface-variant">Jenis Sampah</th>
                                    <th class="px-md py-sm font-label text-label-sm text-on-surface-variant text-right">Berat</th>
                                    <th class="px-md py-sm font-label text-label-sm text-on-surface-variant text-right">Harga/Kg</th>
                                    <th class="px-md py-sm font-label text-label-sm text-on-surface-variant text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant bg-surface-container text-body-sm">
                                @forelse ($pembelian->detailPembelian as $detail)
                                    <tr>
                                        <td class="px-md py-sm font-medium text-on-surface">
                                            {{ $detail->kategoriSampah->nama_kategori ?? '-' }}
                                        </td>
                                        <td class="px-md py-sm text-right font-mono text-mono-sm tabular-nums">
                                            {{ rtrim(rtrim(number_format((float) $detail->jumlah, 2, ',', '.'), '0'), ',') }} kg
                                        </td>
                                        <td class="px-md py-sm text-right font-mono text-mono-sm tabular-nums">
                                            Rp {{ number_format((float) $detail->harga_per_kg, 0, ',', '.') }}
                                        </td>
                                        <td class="px-md py-sm text-right font-mono text-mono-sm font-semibold tabular-nums">
                                            Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-md py-lg text-center text-on-surface-variant">
                                            Tidak ada detail barang.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-surface border-t border-outline-variant">
                                <tr>
                                    <td colspan="3" class="px-md py-md font-label text-label-md text-on-surface">
                                        Total Pembelian
                                    </td>
                                    <td class="px-md py-md text-right font-headline text-title-lg text-primary tabular-nums">
                                        Rp {{ number_format((float) $pembelian->total_harga, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>

    @if ($pembelian->status === 'ditolak')
        @php
            $bayarDetail = $pembelian->pembayaranPembelian;
            $refundDetail = $pembelian->refundTerbaru;
        @endphp
        <section role="alert" class="mb-lg rounded-md border border-error/30 bg-error-container p-xl text-on-error-container flex flex-col gap-sm">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h3 class="font-headline text-title-md">Pesanan Ditolak oleh Pengelola</h3>
                @if ($bayarDetail)
                    <span class="px-sm py-xs rounded-full bg-surface text-on-surface font-label text-label-sm">
                        Status Pembayaran: {{ $bayarDetail->statusLabel() }}
                    </span>
                @endif
            </div>
            @if ($pembelian->alasan_penolakan)
                <p class="font-body text-body-sm">
                    <strong>Alasan penolakan:</strong> {{ $pembelian->alasan_penolakan }}
                </p>
            @endif
            @if ($refundDetail)
                <p class="font-body text-body-sm">
                    <strong>Nominal pengembalian:</strong> Rp {{ number_format((float) $refundDetail->nominal, 0, ',', '.') }}
                    @if ($refundDetail->referensi_transaksi)
                        · <strong>Referensi:</strong> <span class="font-mono">{{ $refundDetail->referensi_transaksi }}</span>
                    @endif
                </p>
            @endif
            <div>
                <a href="{{ route('mitra.pembelian.pay', $pembelian->id) }}"
                    class="inline-flex items-center gap-xs px-md py-xs rounded bg-primary text-on-primary font-label text-label-sm hover:bg-primary-hover">
                    Lihat Status Pembayaran &amp; Refund
                </a>
            </div>
        </section>
    @endif
        </div>

        <!-- Kolom Kanan (5 Kolom): Foto Bukti Pengiriman & Konfirmasi Penerimaan -->
        <div class="lg:col-span-5 flex flex-col gap-lg">
            <!-- Foto Bukti Pengiriman -->
            <section class="bg-surface-container border border-outline-variant rounded-md shadow-sm overflow-hidden">
                <header class="px-xl py-lg border-b border-outline-variant flex items-center justify-between">
                    <div>
                        <h3 class="font-headline text-title-lg text-on-surface">Foto Bukti Pengiriman</h3>
                        <p class="font-body text-body-sm text-on-surface-variant">Dokumentasi penyerahan barang oleh petugas.</p>
                    </div>
                    <div class="w-10 h-10 rounded bg-primary-container text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="image" class="w-5 h-5"></i>
                    </div>
                </header>

                <div class="p-xl flex flex-col gap-sm">
                    @if ($pembelian->foto_bukti_pengiriman)
                        <a href="{{ asset('storage/' . $pembelian->foto_bukti_pengiriman) }}"
                            target="_blank" rel="noopener"
                            class="block rounded border border-outline-variant overflow-hidden bg-surface">
                            <img src="{{ asset('storage/' . $pembelian->foto_bukti_pengiriman) }}"
                                alt="Bukti Pengiriman {{ $pembelian->kode_pembelian }}"
                                class="w-full max-h-80 object-contain">
                        </a>

                        <a href="{{ asset('storage/' . $pembelian->foto_bukti_pengiriman) }}"
                            target="_blank" rel="noopener"
                            class="inline-flex items-center justify-center gap-xs font-label text-label-sm text-primary hover:underline mt-xs">
                            <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                            <span>Klik foto untuk melihat ukuran penuh</span>
                        </a>
                    @else
                        <div class="p-xl rounded border border-dashed border-outline-variant bg-surface flex flex-col items-center justify-center text-center gap-xs min-h-[200px]">
                            <i data-lucide="image-off" class="w-8 h-8 text-on-surface-variant/60"></i>
                            <span class="font-label text-label-md text-on-surface">Foto bukti belum tersedia</span>
                            <p class="font-body text-body-sm text-on-surface-variant">
                                Foto bukti pengiriman akan muncul di sini setelah petugas mengunggah dokumentasi.
                            </p>
                        </div>
                    @endif
                </div>
            </section>

    @if ($pembelian->status === 'ditolak')
        @php
            $bayarDetail = $pembelian->pembayaranPembelian;
            $refundDetail = $pembelian->refundTerbaru;
        @endphp
        <section role="alert" class="mb-lg rounded-md border border-error/30 bg-error-container p-xl text-on-error-container flex flex-col gap-sm">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h3 class="font-headline text-title-md">Pesanan Ditolak oleh Pengelola</h3>
                @if ($bayarDetail)
                    <span class="px-sm py-xs rounded-full bg-surface text-on-surface font-label text-label-sm">
                        Status Pembayaran: {{ $bayarDetail->statusLabel() }}
                    </span>
                @endif
            </div>
            @if ($pembelian->alasan_penolakan)
                <p class="font-body text-body-sm">
                    <strong>Alasan penolakan:</strong> {{ $pembelian->alasan_penolakan }}
                </p>
            @endif
            @if ($refundDetail)
                <p class="font-body text-body-sm">
                    <strong>Nominal pengembalian:</strong> Rp {{ number_format((float) $refundDetail->nominal, 0, ',', '.') }}
                    @if ($refundDetail->referensi_transaksi)
                        · <strong>Referensi:</strong> <span class="font-mono">{{ $refundDetail->referensi_transaksi }}</span>
                    @endif
                </p>
            @endif
            <div>
                <a href="{{ route('mitra.pembelian.pay', $pembelian->id) }}"
                    class="inline-flex items-center gap-xs px-md py-xs rounded bg-primary text-on-primary font-label text-label-sm hover:bg-primary-hover">
                    Lihat Status Pembayaran &amp; Refund
                </a>
            </div>
        </section>
    @endif

            <!-- Konfirmasi Penerimaan -->
            <section class="bg-surface-container border border-outline-variant rounded-md p-xl shadow-sm flex flex-col gap-md">
                <h3 class="font-headline text-title-lg text-on-surface">Konfirmasi Penerimaan</h3>

                @if ($pembelian->status === 'selesai')
                    <div class="p-md rounded border border-success/30 bg-success-container text-on-success-container text-body-sm flex items-center gap-sm">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-success shrink-0"></i>
                        <span class="font-medium">Barang telah dikonfirmasi diterima.</span>
                    </div>
                @elseif (
                    $pembelian->status_pengiriman === 'terkirim'
                    && $pembelian->foto_bukti_pengiriman
                )
                    <div class="p-md rounded border border-primary/30 bg-primary-container text-primary text-body-sm flex items-start gap-sm">
                        <i data-lucide="info" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <span>
                            Petugas telah menyelesaikan pengiriman. Silakan periksa barang sebelum melakukan konfirmasi.
                        </span>
                    </div>

                    <form id="form-konfirmasi-terima" action="{{ route('mitra.pengiriman.konfirmasi', $pembelian->id) }}"
                        method="POST">
                        @csrf

                        <button type="button"
                            onclick="document.getElementById('modal-konfirmasi-terima').showModal()"
                            class="w-full inline-flex items-center justify-center gap-sm py-md px-lg rounded bg-success text-on-success hover:opacity-95 font-label text-label-lg cursor-pointer transition">
                            <i data-lucide="check-circle" class="w-5 h-5"></i>
                            <span>Konfirmasi Barang Diterima</span>
                        </button>
                    </form>
                @else
                    <div class="p-md rounded border border-warning/30 bg-warning-container text-on-warning-container text-body-sm flex items-start gap-sm">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <span>
                            Barang belum dinyatakan terkirim oleh Petugas atau foto bukti pengiriman belum tersedia.
                        </span>
                    </div>
                @endif
            </section>

    @if ($pembelian->status === 'ditolak')
        @php
            $bayarDetail = $pembelian->pembayaranPembelian;
            $refundDetail = $pembelian->refundTerbaru;
        @endphp
        <section role="alert" class="mb-lg rounded-md border border-error/30 bg-error-container p-xl text-on-error-container flex flex-col gap-sm">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h3 class="font-headline text-title-md">Pesanan Ditolak oleh Pengelola</h3>
                @if ($bayarDetail)
                    <span class="px-sm py-xs rounded-full bg-surface text-on-surface font-label text-label-sm">
                        Status Pembayaran: {{ $bayarDetail->statusLabel() }}
                    </span>
                @endif
            </div>
            @if ($pembelian->alasan_penolakan)
                <p class="font-body text-body-sm">
                    <strong>Alasan penolakan:</strong> {{ $pembelian->alasan_penolakan }}
                </p>
            @endif
            @if ($refundDetail)
                <p class="font-body text-body-sm">
                    <strong>Nominal pengembalian:</strong> Rp {{ number_format((float) $refundDetail->nominal, 0, ',', '.') }}
                    @if ($refundDetail->referensi_transaksi)
                        · <strong>Referensi:</strong> <span class="font-mono">{{ $refundDetail->referensi_transaksi }}</span>
                    @endif
                </p>
            @endif
            <div>
                <a href="{{ route('mitra.pembelian.pay', $pembelian->id) }}"
                    class="inline-flex items-center gap-xs px-md py-xs rounded bg-primary text-on-primary font-label text-label-sm hover:bg-primary-hover">
                    Lihat Status Pembayaran &amp; Refund
                </a>
            </div>
        </section>
    @endif
        </div>
    </div>

    {{-- Modal Konfirmasi Penerimaan Barang --}}
    <dialog id="modal-konfirmasi-terima" role="alertdialog" aria-labelledby="modal-konfirmasi-terima-title"
        aria-describedby="modal-konfirmasi-terima-desc"
        class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-outline-variant bg-surface-container p-0 text-on-surface shadow-xl backdrop:bg-primary-deep/40">
        <div class="p-xl">
            <div class="flex items-start gap-md">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-success-container text-on-success-container" aria-hidden="true">
                    <i data-lucide="package-check" class="w-5 h-5"></i>
                </span>

                <div class="min-w-0 flex-1">
                    <h2 id="modal-konfirmasi-terima-title" class="font-headline text-lg font-bold text-on-surface">
                        Konfirmasi Barang Diterima?
                    </h2>
                    <p id="modal-konfirmasi-terima-desc" class="mt-xs font-body text-sm text-on-surface-variant">
                        Pastikan barang dari {{ $namaBank }} sudah benar-benar Anda terima. Status pesanan akan berubah menjadi selesai dan tidak dapat dibatalkan.
                    </p>
                </div>

                <button type="button" onclick="document.getElementById('modal-konfirmasi-terima').close()"
                    aria-label="Tutup dialog"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-on-surface-variant hover:bg-surface">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="mt-xl flex flex-col-reverse gap-sm sm:flex-row sm:justify-end">
                <button type="button" onclick="document.getElementById('modal-konfirmasi-terima').close()"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-outline-variant bg-surface-container px-lg py-sm font-body text-sm font-semibold text-on-surface hover:bg-surface">
                    Batal
                </button>
                <button type="submit" form="form-konfirmasi-terima"
                    class="inline-flex min-h-11 items-center justify-center gap-sm rounded-lg bg-success px-lg py-sm font-body text-sm font-semibold text-on-success hover:opacity-90">
                    <i data-lucide="check-circle" class="w-4 h-4" aria-hidden="true"></i>
                    Ya, Konfirmasi
                </button>
            </div>
        </div>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
@endsection