<?php

namespace App\Http\Controllers;

use App\Models\Lembur;
use App\Models\Karyawan;
use App\Models\User;
use App\Http\Requests\StoreLemburRequest;
use App\Http\Requests\UpdateLemburRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LemburController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $lembur = Lembur::with(['user', 'karyawan'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id_lembur,
                    'tanggal' => $item->tanggal,
                    'nama' => $item->user->username ?? '-',
                    'departemen' => $item->karyawan->departemen->nama_departemen ?? '-',
                    'shift' => $this->getShiftFromTime($item->jam_mulai),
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

        return response()->json($lembur);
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
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLemburRequest $request): JsonResponse
    {
        $validated = $request->validated();
        
        $lembur = Lembur::create([
            'tanggal' => $validated['tanggal'],
            'user_id' => $validated['user_id'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'durasi_jam' => $this->calculateDuration($validated['jam_mulai'], $validated['jam_selesai']),
            'ket' => $validated['ket'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json($lembur, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Lembur $lembur): JsonResponse
    {
        $lembur->load(['user', 'karyawan']);
        
        $data = [
            'id' => $lembur->id_lembur,
            'tanggal' => $lembur->tanggal,
            'nama' => $lembur->user->username ?? '-',
            'departemen' => $lembur->karyawan->departemen->nama_departemen ?? '-',
            'shift' => $this->getShiftFromTime($lembur->jam_mulai),
            'jamMulai' => $lembur->jam_mulai,
            'jamSelesai' => $lembur->jam_selesai,
            'durasi' => $lembur->durasi_jam,
            'alasan' => $lembur->ket,
            'status' => $lembur->status,
            'approved_by' => $lembur->approved_by,
            'approved_at' => $lembur->approved_at ? date('Y-m-d H:i:s', strtotime($lembur->approved_at)) : null,
            'diajukanPada' => $lembur->created_at->format('Y-m-d H:i:s'),
        ];

        return response()->json($data);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Lembur $lembur)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLemburRequest $request, Lembur $lembur): JsonResponse
    {
        $validated = $request->validated();
        
        $lembur->update([
            'tanggal' => $validated['tanggal'] ?? $lembur->tanggal,
            'user_id' => $validated['user_id'] ?? $lembur->user_id,
            'jam_mulai' => $validated['jam_mulai'] ?? $lembur->jam_mulai,
            'jam_selesai' => $validated['jam_selesai'] ?? $lembur->jam_selesai,
            'durasi_jam' => isset($validated['jam_mulai']) && isset($validated['jam_selesai']) 
                ? $this->calculateDuration($validated['jam_mulai'], $validated['jam_selesai']) 
                : $lembur->durasi_jam,
            'ket' => $validated['ket'] ?? $lembur->ket,
        ]);

        return response()->json($lembur);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lembur $lembur): JsonResponse
    {
        $lembur->delete();
        return response()->json(['message' => 'Pengajuan lembur berhasil dihapus']);
    }

    /**
     * Approve overtime request
     */
    public function approve(Request $request, Lembur $lembur): JsonResponse
    {
        $lembur->update([
            'status' => 'disetujui',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pengajuan lembur disetujui',
            'lembur' => $lembur
        ]);
    }

    /**
     * Reject overtime request
     */
    public function reject(Request $request, Lembur $lembur): JsonResponse
    {
        $lembur->update([
            'status' => 'ditolak',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pengajuan lembur ditolak',
            'lembur' => $lembur
        ]);
    }

    /**
     * Calculate duration between two times
     */
    private function calculateDuration($startTime, $endTime)
    {
        $start = strtotime($startTime);
        $end = strtotime($endTime);
        
        // Handle overnight shift
        if ($end < $start) {
            $end = strtotime('+1 day', $end);
        }
        
        $duration = ($end - $start) / 3600; // Convert to hours
        
        return round($duration, 2);
    }
}
