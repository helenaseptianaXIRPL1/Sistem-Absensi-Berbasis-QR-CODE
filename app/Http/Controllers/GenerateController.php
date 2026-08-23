<?php

namespace App\Http\Controllers;

use App\Models\Generate;

use App\Services\SimpleQRGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;


class GenerateController extends Controller
{
    /** Normalisasi kolom time ke H:i:s untuk jadwal. */
    private static function normalizeTimeString(mixed $time): string
    {
        if ($time instanceof Carbon) {
            return $time->format('H:i:s');
        }
        $s = trim((string) $time);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
            $h   = str_pad((string) ((int) $m[1]), 2, '0', STR_PAD_LEFT);
            $i   = str_pad((string) ((int) $m[2]), 2, '0', STR_PAD_LEFT);
            $sec = isset($m[3]) ? str_pad((string) ((int) $m[3]), 2, '0', STR_PAD_LEFT) : '00';

            return "{$h}:{$i}:{$sec}";
        }

        return Carbon::parse($s)->format('H:i:s');
    }

    /**
     * Tanggal kalender dari baris (tanpa geser timezone) + mulai/akhir di timezone aplikasi.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function scheduleBounds(Generate $row): array
    {
        $tz  = config('app.timezone');
        $raw = $row->getRawOriginal('tanggal');
        if ($raw !== null && $raw !== '') {
            $dateStr = Carbon::parse($raw)->format('Y-m-d');
        } else {
            $vd      = $row->tanggal;
            $dateStr = $vd instanceof Carbon
                ? $vd->format('Y-m-d')
                : Carbon::parse((string) $vd)->format('Y-m-d');
        }

        $st = self::normalizeTimeString($row->start_time);
        $et = self::normalizeTimeString($row->end_time);

        $startAt = Carbon::createFromFormat('Y-m-d H:i:s', "{$dateStr} {$st}", $tz);
        $endAt   = Carbon::createFromFormat('Y-m-d H:i:s', "{$dateStr} {$et}", $tz);

        if ($endAt->lte($startAt)) {
            $endAt = $endAt->copy()->addDay();
        }

        return [$startAt, $endAt];
    }

    /**
     * Hitung OTP dinamis (sama persis dengan logika di AttendanceScanController).
     */
    private static function jsStringHash(string $str): int
    {
        $hash = 0;
        $len  = strlen($str);
        for ($i = 0; $i < $len; $i++) {
            $hash = (($hash << 5) - $hash + ord($str[$i])) & 0xFFFFFFFF;
            if ($hash >= 0x80000000) {
                $hash -= 0x100000000;
            }
        }
        return $hash;
    }

    private static function dynamicOtpFromPayload(int $startTsMs, int $endTsMs, int $epochSeconds): string
    {
        $secretKey = 'worky_schedule_' . $startTsMs . '_' . $endTsMs;
        $timeStep  = 30;
        $counter   = intdiv($epochSeconds, $timeStep);
        $str       = $secretKey . $counter;
        $hash      = self::jsStringHash($str);
        return str_pad((string) (abs($hash) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    // -------------------------------------------------------------------------
    // store() — endpoint lama (dipakai frontend lain)
    // -------------------------------------------------------------------------
    public function store(Request $request)
    {
        $validated = $request->validate([
            'validDate' => 'required|date',
            'startTime' => 'required|string',
            'endTime'   => 'required|string',
            'note'      => 'nullable|string',
        ]);

        $qr = Generate::create([
            'token'      => (string) Str::uuid(),
            'tanggal'    => $validated['validDate'],
            'start_time' => $validated['startTime'],
            'end_time'   => $validated['endTime'],
        ]);

        return response()->json($qr);
    }

    public function latest()
    {
        return response()->json(Generate::latest()->first());
    }

    /**
     * Riwayat QR dengan status: upcoming (belum aktif), active, expired.
     */
    public function history()
    {
        $rows = Generate::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('start_time')
            ->orderByDesc('id_generate')
            ->get();

        $tz  = config('app.timezone');
        $now = Carbon::now($tz);

        $items = $rows->map(function ($row) use ($now) {
            [$startAt, $endAt] = self::scheduleBounds($row);

            if ($now->lt($startAt)) {
                $status = 'upcoming';
            } elseif ($now->gt($endAt)) {
                $status = 'expired';
            } else {
                $status = 'active';
            }

            $raw     = $row->getRawOriginal('tanggal');
            $dateStr = $raw !== null && $raw !== ''
                ? Carbon::parse($raw)->format('Y-m-d')
                : ($row->tanggal instanceof Carbon
                    ? $row->tanggal->format('Y-m-d')
                    : Carbon::parse((string) $row->tanggal)->format('Y-m-d'));

            $st = self::normalizeTimeString($row->start_time);
            $et = self::normalizeTimeString($row->end_time);

            return [
                'id_generate'    => $row->id_generate,
                'valid_date'     => $dateStr,
                'start_time'     => substr($st, 0, 5),
                'end_time'       => substr($et, 0, 5),
                'note'           => $row->note ?? null,
                'status'         => $status,
                'qr_image'       => $row->qr_image,
                'nama'           => $row->nama,
                'token'          => $row->token,
                'latitude'       => $row->latitude,
                'longitude'      => $row->longitude,
                'radius_meter'   => $row->radius_meter,
                'is_active'      => $row->is_active,
                'scanned_count'  => $row->scanned_count,
                'scanned_at'     => $row->scanned_at,
                'scanned_by'     => $row->scanned_by,
                'start_timestamp' => (int) round($startAt->getTimestamp() * 1000),
                'end_timestamp'   => (int) round($endAt->getTimestamp() * 1000),
                'created_at'     => $row->created_at?->toIso8601String(),
            ];
        })->values();

        return response()->json(['items' => $items]);
    }

    public function destroy(Generate $generate)
    {
        $generate->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Generate QR Code dengan data lokasi dan batas waktu.
     *
     * Payload QR di-encode sebagai base64(json) dengan format dinamis (OTP berputar)
     * yang dikenali AttendanceScanController::parseQrPayload():
     *   { "t": "d", "id": <id_generate>, "o": "<otp6digit>", "st": <startTsMs>, "et": <endTsMs> }
     *
     * Kolom yang disimpan di Absensi menggunakan 'id_generate' (bukan 'qr_id').
     */
    public function generateQR(Request $request)
    {
        $validated = $request->validate([
            'nama'         => 'required|string|max:255',
            'tanggal'      => 'required|date',
            'start_time'   => 'required|date_format:H:i',
            'end_time'     => [
                'required',
                'date_format:H:i',
                function ($attribute, $value, $fail) use ($request) {
                    if ($value < $request->input('start_time')) {
                        $fail('The end time must be after or equal to start time.');
                    }
                },
            ],
            'latitude'     => 'required|numeric|between:-90,90',
            'longitude'    => 'required|numeric|between:-180,180',
            'radius_meter' => 'required|integer|min:10|max:1000',
        ]);

        $token = (string) Str::uuid();

        // Simpan record Generate terlebih dahulu agar id_generate tersedia
        $qr = Generate::create([
            'nama'         => $validated['nama'],
            'tanggal'      => $validated['tanggal'],
            'start_time'   => $validated['start_time'],
            'end_time'     => $validated['end_time'],
            'token'        => $token,
            'latitude'     => $validated['latitude'],
            'longitude'    => $validated['longitude'],
            'radius_meter' => $validated['radius_meter'],
            'scanned_count' => 0,
            'is_active'    => true,
        ]);

        // QR ini akan dicetak, jadi payload harus static — tidak boleh berubah
        // sendiri (mis. OTP tiap 30 detik). QR baru hanya dihasilkan saat
        // generate ulang (cetak ulang), bukan otomatis oleh sistem.
        $payload = [
            't'  => 's',
            'id' => $qr->id_generate,
        ];

        // WAJIB base64 encode agar cocok dengan base64_decode() di parseQrPayload()
        $qrData  = base64_encode(json_encode($payload));
        $qrImage = SimpleQRGenerator::generateQRCode($qrData);

        $qr->update(['qr_image' => $qrImage]);

        return response()->json([
            'success'  => true,
            'qr'       => $qr,
            'qr_image' => $qrImage,
            'qr_data'  => $qrData,
            'message'  => 'QR Code berhasil di-generate dan disimpan ke database',
        ]);
    }

    /**
     * Validate QR Code scan (endpoint lama — dipakai jika ada client yang memanggil langsung).
     */
    public function validateQR(Request $request)
    {
        $validated = $request->validate([
            'token'          => 'required|string',
            'user_latitude'  => 'required|numeric',
            'user_longitude' => 'required|numeric',
        ]);

        $qr = Generate::where('token', $validated['token'])->first();

        if (!$qr) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code tidak valid',
            ], 404);
        }

        if (!$qr->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code tidak aktif',
            ], 403);
        }

        if ($qr->scanned_count >= 1) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code sudah pernah di-scan',
            ], 403);
        }

        $now        = Carbon::now();
        $validFrom  = Carbon::parse($qr->tanggal . ' ' . $qr->start_time);
        $validUntil = Carbon::parse($qr->tanggal . ' ' . $qr->end_time);

        if ($now->lt($validFrom)) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code belum aktif. Aktif mulai: ' . $validFrom->format('d M Y H:i'),
            ], 403);
        }

        if ($now->gt($validUntil)) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code sudah kadaluarsa. Kadaluarsa: ' . $validUntil->format('d M Y H:i'),
            ], 403);
        }

        $distance = $this->calculateDistance(
            $validated['user_latitude'],
            $validated['user_longitude'],
            $qr->latitude,
            $qr->longitude
        );

        if ($distance > $qr->radius_meter) {
            return response()->json([
                'success' => false,
                'message' => 'Lokasi Anda terlalu jauh. Jarak: ' . round($distance, 2) . 'm, Maksimal: ' . $qr->radius_meter . 'm',
            ], 403);
        }

        $qr->update([
            'scanned_count' => $qr->scanned_count + 1,
            'scanned_at'    => $now,
            'scanned_by'    => auth()->id() ?? null,
        ]);

        $absensi = $this->saveAbsensi($qr, $validated['user_latitude'], $validated['user_longitude'], $now);

        return response()->json([
            'success'  => true,
            'message'  => 'QR Code berhasil di-scan dan absensi tersimpan',
            'qr_info'  => [
                'nama'      => $qr->nama,
                'tanggal'   => $qr->tanggal,
                'scan_time' => $now->format('d M Y H:i:s'),
                'location'  => 'Lokasi valid',
                'distance'  => round($distance, 2) . 'm',
            ],
            'absensi' => [
                'id'          => $absensi->id ?? null,
                'waktu_masuk' => $absensi->waktu_masuk ?? null,
                'status'      => $absensi->status ?? 'success',
            ],
        ]);
    }

    /**
     * Save absensi data after successful QR scan.
     */
    private function saveAbsensi($qr, $userLatitude, $userLongitude, $scanTime)
    {
        try {
            $userId = auth()->id() ?? 1;

            $existing = \App\Models\Absensi::where('user_id', $userId)
                ->whereDate('tanggal', $qr->tanggal)
                ->first();

            $data = [
                'waktu_masuk'  => $scanTime->format('H:i:s'),
                'latitude'     => $userLatitude,
                'longitude'    => $userLongitude,
                'id_generate'  => $qr->id_generate,
                'status'       => 'Hadir',
            ];

            if ($existing) {
                $existing->update($data);
                return $existing;
            }

            return \App\Models\Absensi::create(array_merge($data, [
                'user_id' => $userId,
                'tanggal' => $qr->tanggal instanceof Carbon
                    ? $qr->tanggal->format('Y-m-d')
                    : Carbon::parse($qr->tanggal)->format('Y-m-d'),
            ]));
        } catch (\Exception $e) {
            Log::error('Error saving absensi: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get active QR code
     */
    public function getActiveQR()
    {
        $today       = Carbon::now()->format('Y-m-d');
        $currentTime = Carbon::now()->format('H:i:s');

        $activeQR = Generate::whereDate('tanggal', $today)
            ->where('start_time', '<=', $currentTime)
            ->where('end_time', '>=', $currentTime)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($activeQR) {
            return response()->json([
                'success' => true,
                'data'    => $this->formatQrResponse($activeQR, 'active'),
            ]);
        }

        $upcomingQR = Generate::whereDate('tanggal', $today)
            ->where('start_time', '>', $currentTime)
            ->orderBy('start_time', 'asc')
            ->first();

        if ($upcomingQR) {
            return response()->json([
                'success' => true,
                'data'    => $this->formatQrResponse($upcomingQR, 'upcoming'),
            ]);
        }

        $nearestQR = Generate::where('tanggal', '>=', $today)
            ->orderBy('tanggal', 'asc')
            ->orderBy('start_time', 'asc')
            ->first();

        if ($nearestQR) {
            return response()->json([
                'success' => true,
                'data'    => $this->formatQrResponse($nearestQR, 'nearest'),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Tidak ada QR code yang tersedia',
        ]);
    }

    private function formatQrResponse(Generate $qr, string $status): array
    {
        return [
            'id_generate' => $qr->id_generate,
            'nama'        => $qr->nama,
            'tanggal'     => $qr->tanggal instanceof Carbon
                ? $qr->tanggal->format('Y-m-d')
                : Carbon::parse($qr->tanggal)->format('Y-m-d'),
            'start_time'  => $qr->start_time,
            'end_time'    => $qr->end_time,
            'qr_image'    => $qr->qr_image,
            'created_at'  => $qr->created_at,
            'status'      => $status,
        ];
    }

    /**
     * Calculate distance between two coordinates in meters (Haversine formula)
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371000;

        $latFrom  = deg2rad($lat1);
        $lonFrom  = deg2rad($lon1);
        $latTo    = deg2rad($lat2);
        $lonTo    = deg2rad($lon2);
        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta / 2) ** 2
           + cos($latFrom) * cos($latTo) * sin($lonDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
