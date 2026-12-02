<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data uji untuk Desa Sukamaju.
 * Aman dijalankan berulang kali (tidak membuat data ganda).
 *
 * Dijalankan otomatis melalui DatabaseSeeder.
 */
class DemoBansosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Wilayah
        DB::table('wilayah')->updateOrInsert(
            ['kelurahan_desa' => 'Siwalankerto'],
            [
                'provinsi' => 'Jawa Timur',
                'kabupaten_kota' => 'Kota Surabaya',
                'kecamatan' => 'Wonocolo',
                'rw' => '01',
                'rt' => '01',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        $wilayahId = DB::table('wilayah')->where('kelurahan_desa', 'Siwalankerto')->value('id');
        
        DB::table('wilayah')->updateOrInsert(
            ['kelurahan_desa' => 'Songgokerto '],
            [
                'provinsi' => 'Jawa Timur',
                'kabupaten_kota' => 'Kota Batu',
                'kecamatan' => 'Batu',
                'rw' => '01',
                'rt' => '01',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        $wilayahId2 = DB::table('wilayah')->where('kelurahan_desa', 'Songgokerto')->value('id');

        // 2. Akun uji (password: password123)
        $akun = [
            ['name' => 'Solikin', 'email' => 'kades@gmail.com',   'role' => 'kepala_desa'],
            ['name' => 'anis', 'email' => 'petugas@gmail.com', 'role' => 'petugas'],
        ];
        $akun2 = [
            ['name' => 'Wawan', 'email' => 'kades2@gmail.com',   'role' => 'kepala_desa'],
            ['name' => 'Rudi', 'email' => 'petugas2@gmail.com', 'role' => 'petugas'],
        ];

        foreach ($akun as $a) {
            DB::table('users')->updateOrInsert(
                ['email' => $a['email']],
                [
                    'name' => $a['name'],
                    'password' => Hash::make('password'),
                    'role' => $a['role'],
                    'id_wilayah' => $wilayahId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
        foreach ($akun2 as $a) {
            DB::table('users')->updateOrInsert(
                ['email' => $a['email']],
                [
                    'name' => $a['name'],
                    'password' => Hash::make('password'),
                    'role' => $a['role'],
                    'id_wilayah' => $wilayahId2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // 2.1 Akun Admin Sistem
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@gmail.com'],
            [
                'name'       => 'Admin Salurin',
                'password'   => Hash::make('password'),
                'role'       => 'admin',
                'id_wilayah' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $kadesId = DB::table('users')->where('email', 'kades@gmail.com')->value('id');
        $petugasId = DB::table('users')->where('email', 'petugas@gmail.com')->value('id');

        // 3. Jenis bantuan & periode
        $jenisBantuan = [
            [
                'nama_bantuan' => 'Bantuan Langsung Tunai Desa',
                'nominal' => 300000,
                'deskripsi' => 'Bantuan tunai untuk keluarga kurang mampu (data uji).',
            ],
            [
                'nama_bantuan' => 'Program Keluarga Harapan (PKH)',
                'nominal' => 500000,
                'deskripsi' => 'bantuan sosial tunai bersyarat dari pemerintah Indonesia yang dikelola oleh Kementerian Sosial (Kemensos) untuk keluarga miskin dan rentan',
            ],
            [
                'nama_bantuan' => 'Bantuan Pangan Desa',
                'nominal' => 200000,
                'deskripsi' => 'Bantuan pangan bagi keluarga penerima manfaat (data uji).',
            ],
            [
                'nama_bantuan' => 'Bantuan Pendidikan Desa',
                'nominal' => 250000,
                'deskripsi' => 'Bantuan perlengkapan pendidikan untuk anak sekolah (data uji).',
            ],
        ];
        $jenisBantuanIds = [];

        foreach ($jenisBantuan as $bantuan) {
            DB::table('jenis_bantuan')->updateOrInsert(
                ['nama_bantuan' => $bantuan['nama_bantuan']],
                [
                    'nominal' => $bantuan['nominal'],
                    'deskripsi' => $bantuan['deskripsi'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $jenisBantuanIds[] = DB::table('jenis_bantuan')
                ->where('nama_bantuan', $bantuan['nama_bantuan'])
                ->value('id');
        }

        DB::table('periode')->updateOrInsert(
            ['nama_periode' => 'Periode November 2026'],
            [
                'tgl_mulai' => '2026-11-01',
                'tgl_selesai' => '2026-11-30',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        $periodeId = DB::table('periode')->where('nama_periode', 'Periode November 2026')->value('id');

        // 4. Penerima (NIK/KK di bawah ini hanya data contoh)
        $penerima = [
            ['3200000000000001', 'Siti Aminah',     'Dusun 1 RT 01 RW 01', '1985-03-12', 'menunggu',  'terdaftar'],
            ['3200000000000002', 'Budi Santoso',    'Dusun 1 RT 02 RW 01', '1979-07-25', 'menunggu',  'terdaftar'],
            ['3200000000000003', 'Ratna Wulandari', 'Dusun 2 RT 01 RW 01', '1990-11-02', 'menunggu',  'terdaftar'],
            ['3200000000000004', 'Agus Prasetyo',   'Dusun 2 RT 03 RW 01', '1972-01-30', 'menunggu',  'terdaftar'],
            ['3200000000000005', 'Dewi Lestari',    'Dusun 3 RT 01 RW 01', '1988-09-17', 'disetujui', 'diverifikasi'],
            ['3200000000000006', 'Hendra Gunawan',  'Dusun 3 RT 02 RW 01', '1969-05-08', 'disetujui', 'dijadwalkan'],
        ];

        foreach ($penerima as $i => [$nik, $nama, $alamat, $lahir, $statusData, $statusSalur]) {
            $disetujui = $statusData === 'disetujui';

            DB::table('penerima')->updateOrInsert(
                ['nik' => $nik],
                [
                    'no_kk' => '3200000000009' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'nama_lengkap' => $nama,
                    'alamat' => $alamat,
                    'tanggal_lahir' => $lahir,
                    'status_data' => $statusData,
                    'tgl_disetujui' => $disetujui ? $now : null,
                    'id_wilayah' => $wilayahId,
                    'dibuat_oleh' => $petugasId,
                    'disetujui_oleh' => $disetujui ? $kadesId : null,
                ]
            );

            $penerimaId = DB::table('penerima')->where('nik', $nik)->value('id');

            // 5. Penyaluran untuk tiap penerima
            DB::table('penyaluran')->updateOrInsert(
                ['id_penerima' => $penerimaId, 'id_periode' => $periodeId],
                [
                    'id_bantuan' => $jenisBantuanIds[$i % count($jenisBantuanIds)],
                    'id_pengguna' => $petugasId,
                    'status_penyaluran' => $statusSalur,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}