<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KehadiranController extends Controller
{
    public function adminIndex(Request $request): JsonResponse
    {
        $date = (string) $request->query('date', '');
        $status = strtolower((string) $request->query('status', 'all'));
        $q = trim((string) $request->query('q', ''));
        $limit = (int) $request->query('limit', 500);
        if ($limit < 1) $limit = 1;
        if ($limit > 2000) $limit = 2000;

        $kehadiranTable = 'kehadiran';
        $hasShiftId = Schema::hasColumn($kehadiranTable, 'id_shift');
        $hasWaktuKeluar = Schema::hasColumn($kehadiranTable, 'waktu_keluar');
        $hasAlasan = Schema::hasColumn($kehadiranTable, 'alasan');
        $hasKet = Schema::hasColumn($kehadiranTable, 'ket');

        $qb = DB::table($kehadiranTable)
            ->leftJoin('users', "{$kehadiranTable}.user_id", '=', 'users.id')
            ->leftJoin('karyawan', "{$kehadiranTable}.user_id", '=', 'karyawan.user_id')
            ->leftJoin('magang', "{$kehadiranTable}.user_id", '=', 'magang.user_id')
            ->leftJoin('departemen', function ($join) {
                $join->on('departemen.id_departemen', '=', 'karyawan.id_departemen')
                    ->orOn('departemen.id_departemen', '=', 'magang.id_departemen');
            })
            ->leftJoin('generate', "{$kehadiranTable}.id_generate", '=', 'generate.id_generate');

        if ($hasShiftId && Schema::hasTable('shift')) {
            $qb->leftJoin('shift', "{$kehadiranTable}.id_shift", '=', 'shift.id_shift');
        }

        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $qb->whereDate("{$kehadiranTable}.tanggal", $date);
        }

        if ($q !== '') {
            $qb->where(function ($w) use ($q) {
                $w->where('users.username', 'like', "%{$q}%")
                    ->orWhere('karyawan.nik', 'like', "%{$q}%");
            });
        }

        $select = [
            "{$kehadiranTable}.id as id",
            "{$kehadiranTable}.user_id as user_id",
            "{$kehadiranTable}.tanggal as tanggal",
            "{$kehadiranTable}.waktu_masuk as waktu_masuk",
            "{$kehadiranTable}.status as status",
            'users.username as nama',
            'karyawan.nik as nik',
            'departemen.nama_departemen as departemen',
            'generate.nama as qr_nama',
            'generate.tanggal as qr_tanggal',
            'generate.start_time as qr_start_time',
            'generate.end_time as qr_end_time',
            'generate.type as qr_type',
            'generate.token as qr_token',
        ];

        if ($hasWaktuKeluar) $select[] = "{$kehadiranTable}.waktu_keluar as waktu_keluar";
        if ($hasAlasan) $select[] = "{$kehadiranTable}.alasan as alasan";
        if ($hasKet) $select[] = "{$kehadiranTable}.ket as ket";
        if ($hasShiftId && Schema::hasTable('shift')) $select[] = 'shift.nama_shift as shift';

        $rows = $qb
            ->select($select)
            ->orderByDesc("{$kehadiranTable}.tanggal")
            ->orderByDesc("{$kehadiranTable}.waktu_masuk")
            ->limit($limit)
            ->get()
            ->map(function ($r) {
                $alasan = (string) ($r->alasan ?? '');
                $ket = (string) ($r->ket ?? '');
                $keterangan = $alasan !== '' ? $alasan : ($ket !== '' ? $ket : null);

                $rawStatus = strtolower((string) ($r->status ?? ''));
                $derived = $rawStatus;
                if ($derived === 'hadir' && $alasan !== '' && str_contains(strtolower($alasan), 'terlambat')) {
                    $derived = 'terlambat';
                }

                return [
                    'id' => $r->id,
                    'nik' => $r->nik ?? '-',
                    'nama' => $r->nama ?? '-',
                    'departemen' => $r->departemen ?? '-',
                    'tanggal' => $r->tanggal,
                    'shift' => $r->shift ?? '-',
                    'jam_scan' => $r->waktu_masuk ?? null,
                    'status' => $derived,
                    'keterangan' => $keterangan,
                    'waktu_masuk' => $r->waktu_masuk ?? null,
                    'waktu_keluar' => $r->waktu_keluar ?? null,
                    'qr_nama' => $r->qr_nama ?? '-',
                    'qr_tanggal' => $r->qr_tanggal ?? '-',
                    'qr_start_time' => $r->qr_start_time ?? '-',
                    'qr_end_time' => $r->qr_end_time ?? '-',
                    'qr_type' => $r->qr_type ?? '-',
                    'qr_token' => $r->qr_token ?? '-',
                ];
            })
            ->values();

        if ($status !== 'all') {
            $rows = $rows->filter(fn ($x) => ($x['status'] ?? '') === $status)->values();
        }

        return response()->json($rows);
    }
}

