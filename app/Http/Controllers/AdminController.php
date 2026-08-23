<?php

namespace App\Http\Controllers;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Shift;
use Illuminate\Http\Request;
use App\Models\Magang;
use App\Models\User;
use App\Models\Lembur;
use App\Models\Absensi;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
class AdminController extends Controller
{
    // public  function index()
    // {
    //     return view('HRD.home-admin');
    // }

    public function index()
{
    $today = now()->toDateString();

    // QR aktif hari ini
    $qrAktif = \App\Models\Generate::whereDate('tanggal', $today)
        ->where('is_active', 1)
        ->latest('created_at')
        ->first();
    // Data scan hari ini — disamakan dengan query laporan absensi (departemen,
    // status persetujuan izin/sakit, alasan) biar konsisten sama halaman Laporan Scan
    $scanHariIni = DB::table('kehadiran')
        ->leftJoin('users', 'kehadiran.user_id', '=', 'users.id')
        ->leftJoin('karyawan', function($join) {
            $join->on('users.id', '=', 'karyawan.user_id')
                 ->where('users.role', '=', 'karyawan');
        })
        ->leftJoin('magang', function($join) {
            $join->on('users.id', '=', 'magang.user_id')
                 ->where('users.role', '=', 'magang');
        })
        ->leftJoin('departemen as dep_karyawan', 'karyawan.id_departemen', '=', 'dep_karyawan.id_departemen')
        ->leftJoin('departemen as dep_magang', 'magang.id_departemen', '=', 'dep_magang.id_departemen')
        ->whereDate('kehadiran.tanggal', $today)
        ->whereNotNull('kehadiran.waktu_masuk') // Cuma yang beneran scan, bukan row izin/sakit/alpha
        ->select(
            'kehadiran.id',
            'users.username',
            DB::raw('CASE
                WHEN users.role = "karyawan" THEN dep_karyawan.nama_departemen
                WHEN users.role = "magang" THEN dep_magang.nama_departemen
                ELSE "-"
            END as nama_departemen'),
            'kehadiran.waktu_masuk',
            'kehadiran.status',
            'kehadiran.ket',
            'kehadiran.alasan',
            'kehadiran.approval_status'
        )
        ->orderByDesc('kehadiran.waktu_masuk')
        ->get()
        ->map(function ($a) {
            return [
                'nama'            => $a->username ?? '-',
                'departemen'      => $a->nama_departemen ?? '-',
                'waktu_masuk'     => $a->waktu_masuk ? substr($a->waktu_masuk, 0, 5) : null,
                'status'          => $a->status,
                'approval_status' => $a->approval_status,
                'ket'             => $a->alasan ?? $a->ket ?? '-',
            ];
        });

    // Statistik
    $totalMagang    = \App\Models\Magang::count();
    $hadir          = \App\Models\Absensi::whereDate('tanggal', $today)->where('status', 'hadir')->count();
    $terlambat      = \App\Models\Absensi::whereDate('tanggal', $today)->where('status', 'terlambat')->count();

    return view('HRD.home-admin', compact('qrAktif', 'scanHariIni', 'totalMagang', 'hadir', 'terlambat'));
}


    public function data(){
        $jabatan = Jabatan::query()
            ->withCount(['karyawans as karyawan_count'])
            ->orderBy('nama_jabatan')
            ->get();

        $departemen = Departemen::query()
            ->withCount(['karyawans as karyawan_count'])
            ->orderBy('nama_departemen')
            ->get();

        $karyawan = Karyawan::with(['jabatan', 'departemen', 'user'])
            ->orderBy('id_karyawan')
            ->get();

        $magang = Magang::with(['departemen', 'user'])
            ->orderBy('id_magang')
            ->get();

        $user = User::all();

        $shifts = Shift::orderBy('id_shift')->get();

        return view('HRD.data-karyawan', compact('jabatan', 'departemen', 'karyawan', 'magang', 'user', 'shifts'));

    }

    /**
     * Export data karyawan/magang ke PDF, style-nya disamakan dengan
     * Laporan Absensi (header judul + tanggal cetak + tabel bordered + badge
     * status). Mengikuti tab (karyawan/magang) dan kata kunci pencarian yang
     * sedang aktif di halaman Manajemen Data, tapi mengambil SEMUA data yang
     * cocok (tidak dibatasi pagination).
     */
    public function exportDataPdf(Request $request)
    {
        $tab = $request->get('tab', 'karyawan'); // 'karyawan' atau 'magang'
        $search = strtolower($request->get('search', ''));

        if ($tab === 'magang') {
            $title = 'Data Magang';
            $header = ['No', 'Nama Lengkap', 'Departemen', 'Shift Aktif', 'Total Gaji'];

            $rotasi = app(\App\Services\ShiftRotasiService::class);

            $magang = Magang::with(['departemen', 'user'])
                ->orderBy('id_magang')
                ->get()
                ->filter(function ($m) use ($search) {
                    if ($search === '') return true;
                    return str_contains(strtolower($m->user->username ?? ''), $search);
                })
                ->values();

            $rows = $magang->map(function ($m, $idx) use ($rotasi) {
                $shiftAktif = $m->user ? $rotasi->shiftAktif($m->user) : null;

                return [
                    'no' => $idx + 1,
                    'nama' => $m->user->username ?? '-',
                    'departemen' => $m->departemen->nama_departemen ?? '-',
                    'shift' => $shiftAktif
                        ? "{$shiftAktif->nama_shift} (" . substr((string) $shiftAktif->jam_masuk, 0, 5) . '-' . substr((string) $shiftAktif->jam_keluar, 0, 5) . ')'
                        : '-',
                    'total_gaji' => $m->total_gaji ? 'Rp ' . number_format($m->total_gaji, 0, ',', '.') : '-',
                ];
            })->all();
        } else {
            $title = 'Data Karyawan';
            $header = ['No', 'NIK', 'Nama Lengkap', 'Jabatan', 'Departemen', 'Total Gaji', 'Tanggal Bergabung', 'Status'];

            $karyawan = Karyawan::with(['jabatan', 'departemen', 'user'])
                ->orderBy('id_karyawan')
                ->get()
                ->filter(function ($k) use ($search) {
                    if ($search === '') return true;
                    $nama = strtolower($k->user->username ?? '');
                    $nik = strtolower($k->nik ?? '');
                    return str_contains($nama, $search) || str_contains($nik, $search);
                })
                ->values();

            $rows = $karyawan->map(function ($k, $idx) {
                return [
                    'no' => $idx + 1,
                    'nik' => $k->nik ?? '-',
                    'nama' => $k->user->username ?? '-',
                    'jabatan' => $k->jabatan->nama_jabatan ?? '-',
                    'departemen' => $k->departemen->nama_departemen ?? '-',
                    'total_gaji' => $k->total_gaji ? 'Rp ' . number_format($k->total_gaji, 0, ',', '.') : '-',
                    'tanggal_bergabung' => $k->tgl_bergabung ? \Carbon\Carbon::parse($k->tgl_bergabung)->format('d-m-Y') : '-',
                    'status' => $k->status ?? '-',
                ];
            })->all();
        }

        $html = view('HRD.data-karyawan-pdf', compact('title', 'header', 'rows'))->render();

        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = str_replace(' ', '-', $title) . '_' . date('Y-m-d_H-i-s') . '.pdf';

        return response($dompdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Content-Length', strlen($dompdf->output()))
            ->header('Cache-Control', 'private, max-age=0, must-revalidate')
            ->header('Pragma', 'public');
    }

    public function generate(){
        return view('HRD.generateQR');
    }



    public function lembur(){
        // Get filter parameters
        $filterDate = request()->get('tanggal');
        $filterShift = request()->get('shift');
        $filterStatus = request()->get('status');
        $searchName = request()->get('search');

        // Build query
        $query = Lembur::with(['user', 'karyawan']);

        // Apply filters
        if ($filterDate) {
            $query->where('tanggal', $filterDate);
        }

        if ($filterShift && $filterShift !== 'all') {
            $query->whereRaw("HOUR(jam_mulai) BETWEEN ? AND ?", [
                $filterShift === 'Pagi' ? 6 : ($filterShift === 'Siang' ? 14 : 22),
                $filterShift === 'Pagi' ? 13 : ($filterShift === 'Siang' ? 21 : 5)
            ]);
        }

        if ($filterStatus && $filterStatus !== 'all') {
            $query->where('status', $filterStatus);
        }

        if ($searchName) {
            $query->whereHas('user', function($q) use ($searchName) {
                $q->where('username', 'like', '%' . $searchName . '%');
            });
        }

        $lembur = $query->orderByDesc('created_at')
            ->get()
            ->map(function ($item) {
                // Cek jam absensi user untuk menentukan shift
                $absensi = \App\Models\Absensi::where('user_id', $item->user_id)
                    ->where('tanggal', $item->tanggal)
                    ->first();

                $shift = 'Tidak Diketahui';
                if ($absensi && $absensi->waktu_masuk) {
                    $shift = $this->getShiftFromAbsensiTime($absensi->waktu_masuk);
                }

                return [
                    'id' => $item->id_lembur,
                    'tanggal' => $item->tanggal,
                    'nama' => $item->user->username ?? '-',
                    'departemen' => $item->karyawan->departemen->nama_departemen ?? '-',
                    'shift' => $shift,
                    'jamMulai' => $item->jam_mulai,
                    'jamSelesai' => $item->jam_selesai,
                    'durasi' => $item->durasi_jam,
                    'alasan' => $item->ket,
                    'status' => $item->status,
                    'approved_by' => $item->approved_by,
                    'approved_at' => $item->approved_at ? date('Y-m-d H:i:s', strtotime($item->approved_at)) : null,
                    'diajukanPada' => $item->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return view('HRD.lembur', compact('lembur'));
    }

    /**
     * Get shift from time
     */
    private function getShiftFromTime($time)
    {
        $hour = date('H', strtotime($time));

        if ($hour >= 6 && $hour < 14) {
            return 'Pagi';
        } elseif ($hour >= 14 && $hour < 22) {
            return 'Siang';
        } else {
            return 'Malam';
        }
    }

    /**
     * Get shift from absensi time (jam masuk user)
     */
    private function getShiftFromAbsensiTime($waktuMasuk)
    {
        $hour = date('H', strtotime($waktuMasuk));

        if ($hour >= 6 && $hour < 14) {
            return 'Pagi';
        } elseif ($hour >= 14 && $hour < 22) {
            return 'Siang';
        } else {
            return 'Malam';
        }
    }

    /**
     * Export data lembur to Excel
     */
    public function exportExcel(Request $request)
    {
        // Get filter parameters
        $filterDate = $request->get('tanggal');
        $filterShift = $request->get('shift');
        $filterStatus = $request->get('status');
        $searchName = $request->get('search');

        // Build query (sama seperti method lembur)
        $query = Lembur::with(['user', 'karyawan']);

        // Apply filters
        if ($filterDate) {
            $query->where('tanggal', $filterDate);
        }

        if ($filterShift && $filterShift !== 'all') {
            $query->whereRaw("HOUR(jam_mulai) BETWEEN ? AND ?", [
                $filterShift === 'Pagi' ? 6 : ($filterShift === 'Siang' ? 14 : 22),
                $filterShift === 'Pagi' ? 13 : ($filterShift === 'Siang' ? 21 : 5)
            ]);
        }

        if ($filterStatus && $filterStatus !== 'all') {
            $query->where('status', $filterStatus);
        }

        if ($searchName) {
            $query->whereHas('user', function($q) use ($searchName) {
                $q->where('username', 'like', '%' . $searchName . '%');
            });
        }

        $lembur = $query->orderByDesc('created_at')->get();

        // Create CSV content
        $filename = 'Laporan_Lembur_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($lembur) {
            $file = fopen('php://output', 'w');

            // Header CSV
            fputcsv($file, [
                'Tanggal',
                'Nama Pegawai',
                'Departemen',
                'Shift',
                'Jam Mulai',
                'Jam Selesai',
                'Durasi (Jam)',
                'Alasan',
                'Status',
                'Diajukan Pada'
            ]);

            // Data rows
            foreach ($lembur as $item) {
                // Cek jam absensi user untuk menentukan shift
                $absensi = \App\Models\Absensi::where('user_id', $item->user_id)
                    ->where('tanggal', $item->tanggal)
                    ->first();

                $shift = 'Tidak Diketahui';
                if ($absensi && $absensi->waktu_masuk) {
                    $shift = $this->getShiftFromAbsensiTime($absensi->waktu_masuk);
                }

                // Format tanggal untuk Excel
                $tanggalFormat = date('d/m/Y', strtotime($item->tanggal));
                $diajukanFormat = date('d/m/Y H:i', strtotime($item->created_at));

                fputcsv($file, [
                    $tanggalFormat,
                    $item->user->username ?? '-',
                    $item->karyawan->departemen->nama_departemen ?? '-',
                    $shift,
                    $item->jam_mulai,
                    $item->jam_selesai,
                    $item->durasi_jam,
                    $item->ket,
                    $item->status,
                    $diajukanFormat
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export data lembur to PDF
     */
    public function exportPDF(Request $request)
    {
        try {
            // Get filter parameters (sama seperti exportExcel)
            $filterDate = $request->get('tanggal');
            $filterShift = $request->get('shift');
            $filterStatus = $request->get('status');
            $searchName = $request->get('search');

            // Build query
            $query = Lembur::with(['user', 'karyawan']);

            // Apply filters
            if ($filterDate) {
                $query->where('tanggal', $filterDate);
            }

            if ($filterShift && $filterShift !== 'all') {
                $query->whereRaw("HOUR(jam_mulai) BETWEEN ? AND ?", [
                    $filterShift === 'Pagi' ? 6 : ($filterShift === 'Siang' ? 14 : 22),
                    $filterShift === 'Pagi' ? 13 : ($filterShift === 'Siang' ? 21 : 5)
                ]);
            }

            if ($filterStatus && $filterStatus !== 'all') {
                $query->where('status', $filterStatus);
            }

            if ($searchName) {
                $query->whereHas('user', function($q) use ($searchName) {
                    $q->where('username', 'like', '%' . $searchName . '%');
                });
            }

            $lembur = $query->orderByDesc('created_at')->get();

            // Process data
            $processedData = [];
            foreach ($lembur as $item) {
                // Cek jam absensi user untuk menentukan shift
                $absensi = \App\Models\Absensi::where('user_id', $item->user_id)
                    ->where('tanggal', $item->tanggal)
                    ->first();

                $shift = 'Tidak Diketahui';
                if ($absensi && $absensi->waktu_masuk) {
                    $shift = $this->getShiftFromAbsensiTime($absensi->waktu_masuk);
                }

                $processedData[] = [
                    'tanggal' => date('d/m/Y', strtotime($item->tanggal)),
                    'nama' => $item->user->username ?? '-',
                    'departemen' => $item->karyawan->departemen->nama_departemen ?? '-',
                    'shift' => $shift,
                    'jamMulai' => $item->jam_mulai,
                    'jamSelesai' => $item->jam_selesai,
                    'durasi' => $item->durasi_jam,
                    'alasan' => $item->ket,
                    'status' => $item->status,
                    'diajukanPada' => date('d/m/Y H:i', strtotime($item->created_at))
                ];
            }

            // Generate HTML content
            $html = $this->generateSimplePDF($processedData, $filterDate, $filterShift, $filterStatus, $searchName);

            // Configure DomPDF
            $options = new Options();
            $options->set('defaultFont', 'Arial');
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);

            // Create DomPDF instance
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Generate filename
            $filename = 'Laporan_Lembur_' . date('Y-m-d_H-i-s') . '.pdf';

            // Return PDF file
            return response($dompdf->output())
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->header('Content-Length', strlen($dompdf->output()))
                ->header('Cache-Control', 'private, max-age=0, must-revalidate')
                ->header('Pragma', 'public');

        } catch (\Exception $e) {
            // Return error response
            return response()->json([
                'error' => 'PDF generation failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate simple PDF HTML as fallback
     */
    private function generateSimplePDF($processedData, $filterDate, $filterShift, $filterStatus, $searchName)
    {
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengajuan Lembur</title>
    <style>
        @page {
            size: A4;
            margin: 20mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }

        .header h1 {
            color: #333;
            margin: 0 0 10px 0;
            font-size: 24px;
            font-weight: bold;
        }

        .header p {
            margin: 5px 0;
            color: #666;
        }

        .filter-info {
            background: #f5f5f5;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }

        .filter-info p {
            margin: 5px 0;
            font-size: 11px;
        }

        .filter-info strong {
            color: #007bff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            page-break-inside: auto;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
            font-size: 11px;
            text-transform: uppercase;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .status-pending {
            color: #856404;
            background: #fff3cd;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .status-disetujui {
            color: #155724;
            background: #d4edda;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .status-ditolak {
            color: #721c24;
            background: #f8d7da;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
            font-style: italic;
        }

        /* Print optimization */
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }

            .header {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
            }

            .footer {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN PENGAJUAN LEMBUR</h1>
        <p><strong>Worky Absensi System</strong></p>
        <p>Tanggal Cetak: ' . date('d F Y H:i:s') . '</p>
    </div>';

        // Add filter info if any
        if ($filterDate || $filterShift || $filterStatus || $searchName) {
            $html .= '<div class="filter-info">
                <strong>Filter Aktif:</strong><br>';

            if ($filterDate) {
                $html .= '<p>Tanggal: ' . date('d F Y', strtotime($filterDate)) . '</p>';
            }
            if ($filterShift && $filterShift != 'all') {
                $html .= '<p>Shift: ' . $filterShift . '</p>';
            }
            if ($filterStatus && $filterStatus != 'all') {
                $html .= '<p>Status: ' . ucfirst($filterStatus) . '</p>';
            }
            if ($searchName) {
                $html .= '<p>Pencarian: ' . htmlspecialchars($searchName) . '</p>';
            }

            $html .= '</div>';
        }

        $html .= '<table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="10%">Tanggal</th>
                    <th width="15%">Nama Pegawai</th>
                    <th width="15%">Departemen</th>
                    <th width="8%">Shift</th>
                    <th width="8%">Jam Mulai</th>
                    <th width="8%">Jam Selesai</th>
                    <th width="8%">Durasi</th>
                    <th width="15%">Alasan</th>
                    <th width="8%">Status</th>
                    <th width="10%">Diajukan</th>
                </tr>
            </thead>
            <tbody>';

        if (empty($processedData)) {
            $html .= '<tr>
                <td colspan="11" class="no-data">
                    Tidak ada data yang ditemukan
                </td>
            </tr>';
        } else {
            foreach ($processedData as $index => $item) {
                $statusClass = '';
                $statusText = $item['status'];

                if ($item['status'] === 'pending') {
                    $statusClass = 'status-pending';
                    $statusText = 'Menunggu';
                } elseif ($item['status'] === 'disetujui') {
                    $statusClass = 'status-disetujui';
                    $statusText = 'Disetujui';
                } elseif ($item['status'] === 'ditolak') {
                    $statusClass = 'status-ditolak';
                    $statusText = 'Ditolak';
                }

                $html .= '<tr>
                    <td>' . ($index + 1) . '</td>
                    <td>' . htmlspecialchars($item['tanggal']) . '</td>
                    <td>' . htmlspecialchars($item['nama']) . '</td>
                    <td>' . htmlspecialchars($item['departemen']) . '</td>
                    <td>' . htmlspecialchars($item['shift']) . '</td>
                    <td>' . htmlspecialchars($item['jamMulai']) . '</td>
                    <td>' . htmlspecialchars($item['jamSelesai']) . '</td>
                    <td>' . htmlspecialchars($item['durasi']) . ' jam</td>
                    <td>' . htmlspecialchars($item['alasan']) . '</td>
                    <td><span class="' . $statusClass . '">' . $statusText . '</span></td>
                    <td>' . htmlspecialchars($item['diajukanPada']) . '</td>
                </tr>';
            }
        }

        $html .= '</tbody>
    </table>

    <div class="footer">
        <p><strong>Total Data:</strong> ' . count($processedData) . ' pengajuan lembur</p>
        <p>Generated by Worky Absensi System</p>
        <p>Page 1 of 1</p>
    </div>
</body>
</html>';

        return $html;
    }
}
