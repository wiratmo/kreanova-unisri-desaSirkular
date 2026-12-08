@extends('layouts.pengelola')

@section('title', 'Proses Penarikan Saldo - DESA-SIRKULAR')
@section('page-title', 'Proses Penarikan Saldo')
@section('page-description', 'Periksa pengajuan warga desa, proses pembayaran, dan konfirmasi uang telah diberikan.')

@section('content')

    <section class="mb-lg grid grid-cols-1 gap-md sm:grid-cols-3">
        <article class="rounded-md border border-outline-variant bg-surface-container p-lg">
            <span class="font-label text-label-md text-on-surface-variant">Menunggu pemeriksaan</span>
            <p class="mt-xs font-headline text-title-lg tabular-nums text-on-surface">{{ number_format($jumlahMenunggu, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-md border border-outline-variant bg-surface-container p-lg">
            <span class="font-label text-label-md text-on-surface-variant">Disetujui, menunggu pembayaran</span>
            <p class="mt-xs font-headline text-title-lg tabular-nums text-on-surface">{{ number_format($jumlahDisetujui, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-md border border-outline-variant bg-surface-container p-lg">
            <span class="font-label text-label-md text-on-surface-variant">Selesai dibayar</span>
            <p class="mt-xs font-headline text-title-lg tabular-nums text-on-surface">{{ number_format($jumlahSelesai, 0, ',', '.') }}</p>
        </article>
    </section>

    <section class="overflow-hidden rounded-md border border-outline-variant bg-surface-container shadow-sm">
        <header class="border-b border-outline-variant px-xl py-lg">
            <h2 class="font-headline text-title-lg text-on-surface">Pengajuan warga desa</h2>
            <p class="mt-xs text-body-sm text-on-surface-variant">Semua Pengelola di desa ini dapat memproses pengajuan. Saldo sudah ditahan sejak warga mengajukan. Pembayaran QRIS dilakukan manual di luar aplikasi.</p>
        </header>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead class="border-b border-outline-variant bg-surface">
                    <tr>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Pengajuan</th>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Masyarakat</th>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Tujuan pembayaran</th>
                        <th class="px-md py-md text-right font-label text-label-md text-on-surface-variant">Nominal</th>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Status</th>
                        <th class="px-md py-md font-label text-label-md text-on-surface-variant">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($penarikan as $item)
                        @php
                            $statusTampilan = [
                                'menunggu' => ['Menunggu', 'bg-warning-container text-on-warning-container'],
                                'disetujui' => ['Disetujui', 'bg-primary-container text-primary'],
                                'ditolak' => ['Ditolak', 'bg-error-container text-on-error-container'],
                                'selesai' => ['Selesai', 'bg-success-container text-on-success-container'],
                            ];
                            [$labelStatus, $kelasStatus] = $statusTampilan[$item->status] ?? ['Tidak diketahui', 'bg-surface text-on-surface'];
                        @endphp
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-md py-md">
                                <span class="block font-mono text-mono-sm text-primary">{{ $item->kode_penarikan }}</span>
                                <span class="mt-xs block text-body-sm text-on-surface-variant">{{ $item->created_at->format('d/m/Y H:i') }}</span>
                            </td>
                            <td class="px-md py-md">
                                <span class="block font-label text-label-md text-on-surface">{{ $item->masyarakat->name }}</span>
                                <span class="mt-xs block text-body-sm text-on-surface-variant">{{ $item->masyarakat->phone ?: $item->masyarakat->email }}</span>
                            </td>
                            <td class="min-w-56 px-md py-md text-body-sm text-on-surface">
                                @if ($item->metode_penerimaan === 'qris')
                                    <span class="block font-label text-label-md">QRIS penerimaan</span>
                                    @if ($item->qrisPenerimaan)
                                        <a href="{{ route('pengelola.penarikan.qris', $item->id) }}" target="_blank" rel="noopener"
                                            class="mt-xs inline-flex min-h-11 items-center rounded border border-primary px-sm py-xs font-label text-label-sm text-primary hover:bg-primary-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                            Lihat QRIS warga
                                        </a>
                                        <span class="mt-xs block text-body-sm text-on-surface-variant">Cocokkan nama penerima di aplikasi pembayaran sebelum mengirim uang.</span>
                                    @else
                                        <span class="mt-xs block text-error">QRIS untuk pengajuan ini tidak tersedia.</span>
                                    @endif
                                @elseif ($item->metode_penerimaan === 'transfer')
                                    <span class="block font-label text-label-md">{{ $item->rekening?->nama_provider ?? 'Rekening tidak tersedia' }}</span>
                                    <span class="mt-xs block">{{ $item->rekening?->nama_pemilik }}</span>
                                    <span class="mt-xs block font-mono text-mono-sm">{{ $item->rekening?->nomor_tujuan }}</span>
                                @else
                                    <span class="block font-label text-label-md">Tunai</span>
                                    <span class="mt-xs block">{{ $item->tujuan_snapshot }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-md py-md text-right font-mono text-mono-sm tabular-nums text-on-surface">
                                Rp {{ number_format((float) $item->nominal_diterima, 0, ',', '.') }}
                            </td>
                            <td class="min-w-40 px-md py-md">
                                <span class="inline-flex rounded-full px-sm py-xs font-label text-label-sm {{ $kelasStatus }}">{{ $labelStatus }}</span>
                                @if ($item->diprosesOleh)
                                    <span class="mt-xs block text-body-sm text-on-surface-variant">Diproses oleh {{ $item->diprosesOleh->name }}</span>
                                @endif
                                @if ($item->diselesaikanOleh)
                                    <span class="mt-xs block text-body-sm text-on-surface-variant">Dibayar oleh {{ $item->diselesaikanOleh->name }}</span>
                                @endif
                                @if ($item->alasan_gagal)
                                    <span class="mt-xs block text-body-sm text-error">Alasan: {{ $item->alasan_gagal }}</span>
                                @endif
                            </td>
                            <td class="min-w-64 px-md py-md">
                                @if ($item->status === 'menunggu')
                                    <div class="flex flex-col gap-sm">
                                        <form action="{{ route('pengelola.penarikan.setujui', $item->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded bg-primary px-md py-sm font-label text-label-md text-on-primary hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                                Setujui pengajuan
                                            </button>
                                        </form>
                                        <form action="{{ route('pengelola.penarikan.tolak', $item->id) }}" method="POST" class="flex flex-col gap-xs">
                                            @csrf
                                            <label for="alasan-gagal-{{ $item->id }}" class="font-label text-label-sm text-on-surface">Alasan penolakan</label>
                                            <textarea id="alasan-gagal-{{ $item->id }}" name="alasan_gagal" rows="2" maxlength="1000" required
                                                class="rounded border border-outline-variant bg-surface px-sm py-xs text-body-sm text-on-surface focus:border-primary focus:ring-primary">{{ old('alasan_gagal') }}</textarea>
                                            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded border border-error px-md py-sm font-label text-label-md text-error hover:bg-error-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-error">
                                                Tolak pengajuan
                                            </button>
                                        </form>
                                    </div>
                                @elseif ($item->status === 'disetujui')
                                    <p class="mb-sm text-body-sm text-on-surface-variant">
                                        @if ($item->metode_penerimaan === 'qris')
                                            Pastikan pembayaran ke QRIS penerima berhasil sebelum dikonfirmasi.
                                        @elseif ($item->metode_penerimaan === 'transfer')
                                            Pastikan transfer ke rekening telah berhasil sebelum dikonfirmasi.
                                        @else
                                            Pastikan uang tunai telah diberikan sebelum dikonfirmasi.
                                        @endif
                                    </p>
                                    <form action="{{ route('pengelola.penarikan.selesaikan', $item->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded bg-success px-md py-sm font-label text-label-md text-on-success hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                            Konfirmasi uang diberikan
                                        </button>
                                    </form>
                                @else
                                    <span class="text-body-sm text-on-surface-variant">Tidak ada tindakan lanjutan.</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-lg py-2xl text-center">
                                <p class="font-label text-label-md text-on-surface">Belum ada pengajuan penarikan warga desa.</p>
                                <p class="mt-xs text-body-sm text-on-surface-variant">Pengajuan baru akan muncul di sini untuk diperiksa.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($penarikan->hasPages())
            <div class="border-t border-outline-variant px-xl py-md">{{ $penarikan->links() }}</div>
        @endif
    </section>
@endsection
