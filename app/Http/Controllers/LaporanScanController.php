<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Absensi;
use App\Models\Generate;
use App\Models\User;
use App\Services\ShiftRotasiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanScanController extends Controller
{
    private ShiftRotasiService $shiftRotasi;

    public function __construct(ShiftRotasiService $shiftRotasi)
    {
        $this->shiftRotasi = $shiftRotasi;
    }

    public function laporan(){
        // Refresh log riwayat_shift minggu ini dulu biar kolom Shift di laporan up-to-date
        $this->shiftRotasi->catatRiwayatMingguIni();

        // Ambil data kehadiran untuk ditampilkan di view
        $kehadiran = DB::table('kehadiran')
            ->leftJoin('generate', 'kehadiran.id_generate', '=', 'generate.id_generate')
            ->leftJoin('users', 'kehadiran.user_id', '=', 'users.id')
            ->leftJoin('karyawan', function($join) {
                $join->on('users.id', '=', 'karyawan.user_id')
                     ->where('users.role', '=', 'karyawan');
            })
            ->leftJoin('magang', function($join) {
                $join->on('users.id', '=', 'magang.user_id')
                     ->where('users.role', '=', 'magang');
            })
            ->leftJoin('departemen as dep_karyawan', function($join) {
                $join->on('karyawan.id_departemen', '=', 'dep_karyawan.id_departemen');
            })
            ->leftJoin('departemen as dep_magang', function($join) {
                $join->on('magang.id_departemen', '=', 'dep_magang.id_departemen');
            })
            // Shift cuma berlaku buat magang (hasil rotasi mingguan ShiftRotasiService),
            // dicocokkan lewat log riwayat_shift berdasarkan tanggal kehadiran.
            ->leftJoin('riwayat_shift', function($join) {
                $join->on('kehadiran.user_id', '=', 'riwayat_shift.user_id')
                     ->on('kehadiran.tanggal', '>=', 'riwayat_shift.minggu_mulai')
                     ->on('kehadiran.tanggal', '<=', 'riwayat_shift.minggu_selesai');
            })
            ->leftJoin('shift', 'riwayat_shift.id_shift', '=', 'shift.id_shift')
            ->leftJoin('users as approver', 'kehadiran.approved_by', '=', 'approver.id')
            ->select(
                'kehadiran.id',
                'users.username',
                'users.role',
                DB::raw('CASE
                    WHEN users.role = "karyawan" THEN dep_karyawan.nama_departemen
                    WHEN users.role = "magang" THEN dep_magang.nama_departemen
                    ELSE "-"
                END as nama_departemen'),
                'kehadiran.tanggal',
                'kehadiran.waktu_masuk',
                'kehadiran.status',
                'kehadiran.ket',
                'kehadiran.alasan',
                'kehadiran.approval_status',
                'kehadiran.file_bukti',
                'approver.username as approved_by_name',
                'shift.nama_shift as shift',
                'generate.nama as qr_nama',
                'generate.tanggal as qr_tanggal',
                'generate.start_time as qr_start_time',
                'generate.end_time as qr_end_time'
            )
            ->orderByDesc('kehadiran.tanggal')
            ->orderByDesc('kehadiran.waktu_masuk')
            ->get();

        return view('HRD.laporan-absensi', compact('kehadiran'));
    }

    /**
     * Setujui pengajuan izin/sakit karyawan/magang.
     * Status kehadiran (izin/sakit) tetap dipertahankan. Hari tersebut TETAP
     * TIDAK dihitung sebagai "hadir" (lihat KaryawanMagangController@hadir
     * yang hanya menjumlah status "hadir" untuk perhitungan gaji), sehingga
     * karyawan/magang tidak mendapat gaji pada hari izin meskipun
     * pengajuannya disetujui.
     */
    public function approveIzin(Absensi $kehadiran)
    {
        $kehadiran->update([
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan izin/sakit disetujui.',
        ]);
    }

    /**
     * Tolak pengajuan izin/sakit karyawan/magang.
     * Status kehadiran (izin/sakit) TETAP disimpan apa adanya sebagai riwayat
     * (supaya jenis pengajuan aslinya tidak hilang), tapi karena ditolak,
     * hari itu dianggap TIDAK HADIR (setara alpha) — tidak dihitung sebagai
     * hadir untuk gaji, dan tampil dengan badge merah "Ditolak" di laporan.
     */
    public function rejectIzin(Absensi $kehadiran)
    {
        $kehadiran->update([
            'approval_status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan izin/sakit ditolak. Hari tersebut dianggap tidak hadir (alpha).',
        ]);
    }

    /**
     * Get data laporan scan
     */
    public function getData(Request $request)
    {
        // Refresh log riwayat_shift minggu ini dulu biar kolom Shift up-to-date
        $this->shiftRotasi->catatRiwayatMingguIni();

        $status = $request->get('status', 'all');
        $limit = $request->get('limit', 1000);

        // Query sederhana yang sudah terbukti berfungsi
        $query = DB::table('kehadiran')
            ->leftJoin('generate', 'kehadiran.id_generate', '=', 'generate.id_generate')
            ->leftJoin('users', 'kehadiran.user_id', '=', 'users.id')
            // Shift cuma berlaku buat magang (hasil rotasi mingguan ShiftRotasiService),
            // dicocokkan lewat log riwayat_shift berdasarkan tanggal kehadiran.
            ->leftJoin('riwayat_shift', function($join) {
                $join->on('kehadiran.user_id', '=', 'riwayat_shift.user_id')
                     ->on('kehadiran.tanggal', '>=', 'riwayat_shift.minggu_mulai')
                     ->on('kehadiran.tanggal', '<=', 'riwayat_shift.minggu_selesai');
            })
            ->leftJoin('shift', 'riwayat_shift.id_shift', '=', 'shift.id_shift')
            ->select(
                'kehadiran.id',
                'users.name as user_name',
                'kehadiran.tanggal',
                'kehadiran.waktu_masuk',
                'kehadiran.status',
                'kehadiran.ket',
                'kehadiran.file_bukti',
                'shift.nama_shift as shift',
                'generate.nama as qr_nama',
                'generate.tanggal as qr_tanggal',
                'generate.start_time as qr_start_time',
                'generate.end_time as qr_end_time'
            )
            ->orderByDesc('kehadiran.tanggal')
            ->orderByDesc('kehadiran.waktu_masuk')
            ->limit($limit);

        // Apply filters
        if ($status && $status !== 'all') {
            $query->where('kehadiran.status', $status);
        }

        $data = $query->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'user_name' => $item->user_name ?? '-',
                'departemen' => '-',
                'tanggal' => $item->tanggal,
                'shift' => $item->shift ?? '-',
                'waktu_masuk' => $item->waktu_masuk,
                'status' => $item->status,
                'ket' => $item->ket ?? '-',
                'file_bukti' => $item->file_bukti,
                'qr_nama' => $item->qr_nama,
                'qr_tanggal' => $item->qr_tanggal,
                'qr_start_time' => $item->qr_start_time,
                'qr_end_time' => $item->qr_end_time,
            ];
        });

        return response()->json([
            'data' => $data,
            'total' => $data->count(),
        ]);
    }

    /**
     * Export laporan scan to Excel
     */
    public function exportExcel(Request $request)
    {
        // Refresh log riwayat_shift minggu ini dulu biar kolom Shift up-to-date
        $this->shiftRotasi->catatRiwayatMingguIni();

        // Tanggal HANYA dipakai untuk filter kalau memang dikirim dari frontend
        // (mis. saat memilih periode Harian/Mingguan/Bulanan/Tahunan). Kalau
        // tidak ada tanggal sama sekali (mis. "Semua Periode"), export akan
        // mengambil SEMUA data, bukan cuma hari ini.
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date', $startDate);

        // Query data kehadiran untuk export (sama dengan laporan)
        $query = DB::table('kehadiran')
            ->leftJoin('generate', 'kehadiran.id_generate', '=', 'generate.id_generate')
            ->leftJoin('users', 'kehadiran.user_id', '=', 'users.id')
            ->leftJoin('karyawan', function($join) {
                $join->on('users.id', '=', 'karyawan.user_id')
                     ->where('users.role', '=', 'karyawan');
            })
            ->leftJoin('magang', function($join) {
                $join->on('users.id', '=', 'magang.user_id')
                     ->where('users.role', '=', 'magang');
            })
            ->leftJoin('departemen as dep_karyawan', function($join) {
                $join->on('karyawan.id_departemen', '=', 'dep_karyawan.id_departemen');
            })
            ->leftJoin('departemen as dep_magang', function($join) {
                $join->on('magang.id_departemen', '=', 'dep_magang.id_departemen');
            })
            ->select(
                'kehadiran.id',
                'users.username',
                'users.role',
                DB::raw('CASE
                    WHEN users.role = "karyawan" THEN dep_karyawan.nama_departemen
                    WHEN users.role = "magang" THEN dep_magang.nama_departemen
                    ELSE "-"
                END as nama_departemen'),
                'kehadiran.tanggal',
                'kehadiran.waktu_masuk',
                'kehadiran.status',
                'kehadiran.ket',
                'kehadiran.alasan',
                'kehadiran.approval_status',
                'kehadiran.file_bukti',
                'generate.nama as qr_nama',
                'generate.tanggal as qr_tanggal',
                'generate.start_time as qr_start_time',
                'generate.end_time as qr_end_time'
            )
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                $q->whereBetween('kehadiran.tanggal', [$startDate, $endDate]);
            })
            ->orderByDesc('kehadiran.tanggal')
            ->orderByDesc('kehadiran.waktu_masuk');

        // Apply filters
        if ($request->get('status')) {
            $query->where('kehadiran.status', $request->get('status'));
        }

        $data = $query->get()->map(function ($item) {
            return [
                'ID' => $item->id,
                'Nama' => $item->username ?? '-',
                'Departemen' => $item->nama_departemen ?? '-',
                'Tanggal' => \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y'),
                'Jam Scan' => $item->waktu_masuk ?? '-',
                'Status' => $item->status ?? '-',
                'Keterangan' => $item->alasan ?? $item->ket ?? '-',
                'QR Code' => $item->qr_nama ?? '-',
                'Jadwal QR' => $item->qr_tanggal ? $item->qr_tanggal . ' ' . ($item->qr_start_time ?? '') . '-' . ($item->qr_end_time ?? '') : '-',
                'File Bukti' => $item->file_bukti ? 'Ada' : 'Tidak',
            ];
        });

        // Create CSV content
        $csv = "ID,Nama,Departemen,Tanggal,Jam Scan,Status,Keterangan,QR Code,Jadwal QR,File Bukti\n";

        foreach ($data as $index => $item) {
            $csv .= ($index + 1) . ",";
            $csv .= '"' . $item['Nama'] . '",';
            $csv .= '"' . $item['Departemen'] . '",';
            $csv .= '"' . $item['Tanggal'] . '",';
            $csv .= '"' . $item['Jam Scan'] . '",';
            $csv .= '"' . $item['Status'] . '",';
            $csv .= '"' . $item['Keterangan'] . '",';
            $csv .= '"' . $item['QR Code'] . '",';
            $csv .= '"' . $item['Jadwal QR'] . '",';
            $csv .= '"' . $item['File Bukti'] . '"' . "\n";
        }

        $rangeLabel = ($startDate && $endDate) ? "{$startDate}-to-{$endDate}" : 'Semua-Data';
        $filename = "Laporan-Scan-QR-{$rangeLabel}.csv";

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    /**
     * Export laporan scan to PDF
     */
    public function exportPDF(Request $request)
    {
        // Refresh log riwayat_shift minggu ini dulu biar data konsisten dengan laporan
        $this->shiftRotasi->catatRiwayatMingguIni();

        // Tanggal HANYA dipakai untuk filter kalau memang dikirim dari frontend.
        // Kalau tidak ada tanggal sama sekali ("Semua Periode"), PDF akan
        // berisi SEMUA data, bukan cuma hari ini (sebelumnya default ke hari
        // ini saja sehingga PDF sering terlihat kosong).
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date', $startDate);

        // Query data kehadiran untuk export (sama dengan laporan)
        $query = DB::table('kehadiran')
            ->leftJoin('generate', 'kehadiran.id_generate', '=', 'generate.id_generate')
            ->leftJoin('users', 'kehadiran.user_id', '=', 'users.id')
            ->leftJoin('karyawan', function($join) {
                $join->on('users.id', '=', 'karyawan.user_id')
                     ->where('users.role', '=', 'karyawan');
            })
            ->leftJoin('magang', function($join) {
                $join->on('users.id', '=', 'magang.user_id')
                     ->where('users.role', '=', 'magang');
            })
            ->leftJoin('departemen as dep_karyawan', function($join) {
                $join->on('karyawan.id_departemen', '=', 'dep_karyawan.id_departemen');
            })
            ->leftJoin('departemen as dep_magang', function($join) {
                $join->on('magang.id_departemen', '=', 'dep_magang.id_departemen');
            })
            ->select(
                'kehadiran.id',
                'users.username',
                'users.role',
                DB::raw('CASE
                    WHEN users.role = "karyawan" THEN dep_karyawan.nama_departemen
                    WHEN users.role = "magang" THEN dep_magang.nama_departemen
                    ELSE "-"
                END as nama_departemen'),
                'kehadiran.tanggal',
                'kehadiran.waktu_masuk',
                'kehadiran.status',
                'kehadiran.ket',
                'kehadiran.alasan',
                'kehadiran.approval_status',
                'kehadiran.file_bukti',
                'generate.nama as qr_nama',
                'generate.tanggal as qr_tanggal',
                'generate.start_time as qr_start_time',
                'generate.end_time as qr_end_time'
            )
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                $q->whereBetween('kehadiran.tanggal', [$startDate, $endDate]);
            })
            ->orderByDesc('kehadiran.tanggal')
            ->orderByDesc('kehadiran.waktu_masuk');

        // Apply filters
        if ($request->get('status')) {
            $query->where('kehadiran.status', $request->get('status'));
        }

        $data = $query->get();

        // Generate PDF sungguhan pakai Dompdf (barryvdh/laravel-dompdf)
        $pdf = Pdf::loadView('HRD.laporan-pdf', compact('data', 'startDate', 'endDate'))
            ->setPaper('a4', 'landscape');

        $filename = 'laporan_kehadiran_' . date('Y-m-d_H-i-s') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Get users for filter
     */
    public function getUsers()
    {
        $users = User::select('id', 'name')->get();
        return response()->json($users);
    }
}