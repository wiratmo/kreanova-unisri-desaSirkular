@extends('layouts.admin')

@section('title', 'Kategori Sampah — DESA-SIRKULAR')
@section('page-title', 'Kategori Sampah')
@section('page-description', 'Kelola klasifikasi kategori sampah, satuan, dan harga standar per kilogram.')

@section('content')
  <!-- Ringkasan Statistik Ringkas -->
  <section aria-label="Ringkasan Kategori Sampah" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 items-stretch">
    <article class="reveal-up card-edge-primary rounded-3xl text-on-primary p-6 flex flex-col justify-between min-h-[148px]">
      <div class="flex items-center justify-between">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-white/12 ring-1 ring-white/20">
          <i data-lucide="tags" class="w-5 h-5"></i>
        </span>
        <span class="px-2.5 py-1 rounded-full bg-success-container text-on-success-container font-semibold text-xs">Total</span>
      </div>
      <div class="mt-4">
        <p class="font-display text-sm text-primary-container/90">Total Kategori</p>
        <h2 class="font-display font-bold text-3xl tracking-tight tabular-nums mt-0.5">{{ $totalKategori }}</h2>
      </div>
    </article>

    <article class="reveal-up card-edge rounded-3xl p-6 flex flex-col justify-between min-h-[148px]">
      <div class="flex items-center justify-between">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-success-container/80 text-success">
          <i data-lucide="check-circle" class="w-5 h-5"></i>
        </span>
        <span class="px-2.5 py-1 rounded-full bg-success-container text-on-success-container font-semibold text-xs">Aktif</span>
      </div>
      <div class="mt-4">
        <p class="font-display text-sm text-on-surface-variant">Kategori Aktif</p>
        <h2 class="font-display font-bold text-3xl text-on-surface tracking-tight tabular-nums mt-0.5">{{ $kategoriAktif }}</h2>
      </div>
    </article>

    <article class="reveal-up card-edge rounded-3xl p-6 flex flex-col justify-between min-h-[148px]">
      <div class="flex items-center justify-between">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-accent-container/80 text-on-accent-container">
          <i data-lucide="coins" class="w-5 h-5"></i>
        </span>
        <span class="px-2.5 py-1 rounded-full bg-warning-container text-on-warning-container font-semibold text-xs">Berharga</span>
      </div>
      <div class="mt-4">
        <p class="font-display text-sm text-on-surface-variant">Memiliki Harga</p>
        <h2 class="font-display font-bold text-3xl text-on-surface tracking-tight tabular-nums mt-0.5">{{ $kategoriBerharga }}</h2>
      </div>
    </article>

    <article class="reveal-up card-edge rounded-3xl p-6 flex flex-col justify-between min-h-[148px]">
      <div class="flex items-center justify-between">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-error-container/80 text-error">
          <i data-lucide="pause-circle" class="w-5 h-5"></i>
        </span>
        <span class="px-2.5 py-1 rounded-full bg-error-container text-on-error-container font-semibold text-xs">Nonaktif</span>
      </div>
      <div class="mt-4">
        <p class="font-display text-sm text-on-surface-variant">Kategori Nonaktif</p>
        <h2 class="font-display font-bold text-3xl text-on-surface tracking-tight tabular-nums mt-0.5">{{ $kategoriNonaktif }}</h2>
      </div>
    </article>
  </section>

  <!-- Tabel Daftar Kategori & Harga -->
  <section class="reveal-up card-edge rounded-3xl overflow-hidden">
    <div class="p-6 pb-4 border-b border-outline-variant/60 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h2 class="font-display font-bold text-2xl text-on-surface leading-tight">Daftar Kategori &amp; Harga</h2>
        <p class="text-xs text-on-surface-variant mt-1">Harga standar berlaku otomatis untuk seluruh unit bank sampah desa.</p>
      </div>

      <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
        <div class="relative min-w-[220px] flex-1 sm:w-64">
          <i data-lucide="search" class="w-4 h-4 text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input type="search" id="search-cat" oninput="filterKategori()" placeholder="Cari nama atau kode..."
            class="w-full pl-10 pr-4 py-2 rounded-full border border-outline-variant bg-surface/80 text-xs text-on-surface focus:border-primary focus:bg-surface-container focus:ring-primary">
        </div>

        <select id="filter-status" onchange="filterKategori()"
          class="rounded-full border border-outline-variant bg-surface/80 text-xs font-semibold text-on-surface py-2 pl-4 pr-9 focus:border-primary focus:bg-surface-container focus:ring-primary cursor-pointer">
          <option value="">Semua Status</option>
          <option value="aktif">Aktif</option>
          <option value="nonaktif">Nonaktif</option>
        </select>

        <button type="button" onclick="openAddKategoriModal()"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary text-on-primary hover:bg-primary-hover font-semibold text-xs shadow-xs transition shrink-0">
          <i data-lucide="plus" class="w-4 h-4 text-accent"></i>
          <span>Tambah Kategori</span>
        </button>
      </div>
    </div>

    <div class="overflow-x-auto no-scrollbar">
      <table class="w-full text-left border-collapse" id="kategori-table">
        <thead class="bg-surface/70 border-b border-outline-variant/60">
          <tr>
            <th class="px-6 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant w-14">No.</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Kategori</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Harga Standar</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant hidden md:table-cell">Deskripsi</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Status</th>
            <th class="px-6 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-outline-variant/60 text-sm">
          @forelse($kategoris as $kategori)
            @php($hargaAktif = $kategori->hargaSampah instanceof \Illuminate\Support\Collection ? $kategori->hargaSampah->first() : $kategori->hargaSampah)
            <tr class="kategori-row hover:bg-surface-container-low/80 transition-colors"
              data-status="{{ strtolower((string) $kategori->status) }}">
              <td class="px-6 py-4 font-mono text-xs text-on-surface-variant tabular-nums">{{ $loop->iteration }}</td>

              <td class="px-4 py-4">
                <div class="flex items-center gap-3">
                  @if ($kategori->gambar)
                    <img src="{{ asset('storage/'.$kategori->gambar) }}" alt="{{ $kategori->nama_kategori }}"
                      class="w-10 h-10 rounded-xl object-cover border border-outline-variant shrink-0">
                  @else
                    <div class="w-10 h-10 rounded-xl bg-primary-container/60 text-primary flex items-center justify-center shrink-0">
                      <i data-lucide="package" class="w-4 h-4"></i>
                    </div>
                  @endif
                  <div>
                    <div class="font-semibold text-on-surface">{{ $kategori->nama_kategori }}</div>
                    <div class="font-mono text-xs text-on-surface-variant">{{ $kategori->kode_kategori }}</div>
                  </div>
                </div>
              </td>

              <td class="px-4 py-4 whitespace-nowrap">
                @if ($hargaAktif)
                  <div class="font-semibold text-primary tabular-nums">
                    Rp{{ number_format((float) $hargaAktif->harga_per_kg, 0, ',', '.') }}<span class="text-xs font-normal text-on-surface-variant">/{{ $kategori->satuan }}</span>
                  </div>
                  <div class="text-[11px] text-on-surface-variant">
                    Sejak {{ $hargaAktif->berlaku_mulai ? \Carbon\Carbon::parse($hargaAktif->berlaku_mulai)->format('d M Y') : '-' }}
                  </div>
                @else
                  <span class="text-xs text-on-surface-variant">Belum diatur</span>
                @endif
              </td>

              <td class="px-4 py-4 text-xs text-on-surface-variant max-w-xs hidden md:table-cell">
                <p class="line-clamp-2">{{ $kategori->deskripsi ?: '-' }}</p>
              </td>

              <td class="px-4 py-4 whitespace-nowrap">
                @if (strtolower((string) $kategori->status) === 'aktif')
                  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-success-container text-on-success-container font-semibold text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                    Aktif
                  </span>
                @else
                  <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-error-container text-on-error-container font-semibold text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                    Nonaktif
                  </span>
                @endif
              </td>

              <td class="px-6 py-4 text-right whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-2">
                  <button type="button" onclick="openEditKategoriModal(this)"
                    data-url="{{ route('admin.kategori-sampah.update', $kategori->id) }}"
                    data-nama="{{ $kategori->nama_kategori }}"
                    data-kode="{{ $kategori->kode_kategori }}"
                    data-satuan="{{ $kategori->satuan }}"
                    data-harga="{{ $hargaAktif?->harga_per_kg ?? '' }}"
                    data-deskripsi="{{ $kategori->deskripsi ?? '' }}"
                    data-gambar="{{ $kategori->gambar ? asset('storage/'.$kategori->gambar) : '' }}"
                    data-status="{{ strtolower((string) $kategori->status) }}"
                    title="Edit"
                    aria-label="Edit {{ $kategori->nama_kategori }}"
                    class="w-9 h-9 rounded-full ring-1 ring-outline-variant bg-surface-container inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface transition">
                    <i data-lucide="pencil" class="w-4 h-4"></i>
                  </button>

                  <form method="POST" action="{{ route('admin.kategori-sampah.toggle-status', $kategori->id) }}" class="inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                      class="inline-flex items-center px-3.5 py-1.5 rounded-full ring-1 {{ strtolower((string) $kategori->status) === 'aktif' ? 'ring-outline-variant bg-surface-container text-on-surface hover:bg-surface' : 'ring-success/25 bg-success-container/60 text-on-success-container hover:bg-success-container' }} font-semibold text-xs transition">
                      {{ strtolower((string) $kategori->status) === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                  </form>

                  <button type="button" onclick="openDeleteKategoriModal(this)"
                    data-url="{{ route('admin.kategori-sampah.destroy', $kategori->id) }}"
                    data-nama="{{ $kategori->nama_kategori }}"
                    title="Hapus"
                    aria-label="Hapus {{ $kategori->nama_kategori }}"
                    class="w-9 h-9 rounded-full ring-1 ring-error/25 bg-error-container/50 inline-flex items-center justify-center text-on-error-container hover:bg-error-container transition">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                  </button>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant text-sm">
                Belum ada kategori sampah terdaftar.
              </td>
            </tr>
          @endforelse

          <tr id="kategori-empty-filter" class="hidden">
            <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant text-sm">
              Tidak ada kategori yang sesuai dengan pencarian atau filter.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface/40 flex items-center justify-between">
      <span id="kategori-count-label" class="text-xs font-medium text-on-surface-variant">Menampilkan {{ $totalKategori }} kategori sampah</span>
    </div>
  </section>
@endsection

@push('modals')
  <!-- Modal Tambah / Edit Kategori dan Harga -->
  <dialog id="modal-kategori-form" aria-labelledby="modal-kategori-title"
    class="rounded-3xl card-edge text-on-surface p-0 w-[calc(100%-2rem)] max-w-lg shadow-xl backdrop:bg-primary-deep/40">
    <header class="flex items-center justify-between px-6 py-5 border-b border-outline-variant/60">
      <h2 id="modal-kategori-title" class="font-display font-bold text-xl text-on-surface">Tambah Kategori</h2>
      <button type="button" onclick="document.getElementById('modal-kategori-form').close()" aria-label="Tutup dialog"
        class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:bg-surface">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </header>
    <form id="form-kategori" action="{{ route('admin.kategori-sampah.store') }}" method="POST"
      enctype="multipart/form-data" class="p-6 flex flex-col gap-4">
      @csrf
      <input type="hidden" name="_method" id="form-kategori-method" value="POST">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="flex flex-col gap-1.5">
          <label for="input-kategori-nama" class="text-xs font-semibold text-on-surface">Nama Kategori</label>
          <input id="input-kategori-nama" name="nama_kategori" type="text" required maxlength="100"
            placeholder="Contoh: Plastik"
            class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="input-kategori-kode" class="text-xs font-semibold text-on-surface">Kode Kategori</label>
          <input id="input-kategori-kode" name="kode_kategori" type="text" required maxlength="30"
            placeholder="Contoh: KS009"
            class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm font-mono focus:border-primary focus:bg-surface-container focus:ring-primary">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="flex flex-col gap-1.5">
          <label for="input-kategori-harga" class="text-xs font-semibold text-on-surface">Harga Standar (Rp)</label>
          <input id="input-kategori-harga" name="harga_per_kg" type="text" inputmode="numeric" required autocomplete="off"
            placeholder="3.500"
            class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm font-mono focus:border-primary focus:bg-surface-container focus:ring-primary">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="input-kategori-satuan" class="text-xs font-semibold text-on-surface">Satuan</label>
          <input id="input-kategori-satuan" name="satuan" type="text" required maxlength="20" value="kg"
            class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
        </div>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="select-kategori-status" class="text-xs font-semibold text-on-surface">Status</label>
        <select id="select-kategori-status" name="status"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
          <option value="aktif">Aktif</option>
          <option value="nonaktif">Nonaktif</option>
        </select>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="input-kategori-deskripsi" class="text-xs font-semibold text-on-surface">Deskripsi (opsional)</label>
        <textarea id="input-kategori-deskripsi" name="deskripsi" rows="2"
          placeholder="Keterangan kondisi sampah yang diterima..."
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary"></textarea>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="input-kategori-gambar" class="text-xs font-semibold text-on-surface">Gambar Kategori (opsional)</label>
        <div class="flex items-center gap-3">
          <img id="preview-kategori-gambar" src="" alt="Pratinjau gambar kategori"
            class="w-14 h-14 rounded-2xl object-cover border border-outline-variant hidden shrink-0">
          <input id="input-kategori-gambar" name="gambar" type="file"
            accept="image/jpeg,image/png,image/webp"
            class="block w-full text-xs text-on-surface-variant file:mr-3 file:px-4 file:py-2 file:rounded-full file:border-0 file:bg-primary-container file:text-on-primary-container file:font-semibold file:text-xs hover:file:bg-primary/15 cursor-pointer">
        </div>
      </div>

      <div class="pt-4 border-t border-outline-variant/60 flex items-center justify-end gap-3">
        <button type="button" onclick="document.getElementById('modal-kategori-form').close()"
          class="px-5 py-2.5 rounded-full ring-1 ring-outline-variant bg-surface-container text-on-surface font-semibold text-xs hover:bg-surface transition">
          Batal
        </button>
        <button type="submit"
          class="px-5 py-2.5 rounded-full bg-primary text-on-primary hover:bg-primary-hover font-semibold text-xs transition">
          Simpan Kategori
        </button>
      </div>
    </form>
  </dialog>

  <!-- Modal Hapus Kategori -->
  <dialog id="modal-kategori-hapus" role="alertdialog" aria-labelledby="modal-kategori-hapus-title"
    class="rounded-3xl card-edge text-on-surface p-0 w-[calc(100%-2rem)] max-w-md shadow-xl backdrop:bg-primary-deep/40">
    <header class="px-6 py-5 border-b border-outline-variant/60">
      <h2 id="modal-kategori-hapus-title" class="font-display font-bold text-xl text-on-surface">Hapus Kategori?</h2>
    </header>
    <form id="form-kategori-hapus" method="POST">
      @csrf
      @method('DELETE')
      <div class="p-6">
        <p class="text-sm text-on-surface-variant leading-relaxed">
          Apakah Anda yakin ingin menghapus kategori <strong id="hapus-kategori-nama" class="text-on-surface">-</strong> beserta data harganya?
        </p>
      </div>
      <footer class="flex items-center justify-end gap-3 px-6 py-4 border-t border-outline-variant/60 bg-surface">
        <button type="button" onclick="document.getElementById('modal-kategori-hapus').close()"
          class="px-5 py-2.5 rounded-full ring-1 ring-outline-variant bg-surface-container font-semibold text-xs hover:bg-surface-container-low transition">
          Batal
        </button>
        <button type="submit"
          class="px-5 py-2.5 rounded-full bg-error text-on-primary font-semibold text-xs transition">
          Ya, Hapus
        </button>
      </footer>
    </form>
  </dialog>
@endpush

@push('js')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) lucide.createIcons();

      document.getElementById('input-kategori-gambar')?.addEventListener('change', (event) => {
        const file = event.target.files && event.target.files[0];
        setPreviewKategoriGambar(file ? URL.createObjectURL(file) : '');
      });

      const hargaInput = document.getElementById('input-kategori-harga');

      hargaInput?.addEventListener('input', () => {
        hargaInput.value = formatHargaKategori(hargaInput.value);
      });

      document.getElementById('form-kategori')?.addEventListener('submit', () => {
        if (hargaInput) {
          hargaInput.value = hargaInput.value.replace(/\D/g, '');
        }
      });
    });

    function formatHargaKategori(value) {
      const digits = String(value ?? '').replace(/\D/g, '');

      return digits === '' ? '' : new Intl.NumberFormat('id-ID').format(Number(digits));
    }

    function setPreviewKategoriGambar(url) {
      const preview = document.getElementById('preview-kategori-gambar');
      if (url) {
        preview.src = url;
        preview.classList.remove('hidden');
      } else {
        preview.removeAttribute('src');
        preview.classList.add('hidden');
      }
    }

    function filterKategori() {
      const q = (document.getElementById('search-cat').value || '').toLowerCase().trim();
      const status = document.getElementById('filter-status').value.toLowerCase();
      const rows = document.querySelectorAll('#kategori-table tbody tr.kategori-row');
      let visibleCount = 0;

      rows.forEach(row => {
        const matchQ = !q || row.innerText.toLowerCase().includes(q);
        const matchS = !status || row.dataset.status === status;
        const isVisible = matchQ && matchS;

        row.style.display = isVisible ? '' : 'none';
        if (isVisible) visibleCount++;
      });

      const emptyRow = document.getElementById('kategori-empty-filter');
      if (emptyRow && rows.length > 0) {
        emptyRow.classList.toggle('hidden', visibleCount > 0);
      }

      const countLabel = document.getElementById('kategori-count-label');
      if (countLabel) {
        countLabel.textContent = `Menampilkan ${visibleCount} kategori sampah`;
      }
    }

    function openAddKategoriModal() {
      const form = document.getElementById('form-kategori');
      form.action = "{{ route('admin.kategori-sampah.store') }}";
      document.getElementById('form-kategori-method').value = 'POST';
      document.getElementById('modal-kategori-title').textContent = 'Tambah Kategori';
      document.getElementById('input-kategori-nama').value = '';
      document.getElementById('input-kategori-kode').value = '';
      document.getElementById('input-kategori-harga').value = '';
      document.getElementById('input-kategori-satuan').value = 'kg';
      document.getElementById('select-kategori-status').value = 'aktif';
      document.getElementById('input-kategori-deskripsi').value = '';
      document.getElementById('input-kategori-gambar').value = '';
      setPreviewKategoriGambar('');
      document.getElementById('modal-kategori-form').showModal();
    }

    function openEditKategoriModal(btn) {
      const form = document.getElementById('form-kategori');
      form.action = btn.dataset.url;
      document.getElementById('form-kategori-method').value = 'PUT';
      document.getElementById('modal-kategori-title').textContent = 'Edit Kategori';
      document.getElementById('input-kategori-nama').value = btn.dataset.nama;
      document.getElementById('input-kategori-kode').value = btn.dataset.kode;
      const harga = Number(btn.dataset.harga);
      document.getElementById('input-kategori-harga').value = btn.dataset.harga && Number.isFinite(harga)
        ? formatHargaKategori(Math.round(harga))
        : '';
      document.getElementById('input-kategori-satuan').value = btn.dataset.satuan;
      document.getElementById('select-kategori-status').value = btn.dataset.status;
      document.getElementById('input-kategori-deskripsi').value = btn.dataset.deskripsi;
      document.getElementById('input-kategori-gambar').value = '';
      setPreviewKategoriGambar(btn.dataset.gambar || '');
      document.getElementById('modal-kategori-form').showModal();
    }

    function openDeleteKategoriModal(btn) {
      document.getElementById('form-kategori-hapus').action = btn.dataset.url;
      document.getElementById('hapus-kategori-nama').textContent = btn.dataset.nama;
      document.getElementById('modal-kategori-hapus').showModal();
    }
  </script>
@endpush