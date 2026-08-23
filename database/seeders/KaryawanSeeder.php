<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KaryawanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jabatanRows = [
            ['nama_jabatan' => 'Staff HR', 'gaji_pokok' => 4500000],
            ['nama_jabatan' => 'Staff IT', 'gaji_pokok' => 5500000],
            ['nama_jabatan' => 'Staff Finance', 'gaji_pokok' => 5000000],
        ];

        foreach ($jabatanRows as $jabatan) {
            DB::table('jabatan')->updateOrInsert(
                ['nama_jabatan' => $jabatan['nama_jabatan']],
                $jabatan + ['updated_at' => now(), 'created_at' => now()]
            );
        }

        $departemenRows = [
            ['nama_departemen' => 'Human Resource'],
            ['nama_departemen' => 'Information Technology'],
            ['nama_departemen' => 'Finance'],
        ];

        foreach ($departemenRows as $departemen) {
            DB::table('departemen')->updateOrInsert(
                ['nama_departemen' => $departemen['nama_departemen']],
                $departemen + ['updated_at' => now(), 'created_at' => now()]
            );
        }

        $sampleRows = [
            [
                'nik' => 'KRY-001',
                'nama' => 'Budi Santoso',
                'jabatan' => 'Staff HR',
                'departemen' => 'Human Resource',
                'nohp' => '081234567801',
                'tgl_bergabung' => '2025-01-10',
                'status' => 'aktif',
            ],
            [
                'nik' => 'KRY-002',
                'nama' => 'Siti Rahma',
                'jabatan' => 'Staff IT',
                'departemen' => 'Information Technology',
                'nohp' => '081234567802',
                'tgl_bergabung' => '2025-02-03',
                'status' => 'aktif',
            ],
            [
                'nik' => 'KRY-003',
                'nama' => 'Andi Pratama',
                'jabatan' => 'Staff Finance',
                'departemen' => 'Finance',
                'nohp' => '081234567803',
                'tgl_bergabung' => '2025-02-17',
                'status' => 'aktif',
            ],
        ];

        foreach ($sampleRows as $row) {
            $jabatan = DB::table('jabatan')->where('nama_jabatan', $row['jabatan'])->first();
            $departemen = DB::table('departemen')->where('nama_departemen', $row['departemen'])->first();
            if (!$jabatan || !$departemen) {
                continue;
            }

            DB::table('users')->updateOrInsert(
                ['username' => $row['nama']],
                [
                    'role' => 'karyawan',
                    'password' => 'karyawan123',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $user = DB::table('users')->where('username', $row['nama'])->first();
            if (!$user) {
                continue;
            }

            $userId = $user->id ?? $user->id_user ?? null;
            if (!$userId) {
                continue;
            }

            DB::table('karyawan')->updateOrInsert(
                ['nik' => $row['nik']],
                [
                    'user_id' => $userId,
                    'id_jabatan' => $jabatan->id_jabatan,
                    'id_departemen' => $departemen->id_departemen,
                    'nohp' => $row['nohp'],
                    'tgl_bergabung' => $row['tgl_bergabung'],
                    'status' => $row['status'],
                    'total_gaji' => $jabatan->gaji_pokok,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $sampleMagangRows = [
            [
                'nama' => 'Rina Wulandari',
                'jabatan' => 'Staff IT',
                'departemen' => 'Information Technology',
                'asal_sekolah' => 'SMK Negeri 1 Bandung',
                'no_hp' => '081234567901',
                'tanggal_mulai' => '2026-01-08',
                'tanggal_selesai' => '2026-04-08',
                'pembimbing' => 'Siti Rahma',
            ],
            [
                'nama' => 'Dimas Saputra',
                'jabatan' => 'Staff HR',
                'departemen' => 'Human Resource',
                'asal_sekolah' => 'Universitas Indonesia',
                'no_hp' => '081234567902',
                'tanggal_mulai' => '2026-02-01',
                'tanggal_selesai' => '2026-05-01',
                'pembimbing' => 'Budi Santoso',
            ],
            [
                'nama' => 'Nadia Putri',
                'jabatan' => 'Staff Finance',
                'departemen' => 'Finance',
                'asal_sekolah' => 'Politeknik Negeri Jakarta',
                'no_hp' => '081234567903',
                'tanggal_mulai' => '2026-01-15',
                'tanggal_selesai' => '2026-04-15',
                'pembimbing' => 'Andi Pratama',
            ],
        ];

        foreach ($sampleMagangRows as $row) {
            $jabatan = DB::table('jabatan')->where('nama_jabatan', $row['jabatan'])->first();
            $departemen = DB::table('departemen')->where('nama_departemen', $row['departemen'])->first();
            if (!$jabatan || !$departemen) {
                continue;
            }

            DB::table('users')->updateOrInsert(
                ['username' => $row['nama']],
                [
                    'role' => 'magang',
                    'password' => 'magang123',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $user = DB::table('users')->where('username', $row['nama'])->first();
            if (!$user) {
                continue;
            }

            $userId = $user->id ?? $user->id_user ?? null;
            if (!$userId) {
                continue;
            }

            DB::table('magang')->updateOrInsert(
                ['user_id' => $userId],
                [
                    'id_jabatan' => $jabatan->id_jabatan,
                    'id_departemen' => $departemen->id_departemen,
                    'asal_sekolah' => $row['asal_sekolah'],
                    'no_hp' => $row['no_hp'],
                    'tanggal_mulai' => $row['tanggal_mulai'],
                    'tanggal_selesai' => $row['tanggal_selesai'],
                    'pembimbing' => $row['pembimbing'],
                    'total_gaji' => 0,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}