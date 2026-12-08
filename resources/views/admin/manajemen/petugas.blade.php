@extends('layouts.admin')

@section('title', 'Manajemen Petugas — DESA-SIRKULAR')
@section('page-title', 'Manajemen Petugas')
@section('page-description', 'Kelola akun petugas pengangkut sampah, wilayah tugas dusun, dan armada operasional.')

@section('content')
  <!-- KPI Cards (Gaya Bento Card-Edge) -->
  <section aria-label="Ringkasan Statistik Petugas" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 items-stretch">
    <!-- Card 1: Total Petugas (Featured Primary Card) -->
    <article class="reveal-up card-edge-primary rounded-3xl text-on-primary p-6 flex flex-col justify-between min-h-[164px]" style="transition-delay: 40ms;">
      <div class="flex items-center justify-between gap-3">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-white/12 ring-1 ring-white/20 text-on-primary">
          <i data-lucide="user-cog" class="w-5 h-5"></i>
        </span>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-success-container text-on-success-container font-semibold text-xs">
          Terdaftar
        </span>
      </div>
      <div class="mt-5">
        <h2 class="font-display font-medium text-base text-primary-container/90">Total Petugas</h2>
        <div class="flex items-baseline gap-2 mt-1">
          <span class="font-display font-bold text-3xl sm:text-4xl tracking-tight tabular-nums">{{ $totalPetugas }}</span>
          <span class="font-display text-sm font-medium text-primary-container/80">Personel</span>
        </div>
      </div>
    </article>

    <!-- Card 2: Petugas Aktif -->
    <article class="reveal-up card-edge rounded-3xl p-6 flex flex-col justify-between min-h-[164px]" style="transition-delay: 90ms;">
      <div class="flex items-center justify-between gap-3">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-success-container/80 ring-1 ring-success/20 text-success">
          <i data-lucide="user-check" class="w-5 h-5"></i>
        </span>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-success-container text-on-success-container font-semibold text-xs">
          Siap Jemput
        </span>
      </div>
      <div class="mt-5">
        <h2 class="font-display font-medium text-base text-on-surface-variant">Petugas Aktif</h2>
        <div class="flex items-baseline gap-2 mt-1">
          <span class="font-display font-bold text-3xl sm:text-4xl text-on-surface tracking-tight tabular-nums">{{ $petugasAktif }}</span>
          <span class="font-display text-sm font-bold text-success">Aktif</span>
        </div>
      </div>
    </article>

    <!-- Card 3: Sedang Bertugas -->
    <article class="reveal-up card-edge rounded-3xl p-6 flex flex-col justify-between min-h-[164px]" style="transition-delay: 140ms;">
      <div class="flex items-center justify-between gap-3">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-accent-container/80 ring-1 ring-warning/25 text-on-accent-container">
          <i data-lucide="truck" class="w-5 h-5"></i>
        </span>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-warning-container text-on-warning-container font-semibold text-xs">
          Lapangan
        </span>
      </div>
      <div class="mt-5">
        <h2 class="font-display font-medium text-base text-on-surface-variant">Sedang Bertugas</h2>
        <div class="flex items-baseline gap-2 mt-1">
          <span class="font-display font-bold text-3xl sm:text-4xl text-on-surface tracking-tight tabular-nums">{{ $sedangBertugas }}</span>
          <span class="font-display text-sm font-bold text-on-surface-variant">Armada</span>
        </div>
      </div>
    </article>

    <!-- Card 4: Petugas Nonaktif -->
    <article class="reveal-up card-edge rounded-3xl p-6 flex flex-col justify-between min-h-[164px]" style="transition-delay: 190ms;">
      <div class="flex items-center justify-between gap-3">
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-error-container/80 ring-1 ring-error/20 text-error">
          <i data-lucide="user-x" class="w-5 h-5"></i>
        </span>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-error-container text-on-error-container font-semibold text-xs">
          Cuti / Off
        </span>
      </div>
      <div class="mt-5">
        <h2 class="font-display font-medium text-base text-on-surface-variant">Petugas Nonaktif</h2>
        <div class="flex items-baseline gap-2 mt-1">
          <span class="font-display font-bold text-3xl sm:text-4xl text-on-surface tracking-tight tabular-nums">{{ $petugasNonaktif }}</span>
          <span class="font-display text-sm font-bold text-on-surface-variant">Personel</span>
        </div>
      </div>
    </article>
  </section>

  <!-- Form Tambah Petugas -->
  <section class="reveal-up card-edge rounded-3xl overflow-hidden">
    <div class="p-6 pb-4 border-b border-outline-variant/60 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h2 class="font-display font-bold text-2xl text-on-surface leading-tight">Tambah Petugas Baru</h2>
        <p class="text-xs text-on-surface-variant mt-1">Daftarkan akun petugas lapangan beserta wilayah tugas dusun dan armadanya.</p>
      </div>
      <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-primary-container text-on-primary-container font-semibold text-xs shrink-0">
        <span class="w-2 h-2 rounded-full bg-primary"></span>
        Role: Petugas
      </span>
    </div>

    <form action="{{ route('admin.manajemen.petugas.store') }}" method="POST" class="p-6 grid grid-cols-1 md:grid-cols-3 gap-5">
      @csrf
      <div class="flex flex-col gap-1.5">
        <label for="petugas-nama" class="text-xs font-semibold text-on-surface">Nama Lengkap</label>
        <input id="petugas-nama" name="name" value="{{ old('name') }}" type="text" required placeholder="Contoh: Budi Santoso"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:bg-surface-container focus:ring-primary">
        @error('name')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-username" class="text-xs font-semibold text-on-surface">Username</label>
        <input id="petugas-username" name="username" value="{{ old('username') }}" type="text" required placeholder="budi.armada"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:bg-surface-container focus:ring-primary">
        @error('username')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-hp" class="text-xs font-semibold text-on-surface">Nomor HP</label>
        <input id="petugas-hp" name="phone" value="{{ old('phone') }}" type="tel" required placeholder="0856xxxxxxxx"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:bg-surface-container focus:ring-primary">
        @error('phone')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-email" class="text-xs font-semibold text-on-surface">Email</label>
        <input id="petugas-email" name="email" value="{{ old('email') }}" type="email" required placeholder="petugas@desasirkular.id"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:bg-surface-container focus:ring-primary">
        @error('email')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-wilayah" class="text-xs font-semibold text-on-surface">Wilayah Tugas (Dusun)</label>
        <select id="petugas-wilayah" name="dusun_id" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:bg-surface-container focus:ring-primary">
          <option value="">Pilih Dusun</option>
          @foreach($dusuns as $dusun)
            <option value="{{ $dusun->id }}" @selected(old('dusun_id') == $dusun->id)>Dusun {{ $dusun->nama_dusun }}</option>
          @endforeach
        </select>
        @error('dusun_id')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-bank" class="text-xs font-semibold text-on-surface">Bank Sampah</label>
        <select id="petugas-bank" name="bank_sampah_id" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:bg-surface-container focus:ring-primary">
          <option value="">Pilih Bank Sampah</option>
          @foreach($banks as $bank)
            <option value="{{ $bank->id }}" @selected(old('bank_sampah_id') == $bank->id)>{{ $bank->nama_bank }}</option>
          @endforeach
        </select>
        @error('bank_sampah_id')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-armada" class="text-xs font-semibold text-on-surface">Kendaraan / Armada</label>
        <input id="petugas-armada" name="armada" value="{{ old('armada') }}" type="text" placeholder="Motor Roda Tiga (AD 4412 AB)"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:bg-surface-container focus:ring-primary">
        @error('armada')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-password" class="text-xs font-semibold text-on-surface">Password</label>
        <input id="petugas-password" name="password" type="password" required placeholder="Minimal 8 karakter"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:bg-surface-container focus:ring-primary">
        @error('password')
          <span class="text-xs font-medium text-error">{{ $message }}</span>
        @enderror
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-konfirmasi" class="text-xs font-semibold text-on-surface">Konfirmasi Password</label>
        <input id="petugas-konfirmasi" name="password_confirmation" type="password" required placeholder="Ulangi password"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:border-primary focus:bg-surface-container focus:ring-primary">
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="petugas-status" class="text-xs font-semibold text-on-surface">Status Akun</label>
        <select id="petugas-status" name="status"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:bg-surface-container focus:ring-primary">
          <option value="aktif" @selected(old('status', 'aktif') == 'aktif')>Aktif</option>
          <option value="nonaktif" @selected(old('status') == 'nonaktif')>Nonaktif</option>
        </select>
      </div>

      <div class="md:col-span-3 pt-4 border-t border-outline-variant/60 flex items-center justify-end gap-3">
        <button type="reset"
          class="px-5 py-2.5 rounded-full ring-1 ring-outline-variant bg-surface-container text-on-surface hover:bg-surface font-semibold text-xs transition">
          Reset Form
        </button>
        <button type="submit"
          class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary text-on-primary hover:bg-primary-hover font-semibold text-xs shadow-xs transition">
          <i data-lucide="user-plus" class="w-4 h-4 text-accent"></i>
          <span>Tambah Petugas</span>
        </button>
      </div>
    </form>
  </section>

  <!-- Daftar Petugas Table -->
  <section class="reveal-up card-edge rounded-3xl overflow-hidden">
    <div class="p-6 pb-4 border-b border-outline-variant/60 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h2 class="font-display font-bold text-2xl text-on-surface leading-tight">Daftar Petugas Lapangan</h2>
        <p class="text-xs text-on-surface-variant mt-1">Cari atau filter status keaktifan petugas pengangkut sampah.</p>
      </div>

      <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
        <div class="relative min-w-[240px] flex-1 sm:w-72">
          <i data-lucide="search" class="w-4 h-4 text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input type="search" id="search-petugas" oninput="filterPetugas()" placeholder="Cari nama, username, wilayah..."
            class="w-full pl-10 pr-4 py-2 rounded-full border border-outline-variant bg-surface/80 text-xs text-on-surface placeholder:text-on-surface-variant/70 focus:border-primary focus:bg-surface-container focus:ring-primary">
        </div>

        <select id="filter-status-petugas" onchange="filterPetugas()"
          class="rounded-full border border-outline-variant bg-surface/80 text-xs font-semibold text-on-surface py-2 pl-4 pr-9 focus:border-primary focus:bg-surface-container focus:ring-primary">
          <option value="">Semua Status</option>
          <option value="aktif">Aktif</option>
          <option value="nonaktif">Nonaktif</option>
        </select>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse" id="petugas-table">
        <thead class="bg-surface/70 border-b border-outline-variant/60">
          <tr>
            <th class="px-6 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">No.</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Nama Petugas</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Username</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Email</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Nomor HP</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Wilayah Tugas</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Armada</th>
            <th class="px-4 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant">Status</th>
            <th class="px-6 py-3.5 text-[11px] font-bold tracking-wider uppercase text-on-surface-variant text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-outline-variant/60 text-sm">
          @forelse($petugasList as $p)
            <tr class="hover:bg-surface-container-low/80 transition-colors" data-status="{{ strtolower($p->status) }}">
              <td class="px-6 py-4 font-mono text-xs text-on-surface-variant tabular-nums">{{ $loop->iteration }}</td>
              <td class="px-4 py-4 font-semibold text-on-surface whitespace-nowrap">{{ $p->name }}</td>
              <td class="px-4 py-4 font-mono text-xs text-on-surface-variant whitespace-nowrap">{{ $p->username }}</td>
              <td class="px-4 py-4 text-xs text-on-surface-variant whitespace-nowrap">{{ $p->email }}</td>
              <td class="px-4 py-4 font-mono text-xs tabular-nums whitespace-nowrap">{{ $p->phone ?? '-' }}</td>
              <td class="px-4 py-4 text-xs font-medium text-on-surface whitespace-nowrap">
                {{ $p->dusun ? 'Dusun ' . $p->dusun->nama_dusun : '-' }}
                <span class="block text-[11px] font-normal text-on-surface-variant">
                  {{ $p->bankSampah?->nama_bank ?? 'Belum terhubung ke bank' }}
                </span>
              </td>
              <td class="px-4 py-4 text-xs text-on-surface-variant whitespace-nowrap">{{ $p->armada ?? '-' }}</td>
              <td class="px-4 py-4 whitespace-nowrap">
                @if(strtolower($p->status) === 'aktif')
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
                  <button type="button"
                    onclick="openEditPetugasModal(this)"
                    data-url="{{ route('admin.manajemen.petugas.update', $p->id) }}"
                    data-name="{{ $p->name }}"
                    data-username="{{ $p->username }}"
                    data-phone="{{ $p->phone }}"
                    data-email="{{ $p->email }}"
                    data-dusun="{{ $p->dusun_id }}"
                    data-bank="{{ $p->bank_sampah_id }}"
                    data-armada="{{ $p->armada }}"
                    data-status="{{ strtolower($p->status) }}"
                    aria-label="Edit data {{ $p->name }}"
                    title="Edit"
                    class="w-9 h-9 rounded-full ring-1 ring-outline-variant bg-surface-container inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface transition">
                    <i data-lucide="pencil" class="w-4 h-4"></i>
                  </button>

                  <form action="{{ route('admin.manajemen.petugas.toggle-status', $p->id) }}" method="POST" class="inline form-petugas-action">
                    @csrf
                    @method('PATCH')
                    @if(strtolower($p->status) === 'aktif')
                      <button type="button"
                        data-action="nonaktifkan"
                        data-name="{{ $p->name }}"
                        class="btn-confirm-petugas inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full ring-1 ring-error/25 bg-error-container/60 text-on-error-container hover:bg-error-container font-semibold text-xs transition">
                        Nonaktifkan
                      </button>
                    @else
                      <button type="button"
                        data-action="aktifkan"
                        data-name="{{ $p->name }}"
                        class="btn-confirm-petugas inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full ring-1 ring-success/25 bg-success-container/60 text-on-success-container hover:bg-success-container font-semibold text-xs transition">
                        Aktifkan
                      </button>
                    @endif
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="px-6 py-12 text-center text-on-surface-variant text-sm">
                Belum ada data petugas terdaftar.
              </td>
            </tr>
          @endforelse
          <tr id="petugas-empty-filter" class="hidden">
            <td colspan="9" class="px-6 py-12 text-center text-on-surface-variant text-sm">
              Tidak ada petugas yang sesuai dengan kata kunci atau filter status.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface/40 flex items-center justify-between">
      <span id="petugas-count-label" class="text-xs font-medium text-on-surface-variant">Menampilkan {{ $totalPetugas }} petugas</span>
    </div>
  </section>
