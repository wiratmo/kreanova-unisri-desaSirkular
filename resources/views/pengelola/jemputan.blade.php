@extends('layouts.pengelola')

@section('title', 'Monitoring Penjemputan - DESA-SIRKULAR')
@section('page-title', 'Monitoring Penjemputan')

@section('content')

    {{-- 1. KPI CARDS RINGKASAN PENJEMPUTAN --}}
    <section aria-label="Ringkasan statistik penjemputan" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-lg items-stretch">
        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Total Permintaan</span>
                    <h2 class="font-headline text-display-md text-on-surface tabular-nums mt-xs">
                        {{ number_format($totalPermintaan, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-primary-container border border-outline-variant text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="clipboard-list" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Total pengajuan jemput warga</p>
        </article>

        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Menunggu</span>
                    <h2 class="font-headline text-display-md text-on-surface tabular-nums mt-xs">
                        {{ number_format($menunggu, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-warning-container border border-warning/30 text-on-warning-container flex items-center justify-center shrink-0">
                    <i data-lucide="clock" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Antrean belum diklaim petugas</p>
        </article>

        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Dalam Perjalanan</span>
                    <h2 class="font-headline text-display-md text-on-surface tabular-nums mt-xs">
                        {{ number_format($dalamPerjalanan, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-accent-container border border-outline-variant text-on-accent-container flex items-center justify-center shrink-0">
                    <i data-lucide="truck" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Sedang diproses armada aktif</p>
        </article>

        <article class="rounded-2xl bg-surface-container border border-outline-variant p-xl flex flex-col justify-between gap-md">
            <div class="flex items-start justify-between gap-md">
                <div>
                    <span class="font-title text-label-md text-on-surface-variant">Selesai Diangkut</span>
                    <h2 class="font-headline text-display-md text-primary tabular-nums mt-xs">
                        {{ number_format($selesai, 0, ',', '.') }}
                    </h2>
                </div>
                <div class="w-11 h-11 rounded-xl bg-success-container border border-success/30 text-success flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle-2" aria-hidden="true" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="font-body text-body-sm text-primary">Sampah tiba di bank sampah</p>
        </article>
    </section>

    {{-- 2. DAFTAR PERMINTAAN & PENUGASAN PENJEMPUTAN --}}
    <section aria-labelledby="heading-monitoring-penjemputan"
        class="rounded-2xl bg-surface-container border border-outline-variant overflow-hidden">
        <header class="px-xl sm:px-2xl py-lg border-b border-outline-variant flex flex-col xl:flex-row xl:items-center justify-between gap-md">
            <div>
                <h2 id="heading-monitoring-penjemputan" class="font-headline text-headline-md text-on-surface">
                    Daftar Permintaan Penjemputan
                </h2>
                <p class="font-body text-body-sm text-on-surface-variant">
                    Saring riwayat atau antrean jemput berdasarkan unit bank sampah dan status.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-sm">
                <div class="relative w-full sm:w-60">
                    <label for="search-pickup" class="sr-only">Cari kode, warga, atau alamat</label>
                    <i data-lucide="search" aria-hidden="true" class="w-4 h-4 text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" id="search-pickup" oninput="filterPickup()"
                        placeholder="Cari kode, warga, alamat..."
                        class="w-full min-h-[44px] pl-10 pr-md py-sm rounded-lg border border-outline-variant bg-surface font-body text-body-sm text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:border-primary">
                </div>

                <div class="relative">
                    <label for="filter-bank-pickup" class="sr-only">Filter unit bank sampah</label>
                    <select id="filter-bank-pickup" onchange="filterPickup()"
                        class="appearance-none w-full sm:w-auto min-h-[44px] rounded-lg border border-outline-variant bg-surface font-body text-body-sm text-on-surface py-sm pl-md pr-10 focus:outline-none focus:border-primary cursor-pointer">
                        <option value="">Semua Bank Sampah</option>
                        @foreach ($bankSampahs as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->nama_bank }}</option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" aria-hidden="true" class="w-4 h-4 text-on-surface-variant absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>

                <div class="relative">
                    <label for="filter-status-pickup" class="sr-only">Filter status penjemputan</label>
                    <select id="filter-status-pickup" onchange="filterPickup()"
                        class="appearance-none w-full sm:w-auto min-h-[44px] rounded-lg border border-outline-variant bg-surface font-body text-body-sm text-on-surface py-sm pl-md pr-10 focus:outline-none focus:border-primary cursor-pointer">
                        <option value="">Semua Status</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="dijadwalkan">Dijadwalkan</option>
                        <option value="dalam_perjalanan">Dalam Perjalanan</option>
                        <option value="selesai">Selesai</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                    <i data-lucide="chevron-down" aria-hidden="true" class="w-4 h-4 text-on-surface-variant absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>
            </div>
        </header>

        {{-- Tabel Desktop (Tanpa Scrollbar Horizontal) --}}
        <div class="hidden lg:block">
            <table class="w-full text-left border-collapse" id="pickup-table">
                <thead class="bg-surface border-b border-outline-variant">
                    <tr class="text-on-surface-variant font-title text-label-sm uppercase tracking-wider">
                        <th scope="col" class="py-md px-xl w-32">Kode</th>
                        <th scope="col" class="py-md px-md w-32">Jadwal</th>
                        <th scope="col" class="py-md px-md">Masyarakat</th>
                        <th scope="col" class="py-md px-md">Alamat &amp; Lokasi</th>
                        <th scope="col" class="py-md px-md">Kategori &amp; Berat</th>
                        <th scope="col" class="py-md px-md w-36">Petugas</th>
                        <th scope="col" class="py-md px-xl w-40">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant font-body text-body-sm">
                    @forelse ($permintaans as $item)
                        @php($statusKey = strtolower($item->status))
                        <tr class="pickup-row hover:bg-surface/70 transition-colors"
                            data-status="{{ $statusKey }}"
                            data-bank="{{ $item->bank_sampah_id }}">
                            <td class="py-md px-xl font-mono text-mono-sm font-semibold text-primary align-top">
                                {{ $item->kode_penjemputan }}
                            </td>

                            <td class="py-md px-md tabular-nums align-top">
                                <div class="font-medium text-on-surface">
                                    {{ $item->jadwal_penjemputan->translatedFormat('d M Y') }}
                                </div>
                                <div class="font-mono text-mono-sm text-on-surface-variant">
                                    {{ $item->jadwal_penjemputan->format('H:i') }} WIB
                                </div>
                            </td>

                            <td class="py-md px-md align-top">
                                <div class="font-title text-on-surface">
                                    {{ $item->masyarakat->name ?? '-' }}
                                </div>
                                <div class="text-label-sm text-on-surface-variant">
                                    {{ $item->bankSampah->nama_bank ?? '-' }}
                                </div>
                            </td>

                            <td class="py-md px-md align-top">
                                <div class="flex flex-col gap-xs">
                                    <span class="text-on-surface line-clamp-2 break-words leading-relaxed">
                                        {{ $item->alamat_penjemputan }}
                                    </span>
                                    @if ($item->latitude && $item->longitude)
                                        <a href="https://www.openstreetmap.org/?mlat={{ $item->latitude }}&mlon={{ $item->longitude }}#map=17/{{ $item->latitude }}/{{ $item->longitude }}"
                                            target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-xs font-title text-label-sm text-primary hover:underline w-fit">
                                            <i data-lucide="map-pin" aria-hidden="true" class="w-3.5 h-3.5"></i>
                                            <span>Lihat Titik Peta</span>
                                        </a>
                                    @endif
                                </div>
                            </td>

                            <td class="py-md px-md align-top">
                                <div class="flex flex-wrap gap-xs">
                                    @forelse ($item->details as $det)
                                        <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-md bg-surface border border-outline-variant text-label-sm tabular-nums">
                                            <span>{{ $det->kategoriSampah->nama_kategori ?? '-' }}</span>
                                            <strong class="font-mono text-primary">
                                                ~{{ rtrim(rtrim(number_format($det->perkiraan_berat, 2, '.', ''), '0'), '.') }} {{ $det->kategoriSampah->satuan ?? 'kg' }}
                                            </strong>
                                        </span>
                                    @empty
                                        <span class="text-on-surface-variant">-</span>
                                    @endforelse
                                </div>
                            </td>

                            <td class="py-md px-md align-top">
                                @if ($item->petugas)
                                    <span class="font-title text-on-surface">{{ $item->petugas->name }}</span>
                                @else
                                    <span class="text-on-surface-variant italic">Menunggu klaim</span>
                                @endif
                            </td>

                            <td class="py-md px-xl align-top">
                                @if ($statusKey === 'menunggu')
                                    <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-warning-container text-on-warning-container font-title text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-warning"></span>
                                        <span>Menunggu</span>
                                    </span>
                                @elseif ($statusKey === 'dijadwalkan')
                                    <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-primary-container border border-outline-variant text-primary font-title text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                        <span>Dijadwalkan</span>
                                    </span>
                                @elseif ($statusKey === 'dalam_perjalanan')
                                    <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-accent-container text-on-accent-container font-title text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-warning"></span>
                                        <span>Dalam Perjalanan</span>
                                    </span>
                                @elseif ($statusKey === 'selesai')
                                    <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-success-container text-on-success-container font-title text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                                        <span>Selesai</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-error-container text-on-error-container font-title text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                                        <span>Dibatalkan</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-2xl px-xl text-center text-on-surface-variant font-body text-body-sm">
                                Belum ada permintaan penjemputan sampah yang masuk.
                            </td>
                        </tr>
                    @endforelse

                    <tr id="pickup-empty-filter-desktop" class="hidden">
                        <td colspan="7" class="py-2xl px-xl text-center text-on-surface-variant font-body text-body-sm">
                            Tidak ada permintaan penjemputan yang sesuai dengan kata kunci atau filter yang dipilih.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Daftar Kartu Mobile & Tablet --}}
        <ul class="lg:hidden divide-y divide-outline-variant" id="pickup-list-mobile">
            @forelse ($permintaans as $item)
                @php($statusKey = strtolower($item->status))
                <li class="pickup-card p-lg flex flex-col gap-sm"
                    data-status="{{ $statusKey }}"
                    data-bank="{{ $item->bank_sampah_id }}">
                    <div class="flex items-center justify-between gap-sm">
                        <span class="font-mono text-mono-sm font-semibold text-primary">{{ $item->kode_penjemputan }}</span>
                        @if ($statusKey === 'menunggu')
                            <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-warning-container text-on-warning-container font-title text-label-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-warning"></span>
                                <span>Menunggu</span>
                            </span>
                        @elseif ($statusKey === 'dijadwalkan')
                            <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-primary-container border border-outline-variant text-primary font-title text-label-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                <span>Dijadwalkan</span>
                            </span>
                        @elseif ($statusKey === 'dalam_perjalanan')
                            <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-accent-container text-on-accent-container font-title text-label-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-warning"></span>
                                <span>Dalam Perjalanan</span>
                            </span>
                        @elseif ($statusKey === 'selesai')
                            <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-success-container text-on-success-container font-title text-label-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                                <span>Selesai</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-sm py-0.5 rounded-md bg-error-container text-on-error-container font-title text-label-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                                <span>Dibatalkan</span>
                            </span>
                        @endif
                    </div>

                    <div>
                        <p class="font-title text-title-sm text-on-surface">{{ $item->masyarakat->name ?? '-' }}</p>
                        <p class="font-body text-label-sm text-on-surface-variant">
                            {{ $item->bankSampah->nama_bank ?? '-' }} &bull; {{ $item->jadwal_penjemputan->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </div>

                    <p class="font-body text-body-sm text-on-surface break-words">{{ $item->alamat_penjemputan }}</p>

                    <div class="flex flex-wrap gap-xs">
                        @forelse ($item->details as $det)
                            <span class="inline-flex items-center gap-xs px-sm py-0.5 rounded-md bg-surface border border-outline-variant text-label-sm tabular-nums">
                                <span>{{ $det->kategoriSampah->nama_kategori ?? '-' }}</span>
                                <strong class="font-mono text-primary">
                                    ~{{ rtrim(rtrim(number_format($det->perkiraan_berat, 2, '.', ''), '0'), '.') }} {{ $det->kategoriSampah->satuan ?? 'kg' }}
                                </strong>
                            </span>
                        @empty
                            <span class="text-label-sm text-on-surface-variant">-</span>
                        @endforelse
                    </div>

                    <div class="flex items-center justify-between gap-sm pt-xs border-t border-outline-variant text-label-sm">
                        <span class="text-on-surface-variant">
                            Petugas: <strong class="font-title text-on-surface">{{ $item->petugas->name ?? 'Menunggu klaim' }}</strong>
                        </span>

                        @if ($item->latitude && $item->longitude)
                            <a href="https://www.openstreetmap.org/?mlat={{ $item->latitude }}&mlon={{ $item->longitude }}#map=17/{{ $item->latitude }}/{{ $item->longitude }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-xs font-title text-primary hover:underline">
                                <i data-lucide="map-pin" aria-hidden="true" class="w-3.5 h-3.5"></i>
                                <span>Titik Peta</span>
                            </a>
                        @endif
                    </div>
                </li>
            @empty
                <li class="p-2xl text-center font-body text-body-sm text-on-surface-variant">
                    Belum ada permintaan penjemputan sampah yang masuk.
                </li>
            @endforelse

            <li id="pickup-empty-filter-mobile" class="hidden p-2xl text-center font-body text-body-sm text-on-surface-variant">
                Tidak ada permintaan penjemputan yang sesuai dengan kata kunci atau filter yang dipilih.
            </li>
        </ul>

        <footer class="px-xl sm:px-2xl py-md border-t border-outline-variant bg-surface flex items-center justify-between">
            <span id="pickup-count-label" class="font-body text-body-sm text-on-surface-variant">
                Menampilkan {{ $totalPermintaan }} permintaan penjemputan
            </span>
        </footer>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });

        function filterPickup() {
            const q      = (document.getElementById('search-pickup').value || '').toLowerCase().trim();
            const bank   = document.getElementById('filter-bank-pickup').value;
            const status = document.getElementById('filter-status-pickup').value.toLowerCase();

            const desktopRows = document.querySelectorAll('#pickup-table tbody tr.pickup-row');
            const mobileCards = document.querySelectorAll('#pickup-list-mobile li.pickup-card');
            let visibleCount = 0;

            desktopRows.forEach(row => {
                const matchQ = !q || row.innerText.toLowerCase().includes(q);
                const matchB = !bank || row.dataset.bank === bank;
                const matchS = !status || row.dataset.status === status;
                const isVisible = matchQ && matchB && matchS;

                row.classList.toggle('hidden', !isVisible);
                if (isVisible) visibleCount++;
            });

            mobileCards.forEach(card => {
                const matchQ = !q || card.innerText.toLowerCase().includes(q);
                const matchB = !bank || card.dataset.bank === bank;
                const matchS = !status || card.dataset.status === status;
                const isVisible = matchQ && matchB && matchS;

                card.classList.toggle('hidden', !isVisible);
            });

            const emptyDesktop = document.getElementById('pickup-empty-filter-desktop');
            if (emptyDesktop && desktopRows.length > 0) {
                emptyDesktop.classList.toggle('hidden', visibleCount > 0);
            }

            const emptyMobile = document.getElementById('pickup-empty-filter-mobile');
            if (emptyMobile && mobileCards.length > 0) {
                emptyMobile.classList.toggle('hidden', visibleCount > 0);
            }

            const countLabel = document.getElementById('pickup-count-label');
            if (countLabel) {
                countLabel.textContent = `Menampilkan ${visibleCount} permintaan penjemputan`;
            }
        }
    </script>
@endsection