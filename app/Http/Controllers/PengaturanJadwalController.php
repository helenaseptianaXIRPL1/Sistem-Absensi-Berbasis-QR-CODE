<?php

namespace App\Http\Controllers;

use App\Models\PengaturanJadwal;
use App\Models\KalenderEksepsi;
use Illuminate\Http\Request;

class PengaturanJadwalController extends Controller
{
    public function index()
    {
        $jadwal = PengaturanJadwal::orderBy('hari_id')->get();

        // If empty, seed defaults
        if ($jadwal->isEmpty()) {
            $defaults = [
                ['hari_id' => 0, 'nama_hari' => 'Minggu', 'is_libur' => true,  'is_setengah_hari' => false, 'jam_masuk' => '08:00:00', 'jam_keluar' => '17:00:00', 'batas_telat' => '08:15:00'],
                ['hari_id' => 1, 'nama_hari' => 'Senin',  'is_libur' => false, 'is_setengah_hari' => false, 'jam_masuk' => '08:00:00', 'jam_keluar' => '17:00:00', 'batas_telat' => '08:15:00'],
                ['hari_id' => 2, 'nama_hari' => 'Selasa', 'is_libur' => false, 'is_setengah_hari' => false, 'jam_masuk' => '08:00:00', 'jam_keluar' => '17:00:00', 'batas_telat' => '08:15:00'],
                ['hari_id' => 3, 'nama_hari' => 'Rabu',   'is_libur' => false, 'is_setengah_hari' => false, 'jam_masuk' => '08:00:00', 'jam_keluar' => '17:00:00', 'batas_telat' => '08:15:00'],
                ['hari_id' => 4, 'nama_hari' => 'Kamis',  'is_libur' => false, 'is_setengah_hari' => false, 'jam_masuk' => '08:00:00', 'jam_keluar' => '17:00:00', 'batas_telat' => '08:15:00'],
                ['hari_id' => 5, 'nama_hari' => 'Jumat',  'is_libur' => false, 'is_setengah_hari' => false, 'jam_masuk' => '08:00:00', 'jam_keluar' => '17:00:00', 'batas_telat' => '08:15:00'],
                ['hari_id' => 6, 'nama_hari' => 'Sabtu',  'is_libur' => true,  'is_setengah_hari' => false, 'jam_masuk' => '08:00:00', 'jam_keluar' => '17:00:00', 'batas_telat' => '08:15:00'],
            ];
            foreach ($defaults as $d) {
                PengaturanJadwal::create($d);
            }
            $jadwal = PengaturanJadwal::orderBy('hari_id')->get();
        }

        return view('HRD.pengaturan-jadwal', compact('jadwal'));
    }

    public function getData()
    {
        $jadwal = PengaturanJadwal::orderBy('hari_id')->get();
        return response()->json($jadwal);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'jadwal' => 'required|array|size:7',
            'jadwal.*.hari_id' => 'required|integer|between:0,6',
            'jadwal.*.is_libur' => 'required|boolean',
            'jadwal.*.is_setengah_hari' => 'required|boolean',
            'jadwal.*.jam_masuk' => 'required|date_format:H:i',
            'jadwal.*.jam_keluar' => 'required|date_format:H:i',
            'jadwal.*.batas_telat' => 'required|date_format:H:i',
        ]);

        foreach ($validated['jadwal'] as $item) {
            PengaturanJadwal::where('hari_id', $item['hari_id'])->update([
                'is_libur' => $item['is_libur'],
                'is_setengah_hari' => $item['is_setengah_hari'],
                'jam_masuk' => $item['jam_masuk'] . ':00',
                'jam_keluar' => $item['jam_keluar'] . ':00',
                'batas_telat' => $item['batas_telat'] . ':00',
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Pengaturan jadwal berhasil disimpan.']);
    }

    public function getEksepsi()
    {
        $eksepsi = KalenderEksepsi::orderBy('tanggal', 'desc')->get();
        return response()->json($eksepsi);
    }

    public function storeEksepsi(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'status_hari' => 'required|in:kerja,setengah_hari,libur',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $eksepsi = KalenderEksepsi::updateOrCreate(
            ['tanggal' => $validated['tanggal']],
            [
                'status_hari' => $validated['status_hari'],
                'keterangan' => $validated['keterangan'] ?? null,
            ]
        );

        return response()->json(['success' => true, 'data' => $eksepsi, 'message' => 'Eksepsi berhasil disimpan.']);
    }

    public function destroyEksepsi($id)
    {
        $eksepsi = KalenderEksepsi::findOrFail($id);
        $eksepsi->delete();

        return response()->json(['success' => true, 'message' => 'Eksepsi berhasil dihapus.']);
    }
}