@endsection

@push('modals')
  <!-- Modal Edit Petugas -->
  <dialog id="modal-edit-petugas" class="rounded-3xl card-edge text-on-surface p-0 w-[calc(100%-2rem)] max-w-lg shadow-xl backdrop:bg-primary-deep/40">
    <header class="flex items-center justify-between px-6 py-5 border-b border-outline-variant/60">
      <h2 class="font-display font-bold text-xl text-on-surface">Edit Data Petugas</h2>
      <button type="button" onclick="document.getElementById('modal-edit-petugas').close()" aria-label="Tutup modal edit"
        class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:bg-surface">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </header>
    <form id="form-edit-petugas" method="POST" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
      @csrf
      @method('PUT')
      <div class="flex flex-col gap-1.5">
        <label for="edit-petugas-name" class="text-xs font-semibold text-on-surface">Nama Lengkap</label>
        <input id="edit-petugas-name" name="name" type="text" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="edit-petugas-username" class="text-xs font-semibold text-on-surface">Username</label>
        <input id="edit-petugas-username" name="username" type="text" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm font-mono focus:border-primary focus:bg-surface-container focus:ring-primary">
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="edit-petugas-phone" class="text-xs font-semibold text-on-surface">Nomor HP</label>
        <input id="edit-petugas-phone" name="phone" type="tel" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="edit-petugas-email" class="text-xs font-semibold text-on-surface">Email</label>
        <input id="edit-petugas-email" name="email" type="email" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="edit-petugas-dusun" class="text-xs font-semibold text-on-surface">Wilayah Tugas (Dusun)</label>
        <select id="edit-petugas-dusun" name="dusun_id" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
          @foreach($dusuns as $dusun)
            <option value="{{ $dusun->id }}">Dusun {{ $dusun->nama_dusun }}</option>
          @endforeach
        </select>
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="edit-petugas-bank" class="text-xs font-semibold text-on-surface">Bank Sampah</label>
        <select id="edit-petugas-bank" name="bank_sampah_id" required
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
          <option value="">Pilih Bank Sampah</option>
          @foreach($banks as $bank)
            <option value="{{ $bank->id }}">{{ $bank->nama_bank }}</option>
          @endforeach
        </select>
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="edit-petugas-armada" class="text-xs font-semibold text-on-surface">Kendaraan / Armada</label>
        <input id="edit-petugas-armada" name="armada" type="text"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
      </div>
      <div class="sm:col-span-2 flex flex-col gap-1.5">
        <label for="edit-petugas-status" class="text-xs font-semibold text-on-surface">Status Akun</label>
        <select id="edit-petugas-status" name="status"
          class="rounded-2xl border border-outline-variant bg-surface/70 px-4 py-2.5 text-sm focus:border-primary focus:bg-surface-container focus:ring-primary">
          <option value="aktif">Aktif</option>
          <option value="nonaktif">Nonaktif</option>
        </select>
      </div>
      <div class="sm:col-span-2 pt-4 border-t border-outline-variant/60 flex justify-end gap-3">
        <button type="button" onclick="document.getElementById('modal-edit-petugas').close()"
          class="px-5 py-2.5 rounded-full ring-1 ring-outline-variant bg-surface-container font-semibold text-xs hover:bg-surface transition">
          Batal
        </button>
        <button type="button" id="btn-trigger-confirm-edit-petugas"
          class="px-5 py-2.5 rounded-full bg-primary text-on-primary hover:bg-primary-hover font-semibold text-xs transition">
          Simpan Perubahan
        </button>
      </div>
    </form>
  </dialog>

  <!-- Modal Konfirmasi Aksi Petugas -->
  <dialog id="modal-confirm-petugas" role="alertdialog" aria-labelledby="modal-confirm-petugas-title"
    class="rounded-3xl card-edge text-on-surface p-0 w-[calc(100%-2rem)] max-w-md shadow-xl backdrop:bg-primary-deep/40">
    <header class="px-6 py-5 border-b border-outline-variant/60">
      <h2 id="modal-confirm-petugas-title" class="font-display font-bold text-xl text-on-surface">Konfirmasi Perubahan</h2>
    </header>
    <div class="p-6">
      <p class="text-sm text-on-surface-variant leading-relaxed" id="confirm-petugas-message">
        Apakah Anda yakin ingin melanjutkan tindakan ini?
      </p>
    </div>
    <footer class="flex items-center justify-end gap-3 px-6 py-4 border-t border-outline-variant/60 bg-surface">
      <button type="button" id="btn-cancel-petugas-confirm"
        class="px-5 py-2.5 rounded-full ring-1 ring-outline-variant bg-surface-container text-on-surface font-semibold text-xs hover:bg-surface-container-low transition">
        Batal
      </button>
      <button type="button" id="btn-yes-petugas-confirm"
        class="px-5 py-2.5 rounded-full bg-primary text-on-primary font-semibold text-xs transition">
        Ya, Lanjutkan
      </button>
    </footer>
  </dialog>
