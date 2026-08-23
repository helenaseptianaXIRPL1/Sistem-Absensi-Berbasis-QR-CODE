<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;

class AttendanceScanController extends Controller
{
     private const LATE_HOUR = 8;
    private const LATE_MINUTE = 15;

    // Toleransi buat magang datang lebih awal sebelum jam masuk shift-nya (menit).
    private const SHIFT_EARLY_TOLERANCE_MINUTES = 0;

    private function failScan(string $message): void
    {
        throw new HttpResponseException(response()->json([
            'ok' => false,
            'message' => $message,
        ], 422));
    }

    private static function normalizeTimeString(mixed $time): string
    {
        if ($time instanceof Carbon) return $time->format('H:i:s');
        $s = trim((string)$time);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
            $h   = str_pad((string)((int)$m[1]), 2, '0', STR_PAD_LEFT);
            $i   = str_pad((string)((int)$m[2]), 2, '0', STR_PAD_LEFT);
            $sec = isset($m[3]) ? str_pad((string)((int)$m[3]), 2, '0', STR_PAD_LEFT) : '00';
            return "{$h}:{$i}:{$sec}";
        }
        return Carbon::parse($s)->format('H:i:s');
    }

    private static function windowFromDateAndTimes(string $dateYmd, string $startTime, string $endTime): array
    {
        $tz = config('app.timezone');
        $st = self::normalizeTimeString($startTime);
        $et = self::normalizeTimeString($endTime);
        $startAt = Carbon::createFromFormat('Y-m-d H:i:s', "{$dateYmd} {$st}", $tz);
        $endAt   = Carbon::createFromFormat('Y-m-d H:i:s', "{$dateYmd} {$et}", $tz);
        if ($endAt->lte($startAt)) $endAt = $endAt->copy()->addDay();
        return [$startAt, $endAt];
    }

    private function parseQrPayload(string $raw): array
    {
        $trim = trim($raw);
        if ($trim === '') {
            $this->failScan('Data QR kosong.');
            return [];
        }

        try {
            $decoded = base64_decode($raw);
            if ($decoded === false) { $this->failScan('QR tidak valid (base64 gagal).'); return []; }
            $json = json_decode($decoded, true);
            if (json_last_error() !== JSON_ERROR_NONE) { $this->failScan('QR tidak valid (json gagal).'); return []; }
            if (is_array($decoded)) $json = $decoded;
        } catch (\Exception $e) {
            $this->failScan('QR tidak valid: ' . $e->getMessage());
            return [];
        }

        if (!is_array($json)) { $this->failScan('QR tidak valid (bukan data jadwal yang dikenali).'); return []; }

        return $this->parseShortQrFormat($json) ?? $this->parseFullQrFormat($json);
    }

    private function parseShortQrFormat(array $json): ?array
    {
        $shortType = $json['t'] ?? null;
        return match ($shortType) {
            's'     => $this->parseScheduledQr($json),
            default => null,
        };
    }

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

private function parseScheduledQr(array $json): array
{
    $genId = $json['id'] ?? null;
    if (!$genId) { $this->failScan('QR tidak memiliki ID sesi.'); return []; }

    // ✅ find() pakai primary key id_generate
    $generate = \App\Models\Generate::find($genId);
    if (!$generate) { $this->failScan('Sesi QR tidak ditemukan di database.'); return []; }

    // ✅ Pakai 'tanggal' bukan 'valid_date'
    $validDate = Carbon::parse($generate->tanggal)->format('Y-m-d');
    [$startAt, $endAt] = self::windowFromDateAndTimes(
        $validDate,
        self::normalizeTimeString($generate->start_time),
        self::normalizeTimeString($generate->end_time)
    );

    return [
        'valid_date'  => $validDate,
        'start_at'    => $startAt,
        'end_at'      => $endAt,
        'start_ts_ms' => $startAt->getTimestamp() * 1000,
        'end_ts_ms'   => $endAt->getTimestamp() * 1000,
        'id_generate' => $generate->id_generate, // ✅ primary key yang benar
    ];
}

