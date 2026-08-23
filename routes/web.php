<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\MagangController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\DepartemenController;
use App\Http\Controllers\GenerateController;
use App\Http\Controllers\KaryawanMagangController;
use App\Http\Controllers\AttendanceScanController;
use App\Http\Controllers\KehadiranController;
use App\Http\Controllers\LemburController;
use App\Http\Controllers\LaporanScanController;
use App\Http\Controllers\PengajuanLemburController;
use App\Http\Controllers\PenggajianController;
use App\Http\Controllers\ShiftController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});// Login (guest only)
// Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
// });

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ===== AREA ADMIN (HRD) =====
// Route yang hanya bisa diakses user yang sudah login dan memiliki role admin
Route::middleware(['auth', 'admin'])->prefix('admin')->name('hrd.')->group(function () {
    // Dashboard
    Route::get('/home-hrd', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/data_karyawan', [AdminController::class, 'data'])->name('data-karyawan');
    Route::get('/data_karyawan/export-pdf', [AdminController::class, 'exportDataPdf'])->name('data-karyawan.export-pdf');
    Route::get('/lembur', [AdminController::class, 'lembur'])->name('lembur');

    Route::get('/lembur/export/excel', [AdminController::class, 'exportExcel'])->name('lembur.export.excel');
    Route::get('/lembur/export/pdf', [AdminController::class, 'exportPDF'])->name('lembur.export.pdf');

    Route::get('shift', [ShiftController::class, 'index'])->name('shift');
    Route::post('shift', [ShiftController::class, 'store'])->name('shift.store');
    Route::get('shift/export/pdf', [ShiftController::class, 'exportPdf'])->name('shift.export.pdf');
    Route::get('shift/export/excel', [ShiftController::class, 'exportExcel'])->name('shift.export.excel');
    Route::get('shift/{shift}/edit', [ShiftController::class, 'edit'])->name('shift.edit');
    Route::put('shift/{shift}', [ShiftController::class, 'update'])->name('shift.update');
    Route::delete('shift/{shift}', [ShiftController::class, 'destroy'])->name('shift.destroy');
    Route::get('shift/riwayat/{user}', [ShiftController::class, 'riwayat'])->name('shift.riwayat');


    Route::get('/pengaturan-jadwal', [\App\Http\Controllers\PengaturanJadwalController::class, 'index'])->name('pengaturan-jadwal');
    Route::get('/pengaturan-jadwal/data', [\App\Http\Controllers\PengaturanJadwalController::class, 'getData'])->name('pengaturan-jadwal.data');
    Route::post('/pengaturan-jadwal/update', [\App\Http\Controllers\PengaturanJadwalController::class, 'update'])->name('pengaturan-jadwal.update');

    Route::get('/pengaturan-jadwal/eksepsi', [\App\Http\Controllers\PengaturanJadwalController::class, 'getEksepsi'])->name('pengaturan-jadwal.eksepsi.get');
    Route::post('/pengaturan-jadwal/eksepsi', [\App\Http\Controllers\PengaturanJadwalController::class, 'storeEksepsi'])->name('pengaturan-jadwal.eksepsi.store');
    Route::delete('/pengaturan-jadwal/eksepsi/{id}', [\App\Http\Controllers\PengaturanJadwalController::class, 'destroyEksepsi'])->name('pengaturan-jadwal.eksepsi.destroy');

    // ===== API KARYAWAN =====
    Route::get('/data-karyawan-api', [KaryawanController::class, 'get'])->name('data-karyawan.index');
    Route::post('/data-karyawan-api', [KaryawanController::class, 'create'])->name('data-karyawan.store');
    Route::put('/data-karyawan-api/{karyawan}', [KaryawanController::class, 'update'])->name('data-karyawan.update');
    Route::delete('/data-karyawan-api/{karyawan}', [KaryawanController::class, 'destroy'])->name('data-karyawan.destroy');

    // ===== API JABATAN =====
    Route::get('/jabatan-api', [JabatanController::class, 'index'])->name('jabatan.index');
    Route::post('/jabatan-api', [JabatanController::class, 'store'])->name('jabatan.store');
    Route::put('/jabatan-api/{id}', [JabatanController::class, 'update'])->name('jabatan.update');
    Route::delete('/jabatan-api/{id}', [JabatanController::class, 'destroy'])->name('jabatan.destroy');

    // ===== API DEPARTEMEN =====
    // GET: Ambil semua data departemen
    Route::get('/departemen-api', [DepartemenController::class, 'index'])->name('departemen.index');
    // POST: Tambah departemen baru
    Route::post('/departemen-api', [DepartemenController::class, 'store'])->name('departemen.store');
    // PUT: Edit/update departemen yang sudah ada (gunakan ID departemen)
    Route::put('/departemen-api/{id}', [DepartemenController::class, 'update'])->name('departemen.update');
    // DELETE: Hapus departemen (gunakan ID departemen)
    Route::delete('/departemen-api/{id}', [DepartemenController::class, 'destroy'])->name('departemen.destroy');

    // ===== API MAGANG =====
    Route::get('/magang-api', [MagangController::class, 'index'])->name('magang.index');
    Route::post('/magang-api', [MagangController::class, 'store'])->name('magang.store');
    Route::put('/magang-api/{magang}', [MagangController::class, 'update'])->name('magang.update');
    Route::delete('/magang-api/{magang}', [MagangController::class, 'destroy'])->name('magang.destroy');
    // Route::get('/departemen', [AdminController::class, 'departemen'])->name('departemen.departemen');
    Route::get('/generate_qr', [AdminController::class, 'generate'])->name('generate-qr');
    Route::get('/scan-qr', function() {
        return view('scanQR');
    })->name('scan-qr');
    Route::post('/generate-qr', [GenerateController::class, 'store']);
    Route::post('/generate-qr-code', [GenerateController::class, 'generateQR'])->name('generate-qr-code');
    Route::post('/validate-qr', [GenerateController::class, 'validateQR'])->name('validate-qr');
    Route::get('/latest-qr', [GenerateController::class, 'latest']);
    Route::get('/qr-history', [GenerateController::class, 'history'])->name('qr-history');
    Route::delete('/qr-history/{generate}', [GenerateController::class, 'destroy'])->name('qr-destroy');
    Route::get('/laporan', [LaporanScanController::class, 'laporan'])->name('laporan');
    Route::get('/laporan-data', [LaporanScanController::class, 'getData'])->name('laporan.data');
    Route::get('/laporan-export', [LaporanScanController::class, 'exportExcel'])->name('laporan.export');
    Route::get('/laporan-users', [LaporanScanController::class, 'getUsers'])->name('laporan.users');

    // ===== API LEMBUR =====
    Route::get('/lembur-api', [LemburController::class, 'index'])->name('lembur.index');
    Route::post('/lembur-api', [LemburController::class, 'store'])->name('lembur.store');
    Route::get('/lembur-api/{lembur}', [LemburController::class, 'show'])->name('lembur.show');
    Route::put('/lembur-api/{lembur}', [LemburController::class, 'update'])->name('lembur.update');
    Route::delete('/lembur-api/{lembur}', [LemburController::class, 'destroy'])->name('lembur.destroy');
    Route::post('/lembur-api/{lembur}/approve', [LemburController::class, 'approve'])->name('lembur.approve');
    Route::post('/lembur-api/{lembur}/reject', [LemburController::class, 'reject'])->name('lembur.reject');

    // ===== API KEHADIRAN (RIWAYAT SCAN) =====
    Route::get('/kehadiran-api', [KehadiranController::class, 'adminIndex'])->name('kehadiran.index');

    // ===== PENGAJUAN IZIN / SAKIT =====
    Route::post('/kehadiran/{kehadiran}/approve-izin', [LaporanScanController::class, 'approveIzin'])->name('kehadiran.approve-izin');
    Route::post('/kehadiran/{kehadiran}/reject-izin', [LaporanScanController::class, 'rejectIzin'])->name('kehadiran.reject-izin');

    // ===== PENGGAJIAN MAGANG (periode 2 mingguan) =====
    Route::get('/penggajian', [PenggajianController::class, 'index'])->name('penggajian');
    Route::post('/penggajian/generate', [PenggajianController::class, 'generate'])->name('penggajian.generate');
    Route::post('/penggajian/{penggajian}/toggle-pay', [PenggajianController::class, 'togglePay'])->name('penggajian.toggle-pay');
    Route::get('/penggajian/export/excel', [PenggajianController::class, 'exportExcel'])->name('penggajian.export.excel');
    Route::get('/penggajian/export/pdf', [PenggajianController::class, 'exportPdf'])->name('penggajian.export.pdf');
    Route::get('/penggajian/{penggajian}/slip', [PenggajianController::class, 'slip'])->name('penggajian.slip');

    // tambahkan route admin lainnya di sini
});

// Debug route tanpa authentication untuk testing
Route::get('/kehadiran-api-debug', [KehadiranController::class, 'adminIndex']);
Route::get('/admin/laporan-data-debug', [LaporanScanController::class, 'getData']);

// Route export laporan
Route::get('/admin/laporan/export-excel', [LaporanScanController::class, 'exportExcel']);
Route::get('/admin/laporan/export-pdf', [LaporanScanController::class, 'exportPDF']);

// Route untuk QR code aktif
Route::get('/admin/active-qr', [GenerateController::class, 'getActiveQR']);

// Route::middleware(['auth', 'admin'])->prefix('admin')->name('hrd.')->group(function () {
//     Route::get('/data_karyawan', [AdminController::class, 'data'])->name('data-karyawan');
//     // tambahkan route admin lainnya di sini
// });


// Area Karyawan
Route::middleware(['auth', 'karyawan'])->prefix('karyawan')->name('karyawan.')->group(function () {
    Route::get('/home-karyawan', [KaryawanMagangController::class, 'index'])->name('dashboard');
    Route::get('/kehadiran', [KaryawanMagangController::class, 'hadir'])->name('kehadiran');
    Route::get('/notifikasi', [KaryawanMagangController::class, 'notif'])->name('notifikasi');
    Route::post('/scan-absensi', [AttendanceScanController::class, 'store'])->name('scan-absensi');
    Route::post('/pengajuan-izin', [KaryawanMagangController::class, 'ajukanIzin'])->name('pengajuan-izin');
     Route::get('/pengajuan-lembur', [PengajuanLemburController::class, 'index'])->name('pengajuan-lembur');
     Route::post('/pengajuan-lembur-api', [PengajuanLemburController::class, 'store'])->name('api.lembur.store');
     Route::get('/pengajuan-lembur-api', [PengajuanLemburController::class, 'riwayat'])->name('api.lembur.index');
    // tambahkan route karyawan lainnya di sini
});