@endpush

@push('js')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) lucide.createIcons();

      const modalConfirm = document.getElementById('modal-confirm-petugas');
      const confirmTitle = document.getElementById('modal-confirm-petugas-title');
      const confirmMsg   = document.getElementById('confirm-petugas-message');
      const btnYes       = document.getElementById('btn-yes-petugas-confirm');
      const btnCancel    = document.getElementById('btn-cancel-petugas-confirm');

      let pendingPetugasForm = null;

      // Konfirmasi sebelum simpan Edit Petugas
      document.getElementById('btn-trigger-confirm-edit-petugas')?.addEventListener('click', () => {
        const formEdit = document.getElementById('form-edit-petugas');
        if (!formEdit.reportValidity()) return;

        const nama = document.getElementById('edit-petugas-name').value || 'ini';
        pendingPetugasForm = formEdit;

        confirmTitle.textContent = 'Konfirmasi Edit Petugas';
        confirmMsg.innerHTML = `Apakah Anda yakin ingin menyimpan perubahan data petugas <strong>${nama}</strong>?`;
        btnYes.className = 'px-5 py-2.5 rounded-full bg-primary text-on-primary hover:bg-primary-hover font-semibold text-xs transition';

        modalConfirm.showModal();
      });

      // Konfirmasi sebelum Aktifkan / Nonaktifkan Petugas
      document.querySelectorAll('.btn-confirm-petugas').forEach(btn => {
        btn.addEventListener('click', function () {
          pendingPetugasForm = this.closest('.form-petugas-action');
          const action = this.dataset.action;
          const name   = this.dataset.name;

          confirmTitle.textContent = 'Konfirmasi Ubah Status';
          confirmMsg.innerHTML = `Apakah Anda yakin ingin <strong>${action}</strong> petugas <strong>${name}</strong>?`;

          if (action === 'nonaktifkan') {
            btnYes.className = 'px-5 py-2.5 rounded-full bg-error text-on-primary font-semibold text-xs transition';
          } else {
            btnYes.className = 'px-5 py-2.5 rounded-full bg-success text-on-primary font-semibold text-xs transition';
          }

          modalConfirm.showModal();
        });
      });

      btnYes.addEventListener('click', () => {
        if (pendingPetugasForm) pendingPetugasForm.submit();
      });

      btnCancel.addEventListener('click', () => {
        modalConfirm.close();
        pendingPetugasForm = null;
      });

      modalConfirm.addEventListener('click', e => {
        if (e.target === modalConfirm) {
          modalConfirm.close();
          pendingPetugasForm = null;
        }
      });
    });

    function openEditPetugasModal(btn) {
      const d = btn.dataset;
      document.getElementById('form-edit-petugas').action = d.url;
      document.getElementById('edit-petugas-name').value = d.name;
      document.getElementById('edit-petugas-username').value = d.username;
      document.getElementById('edit-petugas-phone').value = d.phone;
      document.getElementById('edit-petugas-email').value = d.email;
      document.getElementById('edit-petugas-dusun').value = d.dusun;
      document.getElementById('edit-petugas-bank').value = d.bank;
      document.getElementById('edit-petugas-armada').value = d.armada;
      document.getElementById('edit-petugas-status').value = d.status;
      document.getElementById('modal-edit-petugas').showModal();
    }

    function filterPetugas() {
      const q = document.getElementById('search-petugas').value.toLowerCase();
      const status = document.getElementById('filter-status-petugas').value.toLowerCase();
      const rows = document.querySelectorAll('#petugas-table tbody tr[data-status]');
      let visibleCount = 0;

      rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        const rowStatus = row.dataset.status;

        const matchQ = !q || text.includes(q);
        const matchS = !status || rowStatus === status;
        const isVisible = matchQ && matchS;

        row.style.display = isVisible ? '' : 'none';
        if (isVisible) visibleCount++;
      });

      const emptyRow = document.getElementById('petugas-empty-filter');
      if (emptyRow && rows.length > 0) {
        emptyRow.classList.toggle('hidden', visibleCount > 0);
      }

      const countLabel = document.getElementById('petugas-count-label');
      if (countLabel) {
        countLabel.textContent = `Menampilkan ${visibleCount} petugas`;
      }
    }
  </script>
@endpush