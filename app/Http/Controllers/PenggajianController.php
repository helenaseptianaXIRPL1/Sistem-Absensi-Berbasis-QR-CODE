<?php

namespace App\Http\Controllers;

use App\Models\Departemen;
use App\Models\Magang;
use App\Models\PenggajianMagang;
use App\Models\RiwayatShift;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PenggajianController extends Controller
{
    /**
     * Halaman utama Rekap Penggajian Magang.
     * Menampilkan histori periode yang sudah pernah di-generate, atau form
     * generate periode baru kalau belum ada data sama sekali.
     */
    public function index(Request $request)
    {
        $daftarPeriode = PenggajianMagang::selectRaw('periode_mulai, periode_selesai')
            ->distinct()
            ->orderByDesc('periode_mulai')
            ->get();

        // Periode aktif yang sedang dilihat: dari query string, atau periode terbaru
        $periodeMulai   = $request->get('periode_mulai') ?: optional($daftarPeriode->first())->periode_mulai?->toDateString();
        $periodeSelesai = $request->get('periode_selesai') ?: optional($daftarPeriode->first())->periode_selesai?->toDateString();

        $search       = strtolower($request->get('search', ''));
        $status       = $request->get('status', 'all'); // all | belum_dibayar | dibayar
        $departemenId = $request->get('departemen');

        $data = collect();

        if ($periodeMulai && $periodeSelesai) {
            $query = PenggajianMagang::with(['magang.departemen', 'user'])
                ->where('periode_mulai', $periodeMulai)
                ->where('periode_selesai', $periodeSelesai);

            if ($status !== 'all') {
                $query->where('status', $status);
            }

            $data = $query->get()->filter(function ($row) use ($search, $departemenId) {
                if ($departemenId && (string) ($row->magang->id_departemen ?? '') !== (string) $departemenId) {
                    return false;
                }

                $nama = strtolower($row->user->username ?? '');
                if ($search !== '' && !str_contains($nama, $search)) {
                    return false;
                }

                return true;
            })->sortBy(fn ($r) => strtolower($r->user->username ?? ''))->values();
        }

        $departemen = Departemen::orderBy('nama_departemen')->get();

        $totalMagang    = $data->count();
        $totalGajiPeriode = $data->sum('total_gaji');
        $sudahDibayar   = $data->where('status', 'dibayar');
        $belumDibayar   = $data->where('status', 'belum_dibayar');

        // Paginasi manual: $data di atas adalah Collection hasil filter in-memory
        // (search & departemen difilter lewat closure, bukan query builder),
        // jadi paginate() bawaan Eloquent tidak bisa dipakai langsung di sini.
        // Statistik (totalMagang, totalGajiPeriode, dst) tetap dihitung dari
        // seluruh data periode di atas, sebelum data ini dipotong per halaman.
        $perPage     = 10;
        $currentPage = (int) $request->get('page', 1);
        $data = new \Illuminate\Pagination\LengthAwarePaginator(
            $data->forPage($currentPage, $perPage)->values(),
            $data->count(),
            $perPage,
            $currentPage,
            [
                'path'  => $request->url(),
                'query' => $request->except('page'),
            ]
        );

        // Default rentang tanggal untuk form generate periode baru: 14 hari terakhir
        $defaultMulai   = $periodeSelesai ? Carbon::parse($periodeSelesai)->addDay()->toDateString() : Carbon::now()->subDays(13)->toDateString();
        $defaultSelesai = Carbon::parse($defaultMulai)->addDays(13)->toDateString();

        return view('HRD.penggajian', compact(
            'daftarPeriode',
            'periodeMulai',
            'periodeSelesai',
            'data',
            'departemen',
            'search',
            'status',
            'departemenId',
            'totalMagang',
            'totalGajiPeriode',
            'sudahDibayar',
            'belumDibayar',
            'defaultMulai',
            'defaultSelesai'
        ));
    }

    /**
     * Generate/hitung ulang gaji semua magang untuk satu rentang periode
     * (biasanya 2 minggu), lalu simpan sebagai histori penggajian_magang.
     * Kalau periode yang sama sudah pernah di-generate, datanya di-update
     * (updateOrCreate) supaya recalculate aman dipakai berkali-kali.
     */
    public function generate(Request $request)
    {
        $request->validate([
            'periode_mulai'   => 'required|date',
            'periode_selesai' => 'required|date|after_or_equal:periode_mulai',
        ]);

        $periodeMulai   = Carbon::parse($request->periode_mulai)->toDateString();
        $periodeSelesai = Carbon::parse($request->periode_selesai)->toDateString();

        $magangs = Magang::with(['user', 'shiftAwal'])->get();

        foreach ($magangs as $m) {
            if (!$m->user) {
                continue;
            }

            $hasil = $this->hitungGajiPeriode($m, $periodeMulai, $periodeSelesai);

            PenggajianMagang::updateOrCreate(
                [
                    'id_magang'       => $m->id_magang,
                    'periode_mulai'   => $periodeMulai,
                    'periode_selesai' => $periodeSelesai,
                ],
                [
                    'user_id'              => $m->user_id,
                    'gaji_pokok_per_hari'  => $hasil['gaji_per_hari'],
                    'jumlah_hadir'         => $hasil['jumlah_hadir'],
                    'jumlah_alpha'         => $hasil['jumlah_alpha'],
                    'jumlah_izin_sakit'    => $hasil['jumlah_izin_sakit'],
                    'jam_lembur'           => $hasil['jam_lembur'],
                    'total_lembur'         => $hasil['total_lembur'],
                    'total_gaji'           => $hasil['total_gaji'],
                ]
            );
        }

        return redirect()->route('hrd.penggajian', [
            'periode_mulai'   => $periodeMulai,
            'periode_selesai' => $periodeSelesai,
        ])->with('success', 'Gaji periode ' . Carbon::parse($periodeMulai)->format('d M Y') . ' - ' . Carbon::parse($periodeSelesai)->format('d M Y') . ' berhasil digenerate.');
    }

    /**
     * Tandai satu record gaji sebagai sudah dibayar / batalkan status bayar.
     */
    public function togglePay(Request $request, PenggajianMagang $penggajian)
    {
        if ($penggajian->isDibayar()) {
            $penggajian->update([
                'status'       => 'belum_dibayar',
                'dibayar_pada' => null,
                'dibayar_oleh' => null,
            ]);
            $pesan = 'Status pembayaran dibatalkan.';
        } else {
            $penggajian->update([
                'status'       => 'dibayar',
                'dibayar_pada' => now(),
                'dibayar_oleh' => Auth::id(),
            ]);
            $pesan = 'Gaji ditandai sudah dibayar.';
        }

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Export rekap penggajian periode terpilih ke CSV (Excel).
     */
    public function exportExcel(Request $request)
    {
        $periodeMulai   = $request->get('periode_mulai');
        $periodeSelesai = $request->get('periode_selesai');

        $data = PenggajianMagang::with(['magang.departemen', 'user'])
            ->when($periodeMulai && $periodeSelesai, function ($q) use ($periodeMulai, $periodeSelesai) {
                $q->where('periode_mulai', $periodeMulai)->where('periode_selesai', $periodeSelesai);
            })
            ->get()
            ->sortBy(fn ($r) => strtolower($r->user->username ?? ''));

        $filename = 'Rekap_Gaji_Magang_' . ($periodeMulai ?: 'periode') . '_' . ($periodeSelesai ?: '') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Nama', 'Departemen', 'Gaji Pokok/Hari', 'Jumlah Hadir', 'Tidak Hadir', 'Izin/Sakit', 'Jam Lembur', 'Total Gaji', 'Status', 'Dibayar Pada']);

            foreach ($data as $i => $row) {
                fputcsv($file, [
                    $i + 1,
                    $row->user->username ?? '-',
                    $row->magang->departemen->nama_departemen ?? '-',
                    $row->gaji_pokok_per_hari,
                    $row->jumlah_hadir,
                    $row->jumlah_alpha,
                    $row->jumlah_izin_sakit,
                    $row->jam_lembur,
                    $row->total_gaji,
                    $row->status === 'dibayar' ? 'Dibayar' : 'Belum Dibayar',
                    $row->dibayar_pada ? $row->dibayar_pada->format('d-m-Y H:i') : '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export rekap penggajian periode terpilih ke PDF.
     */
    public function exportPdf(Request $request)
    {
        $periodeMulai   = $request->get('periode_mulai');
        $periodeSelesai = $request->get('periode_selesai');

        $data = PenggajianMagang::with(['magang.departemen', 'user'])
            ->when($periodeMulai && $periodeSelesai, function ($q) use ($periodeMulai, $periodeSelesai) {
                $q->where('periode_mulai', $periodeMulai)->where('periode_selesai', $periodeSelesai);
            })
            ->get()
            ->sortBy(fn ($r) => strtolower($r->user->username ?? ''));

        $title  = 'Rekap Gaji Magang - Periode ' .
            ($periodeMulai ? Carbon::parse($periodeMulai)->format('d M Y') : '-') . ' s/d ' .
            ($periodeSelesai ? Carbon::parse($periodeSelesai)->format('d M Y') : '-');
        $header = ['No', 'Nama', 'Departemen', 'Hadir', 'Tidak Hadir', 'Izin/Sakit', 'Jam Lembur', 'Total Gaji', 'Status'];

        $rows = $data->values()->map(function ($row, $idx) {
            return [
                'no'         => $idx + 1,
                'nama'       => $row->user->username ?? '-',
                'departemen' => $row->magang->departemen->nama_departemen ?? '-',
                'hadir'      => $row->jumlah_hadir . ' hari',
                'alpha'      => $row->jumlah_alpha . ' hari',
                'izin_sakit' => $row->jumlah_izin_sakit . ' hari',
                'jam_lembur' => $row->jam_lembur . ' jam',
                'total_gaji' => 'Rp ' . number_format($row->total_gaji, 0, ',', '.'),
                'status'     => $row->status === 'dibayar' ? 'Dibayar' : 'Belum Dibayar',
            ];
        })->all();

        $html = view('HRD.data-karyawan-pdf', compact('title', 'header', 'rows'))->render();

        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'Rekap-Gaji-Magang_' . ($periodeMulai ?: 'periode') . '.pdf';

        return response($dompdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Content-Length', strlen($dompdf->output()))
            ->header('Cache-Control', 'private, max-age=0, must-revalidate')
            ->header('Pragma', 'public');
    }

    /**
     * Generate slip gaji individual (PDF) dari satu record histori yang
     * sudah tersimpan (bukan hitung ulang live), supaya angkanya konsisten
     * dengan yang sudah di-generate/dibayar.
     */
    public function slip(PenggajianMagang $penggajian)
    {
        $penggajian->load(['magang.departemen', 'user', 'dibayarOleh']);

        $html = view('HRD.penggajian-slip', ['p' => $penggajian])->render();

        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $namaFile = str_replace(' ', '_', $penggajian->user->username ?? 'magang');
        $filename = 'Slip-Gaji_' . $namaFile . '_' . $penggajian->periode_mulai->format('Ymd') . '.pdf';

        return response($dompdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Content-Length', strlen($dompdf->output()))
            ->header('Cache-Control', 'private, max-age=0, must-revalidate')
            ->header('Pragma', 'public');
    }

    /**
     * Hitung rincian gaji satu anak magang untuk satu rentang periode
     * tertentu (dipakai saat generate). Gaji per hari diambil dari
     * riwayat_shift yang berlaku paling akhir dalam periode tsb, dengan
     * fallback ke shift_awal kalau belum ada riwayat sama sekali.
     */
    private function hitungGajiPeriode(Magang $magang, string $periodeMulai, string $periodeSelesai): array
    {
        $jumlahHadir = $magang->absensi()
            ->where('status', 'hadir')
            ->whereBetween('tanggal', [$periodeMulai, $periodeSelesai])
            ->count();

        $jumlahAlpha = $magang->absensi()
            ->where('status', 'alpha')
            ->whereBetween('tanggal', [$periodeMulai, $periodeSelesai])
            ->count();

        $jumlahIzinSakit = $magang->absensi()
            ->whereIn('status', ['izin', 'sakit'])
            ->whereBetween('tanggal', [$periodeMulai, $periodeSelesai])
            ->count();

        $riwayatTerbaru = RiwayatShift::where('user_id', $magang->user_id)
            ->where('minggu_mulai', '<=', $periodeSelesai)
            ->orderByDesc('minggu_mulai')
            ->first();

        $gajiPerHari = $riwayatTerbaru->gaji_magang_saat_itu
            ?? ($magang->shiftAwal->gaji_magang ?? 0);

        $totalGajiPokok = $jumlahHadir * $gajiPerHari;

        $jamLembur = (float) $magang->lembur()
            ->where('status', 'disetujui')
            ->whereBetween('tanggal', [$periodeMulai, $periodeSelesai])
            ->sum('durasi_jam');

        $totalLembur = $jamLembur * 10000;

        return [
            'jumlah_hadir'      => $jumlahHadir,
            'jumlah_alpha'      => $jumlahAlpha,
            'jumlah_izin_sakit' => $jumlahIzinSakit,
            'gaji_per_hari'     => $gajiPerHari,
            'jam_lembur'        => $jamLembur,
            'total_lembur'      => $totalLembur,
            'total_gaji'        => $totalGajiPokok + $totalLembur,
        ];
    }
}
