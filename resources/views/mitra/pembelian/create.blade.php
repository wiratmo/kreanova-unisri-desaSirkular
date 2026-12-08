@extends('layouts.app')

@section('title', 'Ajukan Pembelian - DESA-SIRKULAR')
@section('page-title', 'Ajukan Pembelian Sampah')
@section('page-description', 'Pilih unit bank sampah, metode pembayaran (QRIS atau Tunai), dan tentukan jumlah berat masing-masing kategori.')

@section('content')
   

    <form action="{{ route('mitra.pembelian.store') }}" method="POST" class="grid grid-cols-1 xl:grid-cols-12 gap-lg items-start">
        @csrf

        <!-- Kolom Kiri (4 Kolom): Bank Sampah & Metode Bayar -->
        <section class="xl:col-span-4 bg-surface-container border border-outline-variant rounded-md p-xl shadow-sm flex flex-col gap-md">
            <header class="pb-md border-b border-outline-variant">
                <h2 class="font-headline text-title-lg text-on-surface">Informasi Pengajuan</h2>
                <p class="font-body text-body-sm text-on-surface-variant">Pilih unit penyedia stok dan metode pembayaran.</p>
            </header>

            <div class="flex flex-col gap-xs">
                <label for="select-bank" class="font-label text-label-md text-on-surface">Unit Bank Sampah <span class="text-error">*</span></label>
                <select id="select-bank" name="bank_sampah_id" required onchange="onBankChange()"
                    class="rounded border border-outline-variant bg-surface px-md py-sm text-body-md text-on-surface focus:border-primary focus:ring-primary">
                    <option value="">-- Pilih Unit Bank Sampah --</option>
                    @foreach ($bankSampahs as $bank)
                        <option value="{{ $bank->id }}" {{ (string) old('bank_sampah_id', $selectedBankId) === (string) $bank->id ? 'selected' : '' }}>
                            {{ $bank->nama_bank }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Pilihan Metode Pembayaran -->
            <div class="flex flex-col gap-xs">
                <span class="font-label text-label-md text-on-surface">Metode Pembayaran <span class="text-error">*</span></span>
                <div class="grid grid-cols-2 gap-sm">
                    <label class="cursor-pointer">
                        <input type="radio" name="metode_pembayaran" value="qris" class="peer sr-only"
                            {{ old('metode_pembayaran', 'qris') === 'qris' ? 'checked' : '' }} onchange="onMetodeChange()">
                        <div class="p-md rounded border border-outline-variant bg-surface peer-checked:border-primary peer-checked:bg-primary-container/60 transition flex flex-col gap-xs">
                            <div class="flex items-center gap-xs text-primary">
                                <i data-lucide="qr-code" class="w-4 h-4"></i>
                                <span class="font-label text-label-md text-on-surface">QRIS</span>
                            </div>
                            <span class="font-body text-body-sm text-on-surface-variant">Transfer &amp; upload SS</span>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="metode_pembayaran" value="tunai" class="peer sr-only"
                            {{ old('metode_pembayaran') === 'tunai' ? 'checked' : '' }} onchange="onMetodeChange()">
                        <div class="p-md rounded border border-outline-variant bg-surface peer-checked:border-primary peer-checked:bg-primary-container/60 transition flex flex-col gap-xs">
                            <div class="flex items-center gap-xs text-primary">
                                <i data-lucide="banknote" class="w-4 h-4"></i>
                                <span class="font-label text-label-md text-on-surface">Tunai</span>
                            </div>
                            <span class="font-body text-body-sm text-on-surface-variant">Bayar di unit bank</span>
                        </div>
                    </label>
                </div>
            </div>

            <div id="info-qris" class="p-md rounded bg-primary-container/50 border border-primary/20 flex items-start gap-sm">
                <i data-lucide="qr-code" class="w-5 h-5 text-primary shrink-0 mt-0.5"></i>
                <div class="flex flex-col gap-xs">
                    <span class="font-label text-label-md text-on-surface">Alur Pembayaran QRIS</span>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Ajukan transaksi terlebih dahulu, scan kode QRIS pada halaman berikutnya, lalu unggah screenshot (SS) bukti transfer Anda.
                    </p>
                </div>
            </div>

            <div id="info-tunai" class="hidden p-md rounded bg-surface border border-outline-variant flex items-start gap-sm">
                <i data-lucide="banknote" class="w-5 h-5 text-primary shrink-0 mt-0.5"></i>
                <div class="flex flex-col gap-xs">
                    <span class="font-label text-label-md text-on-surface">Alur Pembayaran Tunai</span>
                    <p class="font-body text-body-sm text-on-surface-variant">
                        Ajukan transaksi terlebih dahulu, bayar tunai langsung di unit bank sampah, lalu unggah foto bukti pembayaran.
                    </p>
                </div>
            </div>
        </section>

        <!-- Kolom Kanan (8 Kolom): Rincian Item Pembelian -->
        <section class="xl:col-span-8 bg-surface-container border border-outline-variant rounded-md shadow-sm overflow-hidden">
            <header class="p-xl border-b border-outline-variant flex flex-wrap items-center justify-between gap-md">
                <div>
                    <h2 class="font-headline text-title-lg text-on-surface">Rincian Sampah yang Dibeli</h2>
                    <p class="font-body text-body-sm text-on-surface-variant">Harga standar ditetapkan oleh Admin Desa dan jumlah tidak dapat melebihi stok tersedia.</p>
                </div>
                <button type="button" onclick="addPembelianRow()"
                    class="inline-flex items-center gap-xs px-md py-sm rounded border border-primary/30 bg-primary-container/60 text-primary hover:bg-primary-container font-label text-label-md">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Item</span>
                </button>
            </header>

            <div class="p-xl flex flex-col gap-lg">
                <div class="overflow-x-auto rounded border border-outline-variant">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface border-b border-outline-variant">
                            <tr>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant">Jenis Sampah</th>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant w-28">Stok Max</th>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant w-32">Jumlah (kg)</th>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant w-36">Harga/kg</th>
                                <th class="px-md py-sm font-label text-label-sm text-on-surface-variant text-right w-36">Subtotal</th>
                                <th class="px-md py-sm w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="pembelian-items-tbody" class="divide-y divide-outline-variant bg-surface-container"></tbody>
                    </table>
                </div>

                <!-- Ringkasan Total -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-md p-lg rounded bg-primary-container/50 border border-primary/20">
                    <div>
                        <span class="font-label text-label-sm text-on-surface-variant block">Total Berat Pembelian</span>
                        <span id="total-berat-display" class="font-headline text-headline-md text-on-surface tabular-nums">0,00 kg</span>
                    </div>
                    <div class="sm:text-right">
                        <span class="font-label text-label-sm text-on-surface-variant block">Total Tagihan Pembayaran</span>
                        <span id="total-harga-display" class="font-headline text-headline-md text-primary tabular-nums">Rp 0</span>
                    </div>
                </div>
            </div>

            <footer class="px-xl py-lg border-t border-outline-variant bg-surface flex flex-wrap items-center justify-between gap-md">
                <a href="{{ route('mitra.katalog.index') }}"
                    class="px-lg py-sm rounded border border-outline-variant bg-surface-container text-on-surface font-label text-label-lg hover:bg-surface-container-low">
                    Kembali ke Katalog
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-sm px-xl py-sm rounded bg-primary text-on-primary hover:bg-primary-hover font-label text-label-lg">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    <span id="submit-label">Ajukan &amp; Lanjut Bayar QRIS</span>
                </button>
            </footer>
        </section>
    </form>

    <script>
        const allStokData = @json($stokTersedia);
        const preselectedKategoriId = @json(old('items.0.kategori_sampah_id', $selectedKategoriId));
        let itemIdx = 0;

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
            onBankChange(preselectedKategoriId);
            onMetodeChange();
        });

        function onMetodeChange() {
            const metode = document.querySelector('input[name="metode_pembayaran"]:checked')?.value || 'qris';
            const infoQris = document.getElementById('info-qris');
            const infoTunai = document.getElementById('info-tunai');
            const submitLabel = document.getElementById('submit-label');

            if (metode === 'tunai') {
                infoQris.classList.add('hidden');
                infoTunai.classList.remove('hidden');
                submitLabel.textContent = 'Ajukan Pembelian Tunai';
            } else {
                infoTunai.classList.add('hidden');
                infoQris.classList.remove('hidden');
                submitLabel.textContent = 'Ajukan & Lanjut Bayar QRIS';
            }
        }

        function formatRupiah(angka) {
            return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
        }

        function getBankStokList() {
            const bankId = parseInt(document.getElementById('select-bank').value);
            if (!bankId) return [];
            return allStokData.filter(s => parseInt(s.bank_sampah_id) === bankId);
        }

        function onBankChange(defaultKategoriId = '') {
            const tbody = document.getElementById('pembelian-items-tbody');
            tbody.innerHTML = '';
            itemIdx = 0;
            addPembelianRow(defaultKategoriId);
        }

        function addPembelianRow(selectedKatId = '') {
            const tbody = document.getElementById('pembelian-items-tbody');
            const bankId = document.getElementById('select-bank').value;

            if (!bankId) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-md py-xl text-center font-body text-body-sm text-on-surface-variant">
                            Pilih <strong>Unit Bank Sampah</strong> terlebih dahulu di panel sebelah kiri.
                        </td>
                    </tr>
                `;
                recalculatePembelian();
                return;
            }

            if (tbody.querySelector('td[colspan="6"]')) {
                tbody.innerHTML = '';
            }

            const list = getBankStokList();
            const idx = itemIdx++;

            const optionsHtml = list.map(s => {
                const selected = (parseInt(selectedKatId) === parseInt(s.kategori_sampah_id)) ? 'selected' : '';
                return `<option value="${s.kategori_sampah_id}" data-harga="${s.harga_per_kg}" data-max="${s.jumlah_tersedia}" data-satuan="${s.satuan}" ${selected}>
                    ${s.nama_kategori}
                </option>`;
            }).join('');

            let initHarga = 0;
            let initMax = 0;
            let initSatuan = 'kg';

            if (selectedKatId) {
                const found = list.find(s => parseInt(s.kategori_sampah_id) === parseInt(selectedKatId));
                if (found) {
                    initHarga = found.harga_per_kg;
                    initMax = found.jumlah_tersedia;
                    initSatuan = found.satuan;
                }
            }

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="px-md py-sm">
                    <select name="items[${idx}][kategori_sampah_id]" required onchange="onItemKategoriChange(this)"
                        class="w-full rounded border border-outline-variant bg-surface px-sm py-xs text-body-sm text-on-surface">
                        <option value="" data-harga="0" data-max="0" data-satuan="kg">Pilih jenis sampah</option>
                        ${optionsHtml}
                    </select>
                </td>
                <td class="px-md py-sm font-mono text-mono-sm text-on-surface-variant tabular-nums item-max-label">
                    ${initMax > 0 ? initMax.toLocaleString('id-ID') + ' ' + initSatuan : '-'}
                </td>
                <td class="px-md py-sm">
                    <input type="number" step="0.1" min="0.1" ${initMax > 0 ? `max="${initMax}"` : ''}
                        name="items[${idx}][jumlah_kg]" required placeholder="0.0" oninput="recalculatePembelian()"
                        class="item-qty w-full rounded border border-outline-variant bg-surface px-sm py-xs text-body-sm font-mono tabular-nums text-on-surface">
                </td>
                <td class="px-md py-sm">
                    <div class="relative">
                        <input type="text" readonly tabindex="-1" value="${formatRupiah(initHarga)}"
                            data-harga="${initHarga}"
                            class="item-harga-view w-full rounded border border-outline-variant bg-surface-container-low px-sm py-xs pr-7 text-body-sm font-mono tabular-nums text-on-surface-variant cursor-not-allowed">
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-on-surface-variant/70 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    </div>
                </td>
                <td class="px-md py-sm text-right font-mono text-mono-sm font-semibold text-on-surface tabular-nums item-subtotal">
                    Rp 0
                </td>
                <td class="px-md py-sm text-center">
                    <button type="button" onclick="removePembelianRow(this)" aria-label="Hapus baris"
                        class="p-xs rounded text-on-surface-variant hover:text-error hover:bg-error-container/50">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);
            if (window.lucide) lucide.createIcons();
            recalculatePembelian();
        }

        function onItemKategoriChange(selectEl) {
            const opt    = selectEl.options[selectEl.selectedIndex];
            const harga  = parseFloat(opt.dataset.harga || 0);
            const max    = parseFloat(opt.dataset.max || 0);
            const satuan = opt.dataset.satuan || 'kg';
            const tr     = selectEl.closest('tr');

            tr.querySelector('.item-max-label').textContent = max > 0 ? `${max.toLocaleString('id-ID')} ${satuan}` : '-';
            const qtyInput = tr.querySelector('.item-qty');
            qtyInput.max = max > 0 ? max : '';

            const hargaView = tr.querySelector('.item-harga-view');
            hargaView.dataset.harga = harga;
            hargaView.value = formatRupiah(harga);

            recalculatePembelian();
        }

        function removePembelianRow(btn) {
            const tbody = document.getElementById('pembelian-items-tbody');
            if (tbody.children.length <= 1) return;
            btn.closest('tr').remove();
            recalculatePembelian();
        }

        function recalculatePembelian() {
            let totalBerat = 0;
            let totalHarga = 0;

            document.querySelectorAll('#pembelian-items-tbody tr').forEach(tr => {
                const qtyEl   = tr.querySelector('.item-qty');
                const hargaEl = tr.querySelector('.item-harga-view');
                if (!qtyEl || !hargaEl) return;

                const qty   = parseFloat(qtyEl.value) || 0;
                const harga = parseFloat(hargaEl.dataset.harga) || 0;
                const sub   = qty * harga;

                totalBerat += qty;
                totalHarga += sub;

                tr.querySelector('.item-subtotal').textContent = formatRupiah(sub);
            });

            document.getElementById('total-berat-display').textContent = totalBerat.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' kg';
            document.getElementById('total-harga-display').textContent = formatRupiah(totalHarga);
        }
    </script>
@endsection