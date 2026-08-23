<?php

namespace App\Http\Controllers;

// use Illuminate\Http\Request;
use App\Models\Karyawan;
use App\Models\Absensi;
use App\Models\Lembur;
use App\Models\Magang;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KaryawanMagangController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $karyawan = Karyawan::with(['jabatan', 'departemen'])
            ->where('user_id', $user->id)
            ->first();

        // Sebelumnya cuma cek karyawan — kalau user-nya magang, $magang nggak
        // pernah diambil sama sekali, jadi seluruh kartu profil di halaman
        // Home tampil kosong (Divisi, No HP, Status, dst semuanya "-").
        $magang = null;
        if (!$karyawan) {
            $magang = Magang::with(['departemen', 'shiftAwal'])
                ->where('user_id', $user->id)
                ->first();
        }

        // Tarif gaji per hari — SAMA PERSIS dengan logika di method hadir(),
        // supaya angka "Total Gaji Diterima" di halaman Home konsisten dengan
        // halaman Kehadiran (sebelumnya di homek.js malah di-hardcode
        // Rp 50.000/hari buat siapa aja, jadi nggak pernah sinkron dengan
        // tarif jabatan/shift yang sebenarnya).
        if ($karyawan) {
            $gajiPerHari = $karyawan->jabatan->gaji_pokok ?? 0;
        } else {
            $gajiPerHari = $magang?->shiftAwal?->gaji_magang ?? 0;
        }

        // Ambil riwayat absensi 30 hari terakhir
        $absensiRecords = Absensi::where('user_id', $user->id)
            ->where('tanggal', '>=', Carbon::now()->subDays(30)->toDateString())
            ->orderBy('tanggal', 'desc')
            ->get();

        // Transform untuk JavaScript — alasan & approval_status ikut disertakan
        // supaya kartu "Notifikasi Pengajuan" di Home bisa nampilin status
        // izin/sakit yang beneran (sebelumnya kartu ini malah baca dari
        // localStorage lama yang gak pernah keisi apa-apa).
        $absensiData = $absensiRecords->map(function ($rec) {
            return [
                'tanggal'         => $rec->tanggal->format('Y-m-d'),
                'waktu_masuk'     => $rec->waktu_masuk,
                'waktu_keluar'    => $rec->waktu_keluar,
                'status'          => $rec->status,
                'alasan'          => $rec->alasan,
                'approval_status' => $rec->approval_status,
                'created_at'      => $rec->created_at ? $rec->created_at->toISOString() : null,
            ];
        })->values();

        // Pengajuan lembur 30 hari terakhir, buat kartu notifikasi yang sama
        $lemburRecords = \App\Models\Lembur::where('user_id', $user->id)
            ->where('tanggal', '>=', Carbon::now()->subDays(30)->toDateString())
            ->orderBy('tanggal', 'desc')
            ->get();

        $lemburData = $lemburRecords->map(function ($rec) {
            return [
                'tanggal'    => Carbon::parse($rec->tanggal)->format('Y-m-d'),
                'durasi'     => $rec->durasi_jam,
                'alasan'     => $rec->alasan,
                'status'     => $rec->status,
                'created_at' => $rec->created_at ? $rec->created_at->toISOString() : null,
            ];
        })->values();

        // Absensi hari ini
        $todayRecord = Absensi::where('user_id', $user->id)
            ->where('tanggal', Carbon::today()->toDateString())
            ->first();

        $todayData = $todayRecord ? [
            'waktu_masuk'  => $todayRecord->waktu_masuk,
            'waktu_keluar' => $todayRecord->waktu_keluar,
            'status'       => $todayRecord->status,
        ] : null;

        $pengaturanJadwal = \App\Models\PengaturanJadwal::all()->keyBy('hari_id')->toArray();

        // Total gaji utk kartu "Total Gaji Diterima" di Home — pakai window 30
        // hari yang sama dengan $absensiData di atas (bukan tahun berjalan
        // seperti di halaman Kehadiran), karena kartu ini memang menampilkan
        // ringkasan aktivitas 30 hari terakhir.
        $totalHadir     = $absensiRecords->filter(fn($r) => strtolower($r->status) === 'hadir')->count();
        $totalGajiHadir = $totalHadir * $gajiPerHari;

        return view('Karyawan.home-karyawan', compact('user', 'karyawan', 'magang', 'absensiData', 'todayData', 'pengaturanJadwal', 'totalGajiHadir', 'lemburData'));
    }

    public function hadir(){
        $user = Auth::user();

        // Cek di tabel karyawan dulu, kalau tidak ada cek tabel magang
        $karyawan = Karyawan::with(['jabatan', 'departemen'])->where('user_id', $user->id)->first();
        $magang   = null;

        if ($karyawan) {
            // Tarif per hari karyawan = gaji_pokok di tabel jabatan, dipakai apa
            // adanya (BUKAN dibagi 22) — samain dengan rumus di
            // Karyawan::calculateTotalGaji() (gaji_pokok x jumlah hari hadir).
            $gajiPerHari = $karyawan->jabatan->gaji_pokok ?? 0;
        } else {
            $magang = Magang::with('shiftAwal')->where('user_id', $user->id)->first();
            // Tarif per hari magang = gaji_magang di shift dia sekarang, samain
            // dengan tarif fallback yang dipakai Magang::calculateTotalGaji().
            $gajiPerHari = $magang?->shiftAwal?->gaji_magang ?? 0;
        }

        // Ambil semua absensi tahun ini untuk kalender
        $year = now()->year;
        $absensiRecords = Absensi::where('user_id', $user->id)
            ->whereYear('tanggal', $year)
            ->orderBy('tanggal', 'asc')
            ->get();

        $absensiData = $absensiRecords->map(function ($rec) {
            return [
                'tanggal'         => $rec->tanggal->format('Y-m-d'),
                'waktu_masuk'     => $rec->waktu_masuk,
                'waktu_keluar'    => $rec->waktu_keluar,
                'status'          => $rec->status,
                'alasan'          => $rec->alasan,
                'approval_status' => $rec->approval_status,
                'approved_by'     => $rec->approved_by,
            ];
        })->values();

        // Hitung total gaji tahun berjalan berdasarkan jumlah hadir (ini cuma
        // buat ditampilkan di halaman Kehadiran — bukan yang disimpan sebagai
        // kolom total_gaji di tabel karyawan/magang, itu dihitung terpisah
        // oleh Karyawan/Magang::calculateTotalGaji()).
        $totalHadir     = $absensiRecords->filter(fn($r) => strtolower($r->status) === 'hadir')->count();
        $totalGajiHadir = $totalHadir * $gajiPerHari;

        // Absensi hari ini
        $todayRecord = Absensi::where('user_id', $user->id)
            ->where('tanggal', Carbon::today()->toDateString())
            ->first();

        $todayData = $todayRecord ? [
            'waktu_masuk'  => $todayRecord->waktu_masuk,
            'waktu_keluar' => $todayRecord->waktu_keluar,
            'status'       => $todayRecord->status,
        ] : null;

        $lemburRecords = \App\Models\Lembur::where('user_id', $user->id)
            ->whereYear('tanggal', $year)
            ->get();

        $lemburData = $lemburRecords->map(function ($rec) {
            return [
                'tanggal' => Carbon::parse($rec->tanggal)->format('Y-m-d'),
                'durasi'  => $rec->durasi_jam,
                'alasan'  => $rec->alasan,
                'status'  => $rec->status,
            ];
        })->values();

        $pengaturanJadwal = \App\Models\PengaturanJadwal::all()->keyBy('hari_id')->toArray();
        $eksepsiData      = \App\Models\KalenderEksepsi::all()->keyBy('tanggal')->toArray();

        return view('Karyawan.kehadiran', compact(
            'user', 'karyawan', 'absensiData', 'todayData',
            'year', 'lemburData', 'pengaturanJadwal', 'eksepsiData',
            'totalGajiHadir', 'gajiPerHari', 'totalHadir'
        ));
    }

    public function notif(){
        $user = Auth::user();
        $karyawan = Karyawan::with(['jabatan', 'departemen'])
            ->where('user_id', $user->id)
            ->first();

        // Ambil absensi 90 hari terakhir sebagai sumber notifikasi
        $absensiRecords = Absensi::where('user_id', $user->id)
            ->where('tanggal', '>=', Carbon::now()->subDays(90)->toDateString())
            ->orderBy('tanggal', 'desc')
            ->get();

        $absensiData = $absensiRecords->map(function ($rec) {
            return [
                'type'         => 'absensi',
                'tanggal'      => $rec->tanggal->format('Y-m-d'),
                'waktu_masuk'  => $rec->waktu_masuk,
                'waktu_keluar' => $rec->waktu_keluar,
                'status'       => $rec->status,
                'alasan'       => $rec->alasan,
                'approval_status'=> $rec->approval_status,
                'approved_at'  => $rec->approved_at ? Carbon::parse($rec->approved_at)->toISOString() : null,
                'created_at'   => $rec->created_at ? $rec->created_at->toISOString() : null,
            ];
        })->values();

        $lemburRecords = \App\Models\Lembur::where('user_id', $user->id)
            ->where('tanggal', '>=', Carbon::now()->subDays(90)->toDateString())
            ->orderBy('tanggal', 'desc')
            ->get();

        $lemburData = $lemburRecords->map(function ($rec) {
            return [
                'type'         => 'lembur',
                'tanggal'      => Carbon::parse($rec->tanggal)->format('Y-m-d'),
                'durasi'       => $rec->durasi_jam,
                'alasan'       => $rec->alasan,
                'status'       => $rec->status,
                'approved_at'  => $rec->approved_at ? Carbon::parse($rec->approved_at)->toISOString() : null,
                'created_at'   => $rec->created_at ? $rec->created_at->toISOString() : null,
            ];
        })->values();

        return view('Karyawan.notifikasi', compact('user', 'karyawan', 'absensiData', 'lemburData'));
    }

    public function ajukanIzin(\Illuminate\Http\Request $request) {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'jenis' => 'required|in:Sakit,Izin',
            'alasan' => 'required|string',
            'bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'bukti.required' => 'Wajib melampirkan file/foto bukti.',
            'bukti.mimes' => 'File bukti harus berupa gambar (jpg/jpeg/png) atau PDF.',
            'bukti.max' => 'Ukuran file bukti maksimal 5MB.',
        ]);

        $user = Auth::user();

        $exists = Absensi::where('user_id', $user->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Sudah ada pengajuan atau absensi pada tanggal ini.'], 400);
        }

        // Simpan file bukti ke storage/app/public/bukti-izin (pastikan sudah
        // menjalankan `php artisan storage:link` supaya bisa diakses lewat /storage/...)
        $buktiPath = $request->file('bukti')->store('bukti-izin', 'public');

        // Status izin/sakit disimpan langsung sesuai jenis pengajuan, tapi
        // baru dianggap resmi (approval_status = approved) setelah HRD
        // menyetujuinya. Selama menunggu (pending) ataupun setelah disetujui,
        // hari ini TIDAK dihitung sebagai "hadir" sehingga tidak menambah gaji
        // (lihat perhitungan totalGajiHadir di method hadir()).
        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => $validated['tanggal'],
            'status' => strtolower($validated['jenis']),
            'alasan' => $validated['alasan'],
            'file_bukti' => $buktiPath,
            'approval_status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan izin/sakit berhasil dikirim dan menunggu persetujuan HRD.',
        ]);
    }

    public function ajukanLembur(Request $request) {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'durasi' => 'required|integer|min:1|max:12',
            'alasan' => 'required|string',
        ]);

        $user = \Illuminate\Support\Facades\Auth::user();

        $exists = Lembur::where('user_id', $user->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Sudah ada pengajuan lembur pada tanggal ini.'], 400);
        }

        Lembur::create([
            'user_id' => $user->id,
            'tanggal' => $validated['tanggal'],
            'durasi_jam' => $validated['durasi'],
            'alasan' => $validated['alasan'],
            'status' => 'pending',
        ]);

        return response()->json(['success' => true]);
    }
}