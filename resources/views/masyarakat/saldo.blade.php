@extends('layouts.app')

@section('title', 'Saldo & Penarikan - DESA-SIRKULAR')
@section('page-title', 'Saldo & Penarikan')

@section('content')
    @php
        $statusPenarikan = [
            'menunggu' => ['Menunggu pemeriksaan', 'bg-warning-container text-on-warning-container'],
            'disetujui' => ['Disetujui, menunggu pembayaran', 'bg-primary-container border border-outline-variant text-primary'],
            'ditolak' => ['Ditolak', 'bg-error-container text-on-error-container'],
            'selesai' => ['Selesai dibayar', 'bg-success-container text-on-success-container'],
        ];
    @endphp

   
   

    {{-- 1. RINGKASAN SALDO & STATISTIK --}}
    <section aria-label="Ringkasan saldo tabungan" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-lg items-stretch">
        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Saldo Tersedia</span>
                    <h2 class="font-headline text-display-md text-primary tabular-nums mt-xs">
                        Rp {{ number_format((float) $saldo->saldo_tersedia, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-success-container border border-success/30 text-success flex items-center justify-center shrink-0">
                    <i data-lucide="wallet" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-primary">Siap diajukan pencairan</p>
        </article>

        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Saldo Ditahan</span>
                    <h2 class="font-headline text-display-md text-on-surface tabular-nums mt-xs">
                        Rp {{ number_format((float) $saldo->saldo_ditahan, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-warning-container border border-warning/30 text-on-warning-container flex items-center justify-center shrink-0">
                    <i data-lucide="clock" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Sedang dalam proses penarikan</p>
        </article>

        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Total Setoran</span>
                    <h2 class="font-headline text-display-md text-on-surface tabular-nums mt-xs">
                        Rp {{ number_format((float) $totalMasuk, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-primary-container border border-outline-variant text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="arrow-down-left" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Akumulasi nilai setoran masuk</p>
        </article>

        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Penarikan Selesai</span>
                    <h2 class="font-headline text-display-md text-on-surface tabular-nums mt-xs">
                        Rp {{ number_format((float) $totalPenarikan, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-accent-container border border-outline-variant text-on-accent-container flex items-center justify-center shrink-0">
                    <i data-lucide="banknote" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Dana sudah diterima</p>
        </article>
    </section>

    {{-- 2. FORM AJUKAN PENARIKAN & PENGATURAN QRIS --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-lg items-stretch">
        <section aria-labelledby="heading-ajukan-penarikan"
            class="rounded-2xl bg-surface-container border border-outline-variant p-xl sm:p-2xl flex flex-col justify-between gap-lg">
            <div>
                <header class="pb-md border-b border-outline-variant">
                    <h2 id="heading-ajukan-penarikan" class="font-headline text-headline-md text-on-surface">
                        Ajukan Penarikan
                    </h2>
                    <p class="mt-xs font-body text-body-sm text-on-surface-variant">
                        Pengelola memeriksa pengajuan. Saldo ditahan selama proses dan dikembalikan jika pengajuan ditolak.
                    </p>
                </header>

                <form id="form-penarikan" action="{{ route('masyarakat.saldo.penarikan.store') }}" method="POST" class="mt-lg flex flex-col gap-md">
                    @csrf

                    <div class="flex flex-col gap-xs">
                        <label for="nominal-penarikan" class="font-title text-label-md text-on-surface">
                            Nominal Penarikan (Rp) <span class="text-error" aria-hidden="true">*</span>
                        </label>
                        <input id="nominal-penarikan" name="nominal" type="number" min="1" step="1"
                            value="{{ old('nominal') }}" required inputmode="numeric" placeholder="Contoh: 25000"
                            class="min-h-[44px] rounded-lg border border-outline-variant bg-surface px-md py-sm font-mono text-body-sm text-on-surface tabular-nums focus:outline-none focus:border-primary">
                    </div>

                    <div class="flex flex-col gap-xs">
                        <label for="metode-penerimaan" class="font-title text-label-md text-on-surface">
                            Metode Penerimaan <span class="text-error" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <select id="metode-penerimaan" name="metode_penerimaan" required
                                class="appearance-none w-full min-h-[44px] rounded-lg border border-outline-variant bg-surface px-md py-sm pr-10 font-body text-body-sm text-on-surface focus:outline-none focus:border-primary cursor-pointer">
                                <option value="qris" @selected(old('metode_penerimaan', $qrisPenerimaan ? 'qris' : 'tunai') === 'qris')>
                                    QRIS penerimaan
                                </option>
                                <option value="tunai" @selected(old('metode_penerimaan', $qrisPenerimaan ? 'qris' : 'tunai') === 'tunai')>
                                    Tunai melalui Pengelola desa
                                </option>
                            </select>
                            <i data-lucide="chevron-down" aria-hidden="true" class="w-4 h-4 text-on-surface-variant absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        </div>
                    </div>

                    <div class="rounded-xl border border-outline-variant bg-surface p-md font-body text-body-sm text-on-surface-variant">
                        @if ($qrisPenerimaan)
                            Pengajuan QRIS memakai gambar penerimaan yang tersimpan. QRIS yang sudah dipakai pengajuan lama tidak berubah jika Anda memperbarui gambar.
                        @else
                            Belum ada QRIS tersimpan. Simpan gambar QRIS penerimaan terlebih dahulu, atau pilih tunai.
                        @endif
                    </div>

                    <button type="submit"
                        class="mt-xs min-h-[44px] inline-flex items-center justify-center gap-xs rounded-lg border border-primary bg-primary px-lg py-sm font-title text-label-md text-on-primary hover:bg-primary-hover active:scale-[0.99] transition-all cursor-pointer">
                        <i data-lucide="send" aria-hidden="true" class="w-4 h-4"></i>
                        <span>Kirim Pengajuan</span>
                    </button>
                </form>
            </div>
        </section>

        <section aria-labelledby="heading-qris-penerimaan"
            class="rounded-2xl bg-surface-container border border-outline-variant p-xl sm:p-2xl flex flex-col justify-between gap-lg">
            <div>
                <header class="pb-md border-b border-outline-variant">
                    <h2 id="heading-qris-penerimaan" class="font-headline text-headline-md text-on-surface">
                        QRIS Penerimaan
                    </h2>
                    <p class="mt-xs font-body text-body-sm text-on-surface-variant">
                        Simpan gambar QRIS tujuan agar Pengelola dapat membayar pengajuan QRIS secara manual.
                    </p>
                </header>

                <div class="mt-lg flex flex-col gap-md">
                    @if ($qrisPenerimaan)
                        <div class="flex flex-wrap items-center justify-between gap-md rounded-xl border border-outline-variant bg-surface p-md">
                            <div class="flex items-center gap-sm">
                                <div class="w-9 h-9 rounded-lg bg-primary-container border border-outline-variant text-primary flex items-center justify-center shrink-0">
                                    <i data-lucide="qr-code" aria-hidden="true" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <p class="font-title text-label-md text-on-surface">QRIS aktif tersimpan</p>
                                    <p class="font-body text-label-sm text-on-surface-variant">Siap dipakai untuk pencairan QRIS</p>
                                </div>
                            </div>
                            <a href="{{ route('masyarakat.saldo.qris') }}" target="_blank" rel="noopener noreferrer"
                                class="min-h-[40px] inline-flex items-center justify-center gap-xs rounded-lg border border-primary bg-primary-container/50 hover:bg-primary-container px-md py-xs font-title text-label-sm text-primary transition-colors">
                                <i data-lucide="external-link" aria-hidden="true" class="w-3.5 h-3.5"></i>
                                <span>Lihat QRIS</span>
                            </a>
                        </div>
                    @else
                        <p class="rounded-xl border border-dashed border-outline-variant bg-surface p-md font-body text-body-sm text-on-surface-variant">
                            Belum ada QRIS tersimpan. Anda tetap dapat mengajukan penarikan secara tunai.
                        </p>
                    @endif

                    <form action="{{ route('masyarakat.saldo.qris.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-md">
                        @csrf
                        <div class="flex flex-col gap-xs">
                            <label for="qris-image" class="font-title text-label-md text-on-surface">
                                Gambar QRIS (JPG, PNG, atau WEBP, maks. 5 MB) <span class="text-error" aria-hidden="true">*</span>
                            </label>
                            <input id="qris-image" name="qris_image" type="file" accept="image/jpeg,image/png,image/webp" required
                                class="block w-full rounded-lg border border-outline-variant bg-surface p-xs font-body text-body-sm text-on-surface file:mr-md file:py-sm file:px-md file:rounded-lg file:border-0 file:bg-primary-container file:text-primary file:font-title file:text-label-sm focus:outline-none focus:border-primary">
                        </div>

                        <button type="submit"
                            class="min-h-[44px] inline-flex items-center justify-center gap-xs rounded-lg border border-primary bg-surface hover:bg-primary-container/50 px-lg py-sm font-title text-label-md text-primary transition-colors cursor-pointer">
                            <i data-lucide="upload" aria-hidden="true" class="w-4 h-4"></i>
                            <span>{{ $qrisPenerimaan ? 'Ganti QRIS' : 'Simpan QRIS' }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </div>

    {{-- 3. STATUS PENGAJUAN PENARIKAN --}}
    <section aria-labelledby="heading-status-penarikan"
        class="rounded-2xl bg-surface-container border border-outline-variant overflow-hidden">
        <header class="px-xl sm:px-2xl py-lg border-b border-outline-variant">
            <h2 id="heading-status-penarikan" class="font-headline text-headline-md text-on-surface">
                Status Pengajuan Penarikan
            </h2>
            <p class="mt-xs font-body text-body-sm text-on-surface-variant">
                Pembayaran QRIS dilakukan manual di luar aplikasi. Pengelola mengonfirmasi setelah pembayaran berhasil.
            </p>
        </header>

        {{-- Tabel Desktop (Tanpa Scrollbar Horizontal) --}}
        <div class="hidden lg:block">
            <table class="w-full border-collapse text-left">
                <thead class="border-b border-outline-variant bg-surface">
                    <tr class="text-on-surface-variant font-title text-label-sm uppercase tracking-wider">
                        <th scope="col" class="py-md px-xl w-36">Kode</th>
                        <th scope="col" class="py-md px-md w-36">Tanggal</th>
                        <th scope="col" class="py-md px-md">Penerimaan</th>
                        <th scope="col" class="py-md px-md w-40 text-right">Nominal</th>
                        <th scope="col" class="py-md px-xl w-52">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant font-body text-body-sm">
                    @forelse ($penarikan as $item)
                        @php
                            [$labelStatus, $kelasStatus] = $statusPenarikan[$item->status] ?? ['Status tidak diketahui', 'bg-surface text-on-surface'];
                        @endphp
                        <tr class="hover:bg-surface/70 transition-colors">
                            <td class="py-md px-xl font-mono text-mono-sm font-semibold text-primary align-top">
                                {{ $item->kode_penarikan }}
                            </td>
                            <td class="py-md px-md tabular-nums text-on-surface-variant align-top">
                                {{ $item->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="py-md px-md text-on-surface align-top">
                                {{ $item->tujuan_snapshot }}
                            </td>
                            <td class="py-md px-md text-right font-mono text-mono-sm font-semibold tabular-nums text-on-surface align-top">
                                Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}
                            </td>
                            <td class="py-md px-xl align-top">
                                <span class="inline-block rounded-md px-sm py-0.5 font-title text-label-sm {{ $kelasStatus }}">
                                    {{ $labelStatus }}
                                </span>
                                @if ($item->alasan_gagal)
                                    <p class="mt-xs text-label-sm text-error break-words">{{ $item->alasan_gagal }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-2xl px-xl text-center">
                                <p class="font-title text-title-sm text-on-surface">Belum ada pengajuan penarikan.</p>
                                <p class="mt-xs font-body text-body-sm text-on-surface-variant">
                                    Ajukan penarikan dari saldo tersedia melalui formulir di atas.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Daftar Kartu Mobile & Tablet --}}
        <ul class="lg:hidden divide-y divide-outline-variant">
            @forelse ($penarikan as $item)
                @php
                    [$labelStatus, $kelasStatus] = $statusPenarikan[$item->status] ?? ['Status tidak diketahui', 'bg-surface text-on-surface'];
                @endphp
                <li class="p-lg flex flex-col gap-sm">
                    <div class="flex items-center justify-between gap-sm">
                        <span class="font-mono text-mono-sm font-semibold text-primary">{{ $item->kode_penarikan }}</span>
                        <span class="rounded-md px-sm py-0.5 font-title text-label-sm {{ $kelasStatus }}">{{ $labelStatus }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-sm">
                        <span class="font-title text-title-sm text-on-surface">{{ $item->tujuan_snapshot }}</span>
                        <span class="font-mono text-mono-sm font-semibold text-on-surface tabular-nums">
                            Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}
                        </span>
                    </div>

                    <p class="font-body text-label-sm text-on-surface-variant tabular-nums">
                        {{ $item->created_at->translatedFormat('d M Y, H:i') }} WIB
                    </p>

                    @if ($item->alasan_gagal)
                        <p class="font-body text-label-sm text-error break-words">{{ $item->alasan_gagal }}</p>
                    @endif
                </li>
            @empty
                <li class="p-2xl text-center">
                    <p class="font-title text-title-sm text-on-surface">Belum ada pengajuan penarikan.</p>
                    <p class="mt-xs font-body text-body-sm text-on-surface-variant">
                        Ajukan penarikan dari saldo tersedia melalui formulir di atas.
                    </p>
                </li>
            @endforelse
        </ul>

        @if ($penarikan->hasPages())
            <footer class="border-t border-outline-variant bg-surface px-xl sm:px-2xl py-md">
                {{ $penarikan->links() }}
            </footer>
        @endif
    </section>

    {{-- 4. MUTASI SALDO TERBARU --}}
    <section aria-labelledby="heading-mutasi-saldo"
        class="rounded-2xl bg-surface-container border border-outline-variant overflow-hidden">
        <header class="px-xl sm:px-2xl py-lg border-b border-outline-variant">
            <h2 id="heading-mutasi-saldo" class="font-headline text-headline-md text-on-surface">
                Mutasi Saldo Terbaru
            </h2>
        </header>

        {{-- Tabel Desktop (Tanpa Scrollbar Horizontal) --}}
        <div class="hidden sm:block">
            <table class="w-full border-collapse text-left">
                <thead class="border-b border-outline-variant bg-surface">
                    <tr class="text-on-surface-variant font-title text-label-sm uppercase tracking-wider">
                        <th scope="col" class="py-md px-xl w-36">Tanggal</th>
                        <th scope="col" class="py-md px-md">Keterangan</th>
                        <th scope="col" class="py-md px-md w-28">Arah</th>
                        <th scope="col" class="py-md px-xl w-40 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant font-body text-body-sm">
                    @forelse ($mutasiSaldo as $mutasi)
                        <tr class="hover:bg-surface/70 transition-colors">
                            <td class="py-md px-xl tabular-nums text-on-surface-variant">
                                {{ $mutasi->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="py-md px-md text-on-surface break-words">
                                {{ $mutasi->keterangan }}
                            </td>
                            <td class="py-md px-md">
                                <span class="inline-block rounded-md px-sm py-0.5 font-title text-label-sm {{ $mutasi->arah === 'masuk' ? 'bg-success-container text-on-success-container' : 'bg-surface border border-outline-variant text-on-surface-variant' }}">
                                    {{ ucfirst($mutasi->arah) }}
                                </span>
                            </td>
                            <td class="py-md px-xl text-right font-mono text-mono-sm font-semibold tabular-nums {{ $mutasi->arah === 'masuk' ? 'text-primary' : 'text-error' }}">
                                {{ $mutasi->arah === 'masuk' ? '+' : '-' }}Rp {{ number_format((float) $mutasi->nominal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-2xl px-xl text-center font-body text-body-sm text-on-surface-variant">
                                Belum ada mutasi saldo yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Daftar Kartu Mobile --}}
        <ul class="sm:hidden divide-y divide-outline-variant">
            @forelse ($mutasiSaldo as $mutasi)
                <li class="p-lg flex items-center justify-between gap-md">
                    <div class="min-w-0">
                        <p class="font-title text-title-sm text-on-surface break-words">{{ $mutasi->keterangan }}</p>
                        <p class="font-body text-label-sm text-on-surface-variant tabular-nums mt-0.5">
                            {{ $mutasi->created_at->format('d/m/Y H:i') }} &bull; {{ ucfirst($mutasi->arah) }}
                        </p>
                    </div>
                    <span class="font-mono text-mono-sm font-semibold tabular-nums shrink-0 {{ $mutasi->arah === 'masuk' ? 'text-primary' : 'text-error' }}">
                        {{ $mutasi->arah === 'masuk' ? '+' : '-' }}Rp {{ number_format((float) $mutasi->nominal, 0, ',', '.') }}
                    </span>
                </li>
            @empty
                <li class="p-2xl text-center font-body text-body-sm text-on-surface-variant">
                    Belum ada mutasi saldo yang tercatat.
                </li>
            @endforelse
        </ul>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
@endsection