<?php

namespace App\Http\Controllers;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Magang;
use App\Models\User;
use App\Services\ShiftRotasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KaryawanController extends Controller
{
    public function get(ShiftRotasiService $rotasi)
    {
        $karyawanRows = Karyawan::query()
            ->with(['user', 'jabatan', 'departemen'])
            ->orderByDesc('id_karyawan')
            ->get()
            ->map(function (Karyawan $karyawan) {
                return [
                    'id' => $karyawan->id_karyawan,
                    'nik' => $karyawan->nik,
                    'nama' => $karyawan->user->username ?? '-',
                    'jabatan' => $karyawan->jabatan->nama_jabatan ?? '-',
                    'departemen' => $karyawan->departemen->nama_departemen ?? '-',
                    'nohp' => $karyawan->nohp,
                    'jenis_kelamin' => $karyawan->jenis_kelamin,
                    'tanggal_bergabung' => $karyawan->tgl_bergabung,
                    'status' => $karyawan->status,
                    'total_gaji' => $karyawan->total_gaji,
                    'jenis_pegawai' => $karyawan->user->role ?? 'karyawan',
                    // Karyawan tetap tidak ikut rotasi shift, sesuai desain
                    'shift_aktif' => null,
                    'foto' => null,
                ];
            })
            ->values();

        $magangRows = Magang::query()
            ->with(['user', 'departemen'])
            ->orderByDesc('id_magang')
            ->get()
            ->map(function (Magang $magang) use ($rotasi) {
                $shiftAktif = $magang->user ? $rotasi->shiftAktif($magang->user) : null;

                return [
                    'id' => 'magang-' . $magang->id_magang,
                    'nik' => '-',
                    'nama' => $magang->user->username ?? '-',
                    'departemen' => $magang->departemen->nama_departemen ?? '-',
                    'nohp' => $magang->no_hp,
                    'jenis_kelamin' => $magang->jenis_kelamin,
                    'tanggal_bergabung' => null,
                    'status' => '-',
                    'total_gaji' => $magang->total_gaji,
                    'jenis_pegawai' => 'magang',
                    'asal_sekolah' => $magang->asal_sekolah,
                    'nama_pembimbing' => $magang->pembimbing,
                    'tanggal_mulai' => $magang->tanggal_mulai,
                    'tanggal_selesai' => $magang->tanggal_selesai,
                    'id_shift_awal' => $magang->id_shift_awal,
                    'shift_aktif' => $shiftAktif ? [
                        'nama_shift' => $shiftAktif->nama_shift,
                        'jam_masuk' => substr((string) $shiftAktif->jam_masuk, 0, 5),
                        'jam_keluar' => substr((string) $shiftAktif->jam_keluar, 0, 5),
                    ] : null,
                    'foto' => null,
                ];
            })
            ->values();

        $rows = $karyawanRows->concat($magangRows)->values();

        return response()->json($rows);
    }

    public function create(Request $request): JsonResponse
    {
        $jenis = $request->validate([
            'jenis_pegawai' => ['required', Rule::in(['karyawan', 'magang'])],
        ])['jenis_pegawai'];

        return $jenis === 'magang'
            ? $this->storeMagang($request)
            : $this->storeKaryawan($request);
    }

    protected function storeKaryawan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:255', 'unique:karyawan,nik'],
            'nama' => ['required', 'string', 'max:255', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'jabatan' => ['required', 'string', 'max:255', Rule::exists('jabatan', 'nama_jabatan')],
            'departemen' => ['required', 'string', 'max:255', Rule::exists('departemen', 'nama_departemen')],
            'nohp' => ['nullable', 'digits_between:1,12'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'tanggal_bergabung' => ['required', 'date'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $saved = DB::transaction(function () use ($validated) {
            $user = User::query()->create([
                'username' => $validated['nama'],
                'password' => $validated['password'],
                'role' => 'karyawan',
            ]);

            $jabatan = Jabatan::query()
                ->where('nama_jabatan', $validated['jabatan'])
                ->firstOrFail();
            $departemen = Departemen::query()
                ->where('nama_departemen', $validated['departemen'])
                ->firstOrFail();

            return Karyawan::query()->create([
                'nik' => $validated['nik'],
                'user_id' => $user->getKey(),
                'id_jabatan' => $jabatan->id_jabatan,
                'id_departemen' => $departemen->id_departemen,
                'nohp' => ($validated['nohp'] ?? '') !== '' ? $validated['nohp'] : '-',
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tgl_bergabung' => $validated['tanggal_bergabung'],
                'status' => $validated['status'],
                'total_gaji' => $jabatan->gaji_pokok,
            ]);
        });

        $saved->load(['user', 'jabatan', 'departemen']);

        return response()->json([
            'id' => $saved->id_karyawan,
            'nik' => $saved->nik,
            'nama' => $saved->user->username ?? '-',
            'jabatan' => $saved->jabatan->nama_jabatan ?? '-',
            'departemen' => $saved->departemen->nama_departemen ?? '-',
            'nohp' => $saved->nohp,
            'jenis_kelamin' => $saved->jenis_kelamin,
            'tanggal_bergabung' => $saved->tgl_bergabung,
            'status' => $saved->status,
            'jenis_pegawai' => $saved->user->role ?? 'karyawan',
            'shift_aktif' => null,
            'foto' => null,
        ], 201);
    }

    protected function storeMagang(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'departemen' => ['required', 'string', 'max:255', Rule::exists('departemen', 'nama_departemen')],
            'asal_sekolah' => ['required', 'string', 'max:255'],
            'nama_pembimbing' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date'],
            'id_shift_awal' => ['required', Rule::exists('shift', 'id_shift')],
            'nohp' => ['nullable', 'digits_between:1,12'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
        ]);

        $magang = DB::transaction(function () use ($validated) {
            $user = User::query()->create([
                'username' => $validated['nama'],
                'password' => $validated['password'],
                'role' => 'magang',
            ]);

            $departemen = Departemen::query()
                ->where('nama_departemen', $validated['departemen'])
                ->firstOrFail();

            return Magang::query()->create([
                'user_id' => $user->getKey(),
                'id_departemen' => $departemen->id_departemen,
                'asal_sekolah' => $validated['asal_sekolah'],
                'no_hp' => ($validated['nohp'] ?? '') !== '' ? $validated['nohp'] : '-',
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'id_shift_awal' => $validated['id_shift_awal'],
                'pembimbing' => $validated['nama_pembimbing'],
            ]);
        });

        $magang->load(['user', 'departemen']);
        $magang->calculateTotalGaji();
        $magang->refresh();

        $shiftAktif = $magang->user ? app(ShiftRotasiService::class)->shiftAktif($magang->user) : null;

        return response()->json([
            'id' => 'magang-' . $magang->id_magang,
            'nik' => '-',
            'nama' => $magang->user->username ?? '-',
            'departemen' => $magang->departemen->nama_departemen ?? '-',
            'nohp' => $magang->no_hp,
            'jenis_kelamin' => $magang->jenis_kelamin,
            'tanggal_bergabung' => null,
            'status' => '-',
            'jenis_pegawai' => 'magang',
            'asal_sekolah' => $magang->asal_sekolah,
            'nama_pembimbing' => $magang->pembimbing,
            'tanggal_mulai' => $magang->tanggal_mulai,
            'tanggal_selesai' => $magang->tanggal_selesai,
            'id_shift_awal' => $magang->id_shift_awal,
            'total_gaji' => $magang->total_gaji,
            'shift_aktif' => $shiftAktif ? [
                'nama_shift' => $shiftAktif->nama_shift,
                'jam_masuk' => substr((string) $shiftAktif->jam_masuk, 0, 5),
                'jam_keluar' => substr((string) $shiftAktif->jam_keluar, 0, 5),
            ] : null,
            'foto' => null,
        ], 201);
    }

    public function update(Request $request, Karyawan $karyawan)
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:255', Rule::unique('karyawan', 'nik')->ignore($karyawan->id_karyawan, 'id_karyawan')],
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', 'string', 'max:255', Rule::exists('jabatan', 'nama_jabatan')],
            'departemen' => ['required', 'string', 'max:255', Rule::exists('departemen', 'nama_departemen')],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'tanggal_bergabung' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
        ]);

        $updated = DB::transaction(function () use ($validated, $karyawan) {
            $jabatan = Jabatan::query()->where('nama_jabatan', $validated['jabatan'])->firstOrFail();
            $departemen = Departemen::query()->where('nama_departemen', $validated['departemen'])->firstOrFail();

            $karyawan->update([
                'nik' => $validated['nik'],
                'id_jabatan' => $jabatan->id_jabatan,
                'id_departemen' => $departemen->id_departemen,
                'tgl_bergabung' => $validated['tanggal_bergabung'] ?? $karyawan->tgl_bergabung,
                'status' => $validated['status'] ?? $karyawan->status,
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? $karyawan->jenis_kelamin,
            ]);

            if ($karyawan->user) {
                $karyawan->user->update(['username' => $validated['nama']]);
            }

            return $karyawan->fresh()->load(['user', 'jabatan', 'departemen']);
        });

        return response()->json([
            'id' => $updated->id_karyawan,
            'nik' => $updated->nik,
            'nama' => $updated->user->username ?? '-',
            'jabatan' => $updated->jabatan->nama_jabatan ?? '-',
            'departemen' => $updated->departemen->nama_departemen ?? '-',
            'nohp' => $updated->nohp,
            'jenis_kelamin' => $updated->jenis_kelamin,
            'tanggal_bergabung' => $updated->tgl_bergabung,
            'status' => $updated->status,
            'jenis_pegawai' => $updated->user->role ?? 'karyawan',
            'shift_aktif' => null,
            'foto' => null,
        ]);
    }

    public function destroy(Karyawan $karyawan)
    {
        DB::transaction(function () use ($karyawan) {
            $user = $karyawan->user;
            $karyawan->delete();
            if ($user) {
                $user->delete();
            }
        });

        return response()->json(['message' => 'Data karyawan berhasil dihapus']);
    }
}
