<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Lembur;
use App\Models\User;
use App\Models\Karyawan;

class LemburSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing users and karyawan for relationships
        $users = User::where('role', 'karyawan')->limit(5)->get();
        $karyawan = Karyawan::with(['user', 'departemen'])->limit(5)->get();

        if ($users->isEmpty()) {
            $this->command->info('No users found. Please run AdminSeeder first.');
            return;
        }

        // Create user array for safe access
        $userArray = $users->toArray();
        $karyawanArray = $karyawan->toArray();

        $lemburData = [
            [
                'tanggal' => '2024-01-15',
                'user_id' => isset($karyawanArray[0]) ? $karyawanArray[0]['user_id'] : $userArray[0]['id'],
                'jam_mulai' => '18:00',
                'jam_selesai' => '22:00',
                'durasi_jam' => 4.0,
                'ket' => 'Menyelesaikan project deadline klien',
                'status' => 'disetujui',
                'approved_by' => 1,
                'approved_at' => '2024-01-15 10:30:00',
                'created_at' => '2024-01-15 08:00:00',
            ],
            [
                'tanggal' => '2024-01-16',
                'user_id' => isset($karyawanArray[1]) ? $karyawanArray[1]['user_id'] : $userArray[1]['id'] ?? $userArray[0]['id'],
                'jam_mulai' => '08:00',
                'jam_selesai' => '12:00',
                'durasi_jam' => 4.0,
                'ket' => 'Maintenance sistem database',
                'status' => 'disetujui',
                'approved_by' => 1,
                'approved_at' => '2024-01-16 09:15:00',
                'created_at' => '2024-01-16 07:30:00',
            ],
            [
                'tanggal' => '2024-01-17',
                'user_id' => isset($karyawanArray[2]) ? $karyawanArray[2]['user_id'] : $userArray[2]['id'] ?? $userArray[0]['id'],
                'jam_mulai' => '22:00',
                'jam_selesai' => '02:00',
                'durasi_jam' => 4.0,
                'ket' => 'Backup data server rutin',
                'status' => 'pending',
                'created_at' => '2024-01-17 20:00:00',
            ],
            [
                'tanggal' => '2024-01-18',
                'user_id' => isset($karyawanArray[3]) ? $karyawanArray[3]['user_id'] : $userArray[3]['id'] ?? $userArray[0]['id'],
                'jam_mulai' => '14:00',
                'jam_selesai' => '18:00',
                'durasi_jam' => 4.0,
                'ket' => 'Training karyawan baru',
                'status' => 'pending',
                'created_at' => '2024-01-18 13:00:00',
            ],
            [
                'tanggal' => '2024-01-19',
                'user_id' => isset($karyawanArray[4]) ? $karyawanArray[4]['user_id'] : $userArray[4]['id'] ?? $userArray[0]['id'],
                'jam_mulai' => '10:00',
                'jam_selesai' => '14:00',
                'durasi_jam' => 4.0,
                'ket' => 'Meeting dengan klien untuk project baru',
                'status' => 'ditolak',
                'approved_by' => 1,
                'approved_at' => '2024-01-19 11:00:00',
                'created_at' => '2024-01-19 09:00:00',
            ],
            [
                'tanggal' => '2024-01-20',
                'user_id' => isset($karyawanArray[0]) ? $karyawanArray[0]['user_id'] : $userArray[0]['id'],
                'jam_mulai' => '16:00',
                'jam_selesai' => '20:00',
                'durasi_jam' => 4.0,
                'ket' => 'Urgent bug fixing production',
                'status' => 'disetujui',
                'approved_by' => 1,
                'approved_at' => '2024-01-20 16:30:00',
                'created_at' => '2024-01-20 15:30:00',
            ],
            [
                'tanggal' => date('Y-m-d'), // Today
                'user_id' => isset($karyawanArray[1]) ? $karyawanArray[1]['user_id'] : $userArray[1]['id'] ?? $userArray[0]['id'],
                'jam_mulai' => '08:00',
                'jam_selesai' => '12:00',
                'durasi_jam' => 4.0,
                'ket' => 'Pengembangan fitur baru',
                'status' => 'pending',
                'created_at' => now(),
            ],
        ];

        // Insert data
        foreach ($lemburData as $data) {
            Lembur::create($data);
        }

        $this->command->info('Lembur seeder completed successfully!');
        $this->command->info('Created ' . count($lemburData) . ' overtime records');
        $this->command->info('- 4 approved records');
        $this->command->info('- 2 pending records');
        $this->command->info('- 1 rejected record');
    }
}