private function parseFullQrFormat(array $json): array
{
    $isShortStatic = ($json['t']    ?? null) === 'ss';
    $isLiveDash    = ($json['type'] ?? null) === 'live_dashboard';

    if (!$isShortStatic && !$isLiveDash) {
        $this->failScan('Format QR tidak didukung.');
        return [];
    }

    $validDate = (string)($json['validDate'] ?? $json['d'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $validDate)) {
        $this->failScan('Tanggal berlaku QR tidak valid.');
        return [];
    }

    $startTime = (string)($json['startTime'] ?? $json['s'] ?? '');
    $endTime   = (string)($json['endTime']   ?? $json['e'] ?? '');
    if ($startTime === '' || $endTime === '') { $this->failScan('Jadwal QR tidak lengkap.'); return []; }

    [$startAt, $endAt] = self::windowFromDateAndTimes($validDate, $startTime, $endTime);

    // ✅ Coba cari Generate berdasarkan tanggal jika ada id di payload
    $genId      = $json['id'] ?? null;
    $idGenerate = null;
    if ($genId) {
        $generate   = \App\Models\Generate::find($genId);
        $idGenerate = $generate?->id_generate;
    }

    return [
        'valid_date'  => $validDate,
        'start_at'    => $startAt,
        'end_at'      => $endAt,
        'start_ts_ms' => isset($json['startTimestamp']) ? (int)$json['startTimestamp'] : (isset($json['st']) ? (int)$json['st'] : null),
        'end_ts_ms'   => isset($json['endTimestamp'])   ? (int)$json['endTimestamp']   : (isset($json['et']) ? (int)$json['et'] : null),
        'id_generate' => $idGenerate,
    ];
}

    private function assertScheduleActive(array $payload): void
    {
        $tz  = config('app.timezone');
        $now = Carbon::now($tz);

        if ($payload['valid_date'] !== $now->toDateString()) {
            $this->failScan('QR ini tidak berlaku untuk hari ini.');
        }

        if ($now->lt($payload['start_at']) || $now->gt($payload['end_at'])) {
            $this->failScan('QR di luar jadwal aktif (belum dimulai atau sudah berakhir).');
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type'           => 'required|in:in',
            'raw'            => 'required|string|max:8192',
            'user_latitude'  => 'required|numeric|between:-90,90',
            'user_longitude' => 'required|numeric|between:-180,180',
        ]);

        /** @var \App\Models\User $user */
        $user    = $request->user();
        $tz      = config('app.timezone');
        $today   = Carbon::today($tz)->toDateString();
        $nowClock = Carbon::now($tz)->format('H:i:s');

        $payload = $this->parseQrPayload($validated['raw']);
        $this->assertScheduleActive($payload);
        // Validasi lokasi
        $generate = \App\Models\Generate::find($payload['id_generate']);
        if ($generate && $generate->latitude && $generate->longitude) {
            $distance = $this->calculateDistance(
                $validated['user_latitude'],
                $validated['user_longitude'],
                $generate->latitude,
                $generate->longitude
            );
            if ($distance > $generate->radius_meter) {
                $this->failScan('Lokasi Anda terlalu jauh. Jarak: ' . round($distance) . 'm, Maksimal: ' . $generate->radius_meter . 'm');
            }
        }

        // Cek sudah absen hari ini
        $row = Absensi::where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($row && $row->waktu_masuk) {
            return response()->json([
                'ok'      => false,
                'message' => 'Anda sudah absen masuk hari ini.',
            ], 422);
        }

        // Tentukan status terlambat
        $dayOfWeek = Carbon::today($tz)->dayOfWeek;
        $jadwal    = \App\Models\PengaturanJadwal::where('hari_id', $dayOfWeek)->first();
        $eksepsi   = \App\Models\KalenderEksepsi::whereDate('tanggal', $today)->first();

        $shiftAktif = $user->role === 'magang'
            ? app(\App\Services\ShiftRotasiService::class)->shiftAktif($user)
            : null;

        // Magang yang lagi punya shift aktif cuma boleh absen dalam jendela jam
        // shift-nya sendiri (dikasih toleransi dateng lebih awal), bukan cuma
        // ngikutin jendela QR yang general. Ini yang bikin anak shift 2 nggak
        // bisa nyelonong absen pagi-pagi padahal belum jamnya.
        if ($shiftAktif && $shiftAktif->jam_masuk && $shiftAktif->jam_keluar) {
            $shiftMulai = Carbon::today($tz)
                ->setTimeFromTimeString(substr((string) $shiftAktif->jam_masuk, 0, 8));
            $shiftSelesai = Carbon::today($tz)
                ->setTimeFromTimeString(substr((string) $shiftAktif->jam_keluar, 0, 8));
            if ($shiftSelesai->lte($shiftMulai)) {
                $shiftSelesai->addDay(); // shift lintas tengah malam
            }

            $bolehMulai = $shiftMulai->copy()->subMinutes(self::SHIFT_EARLY_TOLERANCE_MINUTES);
            $now        = Carbon::now($tz);

            if ($now->lt($bolehMulai)) {
                $this->failScan(
                    'Belum waktunya absen. Shift ' . $shiftAktif->nama_shift
                    . ' Anda mulai jam ' . $shiftMulai->format('H:i')
                    . ' (boleh absen mulai jam ' . $bolehMulai->format('H:i') . ').'
                );
            }

            if ($now->gt($shiftSelesai)) {
                $this->failScan(
                    'Jendela absen shift ' . $shiftAktif->nama_shift
                    . ' Anda sudah berakhir jam ' . $shiftSelesai->format('H:i') . '.'
                );
            }
        }

        // Toleransi telat (dalam menit) tetap ngikutin jadwal global - cuma titik
        // acuan "jam masuk"-nya yang beda kalau orangnya lagi ikut rotasi shift.
        $toleransiMenit = 15;
        if ($jadwal && $jadwal->jam_masuk && $jadwal->batas_telat) {
            $toleransiMenit = Carbon::parse($jadwal->jam_masuk)->diffInMinutes(Carbon::parse($jadwal->batas_telat));
        }

        if ($shiftAktif) {
            // Magang yang lagi aktif di sebuah shift: batas telat dihitung dari
            // jam masuk shift itu, bukan jadwal global (yang dibuat buat karyawan).
            $lateLine = Carbon::today($tz)
                ->setTimeFromTimeString(substr((string) $shiftAktif->jam_masuk, 0, 8))
                ->addMinutes($toleransiMenit);
        } else {
            $batasTelat = $jadwal ? $jadwal->batas_telat : '08:15:00';
            $lateLine   = Carbon::today($tz)->setTimeFromTimeString($batasTelat);
        }

        $now        = Carbon::now($tz);

        $isSetengahHari = $eksepsi
            ? $eksepsi->status_hari === 'setengah_hari'
            : ($jadwal && $jadwal->is_setengah_hari);

        $isLate = $now->gt($lateLine);

        // Status ENUM hanya: 'hadir', 'izin', 'sakit', 'alpha'
        // Info terlambat / setengah hari disimpan di kolom ket
        $statusVal = 'hadir';
        if ($isSetengahHari) {
            $ket = $isLate ? 'Setengah hari (Terlambat scan QR)' : 'Masuk setengah hari (scan QR)';
        } else {
            $ket = $isLate ? 'Terlambat (scan QR)' : null;
        }

        // ✅ Hanya pakai kolom yang ada di $fillable model
        if ($row) {
            $row->waktu_masuk  = $nowClock;
            $row->status       = $statusVal;
            $row->ket          = $ket;
            $row->id_generate  = $payload['id_generate'] ?? null;
            $row->save();
        } else {
            $row = Absensi::create([
                'user_id'      => $user->id,
                'tanggal'      => $today,
                'waktu_masuk'  => $nowClock,
                'status'       => $statusVal,
                'ket'          => $ket,
                'id_generate'  => $payload['id_generate'] ?? null,
            ]);
        }

        // Absen 'hadir' langsung ngaruh ke gaji magang, jadi dihitung ulang
        // di sini biar Total Gaji di tabel selalu up-to-date, bukan cuma
        // ke-refresh seminggu sekali lewat job rotasi shift.
        if ($statusVal === 'hadir' && $user->role === 'magang' && $user->magang) {
            $user->magang->calculateTotalGaji();
        }

        return response()->json([
            'ok'      => true,
            'message' => $isLate ? 'Absen masuk tercatat (terlambat).' : 'Absen masuk berhasil.',
            'data'    => [
                'tanggal'     => $today,
                'waktu_masuk' => $row->waktu_masuk,
                'status'      => $row->status,
                'alasan'      => $row->ket, // key tetap 'alasan' agar JS frontend tidak perlu diubah
            ],
        ]);
    }
}
