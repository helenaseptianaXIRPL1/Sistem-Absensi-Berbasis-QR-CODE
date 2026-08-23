<?php

namespace App\Http\Controllers;

use App\Models\Lembur;
use App\Http\Requests\StoreLemburRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengajuanLemburController extends Controller
{
    public function index()
    {
        return view('Karyawan.pengajuan-lembur');
    }

     public function store(StoreLemburRequest $request): JsonResponse
    {
        $validated = $request->validated();
 
        // Pastikan karyawan hanya bisa submit atas namanya sendiri
        $userId = auth()->id();
 
        // Cek duplikasi: tidak boleh ada lembur pending/disetujui di tanggal yang sama
        $existing = Lembur::where('user_id', $userId)
            ->where('tanggal', $validated['tanggal'])
            ->whereIn('status', ['pending', 'disetujui'])
            ->first();
 
        if ($existing) {
            $statusLabel = $existing->status === 'pending' ? 'Menunggu Persetujuan' : 'Disetujui';
            return response()->json([
                'message' => "Anda sudah memiliki pengajuan lembur pada tanggal {$validated['tanggal']} dengan status {$statusLabel}."
            ], 422);
        }
 
        $lembur = Lembur::create([
            'tanggal'     => $validated['tanggal'],
            'user_id'     => $userId,
            'jam_mulai'   => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'durasi_jam'  => $this->calculateDuration($validated['jam_mulai'], $validated['jam_selesai']),
            'ket'         => $validated['ket'] ?? null,
            'status'      => 'pending',
        ]);
 
        return response()->json(
            $this->formatLembur($lembur->load(['user', 'karyawan.departemen'])),
            201
        );
    }

        public function riwayat(): JsonResponse
    {
        $lembur = Lembur::with(['user', 'karyawan.departemen'])
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($item) => $this->formatLembur($item));
 
        return response()->json($lembur);
    }

        private function formatLembur(Lembur $item): array
    {
        return [
            'id'           => $item->id_lembur,
            'tanggal'      => $item->tanggal,
            'nama'         => $item->user->username ?? '-',
            'departemen'   => $item->karyawan->departemen->nama_departemen ?? '-',
            'shift'        => $this->getShiftFromTime($item->jam_mulai),
            'jamMulai'     => $item->jam_mulai,
            'jamSelesai'   => $item->jam_selesai,
            'durasi'       => $item->durasi_jam,
            'alasan'       => $item->ket,
            'status'       => $item->status,
            'diajukanPada' => $item->created_at->format('Y-m-d H:i:s'),
        ];
    }
 
    /**
     * Tentukan shift berdasarkan jam mulai.
     */
    private function getShiftFromTime(string $time): string
    {
        $hour = (int) date('H', strtotime($time));
 
        if ($hour >= 6 && $hour < 14) return 'Pagi';
        if ($hour >= 14 && $hour < 22) return 'Siang';
        return 'Malam';
    }
 
    /**
     * Hitung durasi lembur dalam jam.
     */
    private function calculateDuration(string $startTime, string $endTime): float
    {
        $start = strtotime($startTime);
        $end   = strtotime($endTime);
 
        // Handle overnight (cross midnight)
        if ($end <= $start) {
            $end = strtotime('+1 day', $end);
        }
 
        return round(($end - $start) / 3600, 2);
    }

    
}
