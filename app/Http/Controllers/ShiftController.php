<?php

namespace App\Http\Controllers;


use App\Models\RiwayatShift;
use App\Models\Shift;
use App\Models\User;
use App\Services\ShiftRotasiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ShiftController extends Controller
{
    /**
     * Halaman shift: data master shift + siapa aja yang lagi aktif di tiap shift
     * (hasil rumus rotasi, bukan data yang di-assign manual).
     */
    public function index(ShiftRotasiService $rotasi)
    {
        $shifts = Shift::orderBy('id_shift')->get();

        // Shift ini khusus buat anak magang - karyawan tetap nggak dikaitkan ke shift.
        $users = User::where('role', 'magang')
            ->with('magang')
            ->orderBy('username')
            ->get();

        // Hitung shift aktif tiap orang sekali aja, baru dikelompokkan per shift
        $shiftAktifPerUser = $users->mapWithKeys(
            fn ($user) => [$user->id => $rotasi->shiftAktif($user)]
        );

        $karyawanPerShift = $shifts->mapWithKeys(function ($shift) use ($users, $shiftAktifPerUser) {
            $anggota = $users->filter(
                fn ($user) => optional($shiftAktifPerUser[$user->id])->id_shift === $shift->id_shift
            )->values();

            return [$shift->id_shift => $anggota];
        });

        [$mingguMulai, $mingguSelesai] = $rotasi->mingguIni();

        return view('HRD.shift', compact('shifts', 'karyawanPerShift', 'mingguMulai', 'mingguSelesai'));
    }

    /**
     * Simpan shift baru (data master saja: nama, jam, gaji_magang).
     * Tidak ada assignment karyawan di sini - itu murni hasil rumus rotasi.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_shift'  => 'required|string|max:255',
            'jam_masuk'   => 'required|date_format:H:i',
            'jam_keluar'  => 'required|date_format:H:i',
            'gaji_magang' => 'nullable|integer|min:0',
        ]);

        Shift::create([
            'nama_shift'  => $validated['nama_shift'],
            'jam_masuk'   => $validated['jam_masuk'],
            'jam_keluar'  => $validated['jam_keluar'],
            'gaji_magang' => $validated['gaji_magang'] ?? 0,
        ]);

        return redirect()
            ->route('hrd.shift')
            ->with('success', 'Shift berhasil dibuat.');
    }

    public function edit(Shift $shift)
    {
        return view('HRD.shift-edit', compact('shift'));
    }

    public function update(Request $request, Shift $shift)
    {
        $validated = $request->validate([
            'nama_shift'  => 'required|string|max:255',
            'jam_masuk'   => 'required|date_format:H:i',
            'jam_keluar'  => 'required|date_format:H:i',
            'gaji_magang' => 'nullable|integer|min:0',
        ]);

        $shift->update($validated);

        return redirect()
            ->route('hrd.shift')
            ->with('success', 'Shift berhasil diperbarui.');
    }

    /**
     * Ditolak kalau shift ini masih ada yang aktif di dalamnya (hasil rumus),
     * biar nggak ada karyawan/magang yang tiba-tiba kehilangan shift-nya.
     */
    public function destroy(Shift $shift, ShiftRotasiService $rotasi)
    {
        $users = User::where('role', 'magang')
            ->with('magang')
            ->get();

        $masihDipakai = $users->contains(
            fn ($user) => optional($rotasi->shiftAktif($user))->id_shift === $shift->id_shift
        );

        if ($masihDipakai) {
            return back()->with('error', 'Shift tidak bisa dihapus karena masih ada anak magang yang aktif di shift ini.');
        }

        $shift->delete();

        return redirect()
            ->route('hrd.shift')
            ->with('success', 'Shift berhasil dihapus.');
    }

    /**
     * Histori shift seorang user, diambil dari log mingguan otomatis (riwayat_shift).
     */
    public function riwayat(User $user)
    {
        $riwayat = RiwayatShift::where('user_id', $user->id)
            ->orderByDesc('minggu_mulai')
            ->get();

        return view('HRD.shift-riwayat', compact('user', 'riwayat'));
    }

    /**
     * Export jadwal shift ke PDF: buat HRD liat siapa aja yang ada di tiap shift.
     * Gaji magang sengaja tidak ditampilkan di sini (data sensitif, bukan untuk laporan jadwal).
     */
    public function exportPdf(Request $request, ShiftRotasiService $rotasi)
    {
        $rows = $this->buildExportRows($request, $rotasi);
        $search = $request->get('search');
        $shiftFilter = $request->get('shift');

        $pdf = Pdf::loadView('HRD.export.shift_pdf', [
            'rows' => $rows,
            'search' => $search,
            'shiftFilter' => $shiftFilter,
            'exportedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('jadwal-shift-' . now()->format('Y-m-d_H-i-s') . '.pdf');
    }

    public function exportExcel(Request $request, ShiftRotasiService $rotasi)
    {
        $rows = $this->buildExportRows($request, $rotasi);

        $csv = "No,Nama Shift,Jam Mulai,Jam Selesai,Durasi,Jumlah Magang Aktif,Daftar Magang Aktif\n";

        foreach ($rows as $index => $row) {
            $csv .= ($index + 1) . ',';
            $csv .= '"' . str_replace('"', '""', $row['nama_shift']) . '",';
            $csv .= '"' . $row['jam_masuk'] . '",';
            $csv .= '"' . $row['jam_keluar'] . '",';
            $csv .= '"' . $row['durasi'] . '",';
            $csv .= '"' . $row['jumlah_magang'] . '",';
            $csv .= '"' . str_replace('"', '""', $row['daftar_magang']) . '"' . "\n";
        }

        $filename = 'jadwal-shift-' . now()->format('Y-m-d_H-i-s') . '.csv';

        return response($csv)
            ->header('Content-Type', 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    /**
     * Susun baris jadwal shift buat export: per shift, siapa aja anggotanya
     * di MINGGU BERJALAN, diambil dari log riwayat_shift (join ke shift & users).
     * Tidak menyertakan gaji_magang - export ini murni buat lihat jadwal, bukan data gaji.
     */
    private function buildExportRows(Request $request, ShiftRotasiService $rotasi): Collection
    {
        // Pastikan log minggu berjalan up-to-date sebelum dibaca (self-healing,
        // jaga-jaga kalau scheduler mingguan belum sempat jalan / ada perubahan data).
        $rotasi->catatRiwayatMingguIni();

        [$mingguMulai] = $rotasi->mingguIni();

        $search = strtolower(trim((string) $request->get('search', '')));
        $shiftFilter = strtolower(trim((string) $request->get('shift', '')));

        $shifts = Shift::orderBy('id_shift')->get();

        $riwayatMingguIni = RiwayatShift::with('user')
            ->where('minggu_mulai', $mingguMulai)
            ->get()
            ->groupBy('id_shift');

        return $shifts
            ->map(function ($shift) use ($riwayatMingguIni) {
                $anggota = ($riwayatMingguIni->get($shift->id_shift) ?? collect())
                    ->pluck('user.username')
                    ->filter()
                    ->values();

                return [
                    'nama_shift' => $shift->nama_shift,
                    'jam_masuk' => Carbon::parse($shift->jam_masuk)->format('H:i'),
                    'jam_keluar' => Carbon::parse($shift->jam_keluar)->format('H:i'),
                    'durasi' => $shift->durasi_label,
                    'jumlah_magang' => $anggota->count(),
                    'daftar_magang' => $anggota->implode(', ') ?: '-',
                ];
            })
            ->filter(function ($row) use ($search, $shiftFilter) {
                $nama = strtolower($row['nama_shift']);

                if ($search !== '' && !str_contains($nama, $search) && !str_contains(strtolower($row['daftar_magang']), $search)) {
                    return false;
                }

                if ($shiftFilter !== '' && $nama !== $shiftFilter) {
                    return false;
                }

                return true;
            })
            ->values();
    }
}
