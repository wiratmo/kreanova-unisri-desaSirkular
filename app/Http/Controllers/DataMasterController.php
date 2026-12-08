<?php

namespace App\Http\Controllers;

use App\Models\BankSampah;
use App\Models\Desa;
use App\Models\Dusun;
use App\Models\User;
use App\Services\PetugasKetersediaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataMasterController extends Controller
{
    public function pengguna()
    {
        // Mengambil semua user (atau sesuaikan jika memang hanya masyarakat)
        $user = User::where('role', 'masyarakat')->get();

        // Hitung Statistik
        $totalUsers = $user->count();
        $activeUsers = $user->where('status', 'Aktif')->count();
        $inactiveUsers = $user->where('status', 'Nonaktif')->count();

        // Hitung jumlah role unik yang ada di database
        $totalRoles = $user->pluck('role')->unique()->count();

        return view('admin.manajemen.pengguna', compact('user', 'totalUsers', 'activeUsers', 'inactiveUsers', 'totalRoles'));
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        // Opsional: Cegah admin menonaktifkan akunnya sendiri
        if (Auth::user()->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        // Ubah status (jika Aktif jadi Nonaktif, jika Nonaktif jadi Aktif)
        $user->status = ($user->status === 'Aktif') ? 'Nonaktif' : 'Aktif';
        $user->save();

        return back()->with('success', 'Status pengguna berhasil diubah menjadi '.$user->status.'.');
    }

    public function mitra()
    {
        $users = User::where('role', 'mitra')->with('Mitra')->latest()->get();

        // Hitung Statistik berdasarkan status di tabel users
        $totalMitra = $users->count();
        $mitraAktif = $users->filter(fn ($u) => strtolower($u->status) === 'aktif')->count();
        $mitraNonaktif = $users->filter(fn ($u) => strtolower($u->status) === 'nonaktif')->count();
        $mitraPending = $users->filter(fn ($u) => in_array(strtolower($u->status), ['pending', 'menunggu verifikasi']))->count();

        $totalKerjaSama = 'Rp 42,8 jt';

        return view('admin.manajemen.mitra', compact('users', 'totalMitra', 'mitraAktif', 'mitraNonaktif', 'mitraPending', 'totalKerjaSama'));
    }

    public function toggleStatusMitra($id)
    {
        $user = User::with('Mitra')->findOrFail($id);

        // Toggle status di tabel users
        $user->status = (strtolower($user->status) === 'aktif') ? 'Nonaktif' : 'Aktif';
        $user->save();

        $namaMitra = $user->profilMitra->nama_perusahaan ?? $user->name;

        return back()->with('success', 'Status mitra '.$namaMitra.' berhasil diubah menjadi '.$user->status.'.');
    }

    public function verify($user_id)
    {
        $user = User::findOrFail($user_id);
        $user->status = 'Aktif';
        $user->save();

        return back()->with('success', 'Mitra berhasil diverifikasi.');
    }

    public function petugas(): View
    {
        $petugasList = User::where('role', 'petugas')
            ->with(['dusun', 'bankSampah'])
            ->latest()
            ->get();

        $dusuns = Dusun::where('status', 'Aktif')->orderBy('nama_dusun')->get();
        $banks = BankSampah::where('status', 'aktif')->orderBy('nama_bank')->get();

        $totalPetugas = $petugasList->count();
        $petugasAktif = $petugasList->filter(fn ($u) => strtolower($u->status) === 'aktif')->count();
        $petugasNonaktif = $petugasList->filter(fn ($u) => strtolower($u->status) === 'nonaktif')->count();

        $sedangBertugas = $petugasList->where('status_petugas', PetugasKetersediaanService::BERTUGAS)->count();

        return view('admin.manajemen.petugas', compact(
            'petugasList',
            'dusuns',
            'banks',
            'totalPetugas',
            'petugasAktif',
            'petugasNonaktif',
            'sedangBertugas'
        ));
    }

    public function store_petugas(
        Request $request,
        PetugasKetersediaanService $ketersediaan
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'username' => 'required|string|max:50|unique:users,username',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:150|unique:users,email',
            'dusun_id' => 'required|exists:dusun,id',
            'bank_sampah_id' => 'required|exists:bank_sampah,id',
            'armada' => 'nullable|string|max:100',
            'password' => 'required|string|min:8|confirmed',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $desa = Desa::first();

        if (! $desa) {
            return back()->with('error', 'Data desa belum tersedia. Silakan isi profil desa terlebih dahulu.');
        }

        $petugas = User::create([
            'desa_id' => $desa->id,
            'dusun_id' => $validated['dusun_id'],
            'bank_sampah_id' => $validated['bank_sampah_id'],
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'armada' => $validated['armada'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'petugas',
            'status' => $validated['status'],
        ]);
        $ketersediaan->synchronize($petugas);

        return back()->with('success', 'Akun petugas '.$validated['name'].' berhasil ditambahkan.');
    }

    public function updatePetugas(
        Request $request,
        int $id,
        PetugasKetersediaanService $ketersediaan
    ): RedirectResponse {
        $user = User::findOrFail($id);
        abort_unless($user->role === 'petugas', 404);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'phone' => 'required|string|max:20',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'dusun_id' => 'required|exists:dusun,id',
            'bank_sampah_id' => 'required|exists:bank_sampah,id',
            'armada' => 'nullable|string|max:100',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        DB::transaction(function () use ($user, $validated, $ketersediaan): void {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'dusun_id' => $validated['dusun_id'],
                'bank_sampah_id' => $validated['bank_sampah_id'],
                'armada' => $validated['armada'] ?? null,
                'status' => $validated['status'],
            ]);
            $ketersediaan->synchronize($user);
        });

        return back()->with('success', 'Data petugas '.$user->name.' berhasil diperbarui.');
    }

    public function toggleStatusPetugas(
        int $id,
        PetugasKetersediaanService $ketersediaan
    ): RedirectResponse {
        $user = User::findOrFail($id);
        abort_unless($user->role === 'petugas', 404);
        $statusBaru = (strtolower($user->status) === 'aktif') ? 'nonaktif' : 'aktif';

        DB::transaction(function () use ($user, $statusBaru, $ketersediaan): void {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->update(['status' => $statusBaru]);
            $ketersediaan->synchronize($user);
        });

        return back()->with('success', 'Status petugas '.$user->name.' diubah menjadi '.ucfirst($statusBaru).'.');
    }
}
