<?php

namespace App\Http\Controllers;

use App\Models\Departemen;
use App\Models\Magang;
use App\Services\ShiftRotasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MagangController extends Controller
{
    public function index()
    {
        return view('Karyawan.home-karyawan');
    }

    public function store(Request $request)
    {
        abort(501, 'Tambah magang melalui halaman Data Karyawan.');
    }

    public function update(Request $request, Magang $magang, ShiftRotasiService $rotasi)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'departemen' => ['required', 'string', 'max:255', Rule::exists('departemen', 'nama_departemen')],
            'asal_sekolah' => ['required', 'string', 'max:255'],
            'nama_pembimbing' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date'],
            'id_shift_awal' => ['required', Rule::exists('shift', 'id_shift')],
            'nohp' => ['nullable', 'digits_between:1,12'],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
        ]);

        $updated = DB::transaction(function () use ($validated, $magang) {
            $departemen = Departemen::query()->where('nama_departemen', $validated['departemen'])->firstOrFail();

            // Shift awal dikunci begitu sudah pernah diisi - diabaikan kalau ada
            // yang coba ganti lewat request langsung (bukan dari form yang di-disable).
            $idShiftAwal = $magang->id_shift_awal ?? $validated['id_shift_awal'];

            $magang->update([
                'id_departemen' => $departemen->id_departemen,
                'asal_sekolah' => $validated['asal_sekolah'],
                'pembimbing' => $validated['nama_pembimbing'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'id_shift_awal' => $idShiftAwal,
                'no_hp' => $validated['nohp'] ?? $magang->no_hp,
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? $magang->jenis_kelamin,
            ]);

            if ($magang->user) {
                $magang->user->update(['username' => $validated['nama']]);
            }

            return $magang->fresh()->load(['user', 'departemen']);
        });

        // Ganti shift awal, tanggal mulai/selesai, dsb bisa ngubah hasil hitungan gaji,
        // jadi langsung dihitung ulang di sini - nggak perlu nunggu job mingguan.
        $updated->calculateTotalGaji();
        $updated->refresh();

        $shiftAktif = $updated->user ? $rotasi->shiftAktif($updated->user) : null;

        return response()->json([
            'id' => 'magang-' . $updated->id_magang,
            'nik' => '-',
            'nama' => $updated->user->username ?? '-',
            'departemen' => $updated->departemen->nama_departemen ?? '-',
            'nohp' => $updated->no_hp,
            'jenis_kelamin' => $updated->jenis_kelamin,
            'tanggal_bergabung' => null,
            'status' => '-',
            'jenis_pegawai' => 'magang',
            'asal_sekolah' => $updated->asal_sekolah,
            'nama_pembimbing' => $updated->pembimbing,
            'tanggal_mulai' => $updated->tanggal_mulai,
            'tanggal_selesai' => $updated->tanggal_selesai,
            'id_shift_awal' => $updated->id_shift_awal,
            'total_gaji' => $updated->total_gaji,
            'shift_aktif' => $shiftAktif ? [
                'nama_shift' => $shiftAktif->nama_shift,
                'jam_masuk' => substr((string) $shiftAktif->jam_masuk, 0, 5),
                'jam_keluar' => substr((string) $shiftAktif->jam_keluar, 0, 5),
            ] : null,
            'foto' => null,
        ]);
    }

    public function destroy(Magang $magang)
    {
        DB::transaction(function () use ($magang) {
            $user = $magang->user;
            $magang->delete();
            if ($user) {
                $user->delete();
            }
        });

        return response()->json(['message' => 'Data magang berhasil dihapus']);
    }
}
