<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Data demo operasional Salurin.
 *
 * Menyiapkan 10 wilayah, 10 akun Petugas, 10 akun Kepala Desa,
 * 1 akun Admin, 6 jenis bantuan, 3 periode, 200 penerima (20 per wilayah),
 * penyaluran untuk penerima yang disetujui, dan 5 pengaduan.
 *
 * Aman dijalankan berulang kali untuk data demo yang dikelola seeder.
 * Jalankan: php artisan db:seed --class=DemoBansosSeeder
 */
class DemoBansosSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $password = Hash::make('password');

            // 1. Sepuluh wilayah demo.
            $wilayahData = [
                ['kelurahan_desa' => 'Siwalankerto', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Surabaya', 'kecamatan' => 'Wonocolo'],
                ['kelurahan_desa' => 'Wonokromo', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Surabaya', 'kecamatan' => 'Wonokromo'],
                ['kelurahan_desa' => 'Ketintang', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Surabaya', 'kecamatan' => 'Gayungan'],
                ['kelurahan_desa' => 'Jemur Wonosari', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Surabaya', 'kecamatan' => 'Wonocolo'],
                ['kelurahan_desa' => 'Darmo', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Surabaya', 'kecamatan' => 'Wonokromo'],
                ['kelurahan_desa' => 'Rungkut Menanggal', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Surabaya', 'kecamatan' => 'Gunung Anyar'],
                ['kelurahan_desa' => 'Medokan Ayu', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Surabaya', 'kecamatan' => 'Rungkut'],
                ['kelurahan_desa' => 'Songgokerto', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Batu', 'kecamatan' => 'Batu'],
                ['kelurahan_desa' => 'Sisir', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Batu', 'kecamatan' => 'Batu'],
                ['kelurahan_desa' => 'Temas', 'provinsi' => 'Jawa Timur', 'kabupaten_kota' => 'Kota Batu', 'kecamatan' => 'Batu'],
            ];

            $wilayahIds = [];
            foreach ($wilayahData as $index => $wilayah) {
                DB::table('wilayah')->updateOrInsert(
                    ['kelurahan_desa' => $wilayah['kelurahan_desa']],
                    [
                        'provinsi' => $wilayah['provinsi'],
                        'kabupaten_kota' => $wilayah['kabupaten_kota'],
                        'kecamatan' => $wilayah['kecamatan'],
                        'rw' => '0'.(($index % 5) + 1),
                        'rt' => '0'.(($index % 3) + 1),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );

                $wilayahIds[$index + 1] = (int) DB::table('wilayah')
                    ->where('kelurahan_desa', $wilayah['kelurahan_desa'])
                    ->value('id');
            }

            // 2. Sepuluh pasangan akun Petugas dan Kepala Desa, satu pasangan per wilayah.
            $namaPetugas = ['Anis', 'Rudi', 'Dina', 'Bayu', 'Sinta', 'Rizky', 'Maya', 'Fajar', 'Nadia', 'Andi'];
            $namaKades = ['Solikin', 'Wawan', 'Sutrisno', 'Haryanto', 'Bambang', 'Slamet', 'Joko', 'Agus', 'Dedi', 'Rahmat'];
            $petugasIds = [];
            $kadesIds = [];

            foreach ($wilayahIds as $nomor => $wilayahId) {
                $petugasEmail = $nomor === 1 ? 'petugas@gmail.com' : "petugas{$nomor}@gmail.com";
                $kadesEmail = $nomor === 1 ? 'kades@gmail.com' : "kades{$nomor}@gmail.com";

                $petugasValues = [
                    'name' => 'Petugas '.$namaPetugas[$nomor - 1],
                    'password' => $password,
                    'role' => 'petugas',
                    'id_wilayah' => $wilayahId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $kadesValues = [
                    'name' => 'Kepala Desa '.$namaKades[$nomor - 1],
                    'password' => $password,
                    'role' => 'kepala_desa',
                    'id_wilayah' => $wilayahId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // Mendukung project yang memiliki kolom aktif dan yang belum memilikinya.
                if (Schema::hasColumn('users', 'aktif')) {
                    $petugasValues['aktif'] = 1;
                    $kadesValues['aktif'] = 1;
                }

                DB::table('users')->updateOrInsert(['email' => $petugasEmail], $petugasValues);
                DB::table('users')->updateOrInsert(['email' => $kadesEmail], $kadesValues);

                $petugasIds[$nomor] = (int) DB::table('users')->where('email', $petugasEmail)->value('id');
                $kadesIds[$nomor] = (int) DB::table('users')->where('email', $kadesEmail)->value('id');
            }

            // Akun Admin untuk demo Dashboard Admin.
            $adminValues = [
                'name' => 'Admin Salurin',
                'password' => $password,
                'role' => 'admin',
                'id_wilayah' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('users', 'aktif')) {
                $adminValues['aktif'] = 1;
            }
            DB::table('users')->updateOrInsert(['email' => 'admin@gmail.com'], $adminValues);

            // 3. Enam jenis bantuan.
            $jenisBantuan = [
                ['nama_bantuan' => 'Bantuan Langsung Tunai Desa', 'nominal' => 300000, 'deskripsi' => 'Bantuan tunai untuk keluarga penerima manfaat (data demo).'],
                ['nama_bantuan' => 'Program Keluarga Harapan (PKH)', 'nominal' => 500000, 'deskripsi' => 'Bantuan sosial bersyarat untuk keluarga penerima manfaat (data demo).'],
                ['nama_bantuan' => 'Bantuan Pangan Desa', 'nominal' => 200000, 'deskripsi' => 'Bantuan kebutuhan pangan keluarga (data demo).'],
                ['nama_bantuan' => 'Bantuan Pendidikan Desa', 'nominal' => 250000, 'deskripsi' => 'Bantuan perlengkapan dan kebutuhan pendidikan (data demo).'],
                ['nama_bantuan' => 'Bantuan Lansia', 'nominal' => 350000, 'deskripsi' => 'Bantuan untuk warga lanjut usia (data demo).'],
                ['nama_bantuan' => 'Bantuan Kesehatan', 'nominal' => 400000, 'deskripsi' => 'Bantuan kebutuhan kesehatan keluarga (data demo).'],
            ];
            $bantuanIds = [];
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
                $bantuanIds[] = (int) DB::table('jenis_bantuan')
                    ->where('nama_bantuan', $bantuan['nama_bantuan'])->value('id');
            }

            // 4. Tiga periode bantuan.
            $periodeData = [
                ['nama_periode' => 'Periode November 2026', 'tgl_mulai' => '2026-11-01', 'tgl_selesai' => '2026-11-30'],
                ['nama_periode' => 'Periode Desember 2026', 'tgl_mulai' => '2026-12-01', 'tgl_selesai' => '2026-12-31'],
                ['nama_periode' => 'Periode Januari 2027', 'tgl_mulai' => '2027-01-01', 'tgl_selesai' => '2027-01-31'],
            ];
            $periodeIds = [];
            foreach ($periodeData as $periode) {
                DB::table('periode')->updateOrInsert(
                    ['nama_periode' => $periode['nama_periode']],
                    [
                        'tgl_mulai' => $periode['tgl_mulai'],
                        'tgl_selesai' => $periode['tgl_selesai'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
                $periodeIds[] = (int) DB::table('periode')
                    ->where('nama_periode', $periode['nama_periode'])->value('id');
            }

            // 5. Dua ratus penerima, dua puluh orang di setiap wilayah.
            // Kombinasi nama dibuat berbeda antarwilayah untuk memudahkan demo.
            $namaDepan = [
                'Siti', 'Budi', 'Ratna', 'Agus', 'Dewi',
                'Hendra', 'Nurhayati', 'Eko', 'Lina', 'Dedi',
                'Rina', 'Fajar', 'Sri', 'Yusuf', 'Mila',
                'Tono', 'Nani', 'Rudi', 'Fitri', 'Arif',
            ];
            $namaBelakang = [
                'Aminah', 'Santoso', 'Wulandari', 'Prasetyo', 'Lestari',
                'Gunawan', 'Marlina', 'Saputra', 'Kurniawan', 'Anggraini',
                'Maulana', 'Wahyuni', 'Setiawan', 'Puspita', 'Wijaya',
                'Suryani', 'Hartono', 'Handayani', 'Rahman', 'Permata',
            ];
            $alamat = ['Dusun Utara RT 01 RW 01', 'Dusun Selatan RT 02 RW 01', 'Kampung Tengah RT 03 RW 02', 'Jalan Melati RT 01 RW 03', 'Jalan Mawar RT 02 RW 03'];
            $statusPolaPeriode = [
                ['cair', 'cair', 'cair', 'cair', 'cair', 'cair', 'cair', 'cair', 'cair', 'cair', 'cair', 'cair'],
                ['terdaftar', 'terdaftar', 'terdaftar', 'diverifikasi', 'diverifikasi', 'diverifikasi', 'dijadwalkan', 'dijadwalkan', 'dijadwalkan', 'cair', 'cair', 'cair'],
                ['terdaftar', 'terdaftar', 'terdaftar', 'terdaftar', 'terdaftar', 'terdaftar', 'diverifikasi', 'diverifikasi', 'diverifikasi', 'diverifikasi', 'dijadwalkan', 'dijadwalkan'],
            ];
            // Setiap wilayah memiliki 12 penerima disetujui, 4 menunggu,
            // dan 4 ditolak. Urutan status digeser antarwilayah agar demo bervariasi.
            $statusPola = [
                'disetujui', 'disetujui', 'disetujui', 'disetujui',
                'disetujui', 'disetujui', 'disetujui', 'disetujui',
                'disetujui', 'disetujui', 'disetujui', 'disetujui',
                'menunggu', 'menunggu', 'menunggu', 'menunggu',
                'ditolak', 'ditolak', 'ditolak', 'ditolak',
            ];
            $penerimaIds = [];
            $penyaluranIds = [];
            $urutanPenerima = 0;

            foreach ($wilayahIds as $nomorWilayah => $wilayahId) {
                $wilayahPenerimaIds = [];
                $penerimaDisetujuiIds = [];
                $penerimaDisetujuiNumbers = [];

                for ($index = 0; $index < 20; $index++) {
                    $urutanPenerima++;
                    $nama = $namaDepan[$index].' '.
                        $namaBelakang[($index + (($nomorWilayah - 1) * 2)) % count($namaBelakang)];
                    $nik = $urutanPenerima <= 6
                        ? '320000000000000'.$urutanPenerima
                        : '3578'.str_pad((string) ($urutanPenerima - 6), 12, '0', STR_PAD_LEFT);
                    $noKk = '3578'.str_pad((string) (900000000 + $urutanPenerima), 12, '0', STR_PAD_LEFT);
                    $statusIndex = ($index + (($nomorWilayah - 1) * 2)) % count($statusPola);
                    $statusData = $statusPola[$statusIndex];
                    $disetujui = $statusData === 'disetujui';
                    $penerimaValues = [
                        'no_kk' => $noKk,
                        'nama_lengkap' => $nama,
                        'alamat' => $alamat[$index % count($alamat)],
                        'tanggal_lahir' => sprintf('%04d-%02d-%02d', 1958 + (($urutanPenerima * 3) % 40), (($urutanPenerima - 1) % 12) + 1, (($urutanPenerima - 1) % 27) + 1),
                        'status_data' => $statusData,
                        'tgl_disetujui' => $disetujui ? $now : null,
                        'id_wilayah' => $wilayahId,
                        'dibuat_oleh' => $petugasIds[$nomorWilayah],
                        'disetujui_oleh' => $disetujui ? $kadesIds[$nomorWilayah] : null,
                    ];
                    if (Schema::hasColumn('penerima', 'alasan_penolakan')) {
                        $penerimaValues['alasan_penolakan'] = $statusData === 'ditolak'
                            ? 'Dokumen pendukung belum lengkap. Silakan periksa dan lengkapi data.'
                            : null;
                    }

                    DB::table('penerima')->updateOrInsert(['nik' => $nik], $penerimaValues);
                    $penerimaId = (int) DB::table('penerima')->where('nik', $nik)->value('id');
                    $penerimaIds[$urutanPenerima] = $penerimaId;
                    $wilayahPenerimaIds[] = $penerimaId;

                    if ($disetujui) {
                        $penerimaDisetujuiIds[] = $penerimaId;
                        $penerimaDisetujuiNumbers[] = $urutanPenerima;
                    }
                }

                $catatanPenyaluran = 'Data penyaluran demo wilayah '.$nomorWilayah;
                DB::table('penyaluran')
                    ->whereIn('id_penerima', $wilayahPenerimaIds)
                    ->where('catatan', $catatanPenyaluran)
                    ->delete();

                foreach ($bantuanIds as $bantuanIndex => $bantuanId) {
                    foreach ($periodeIds as $periodeIndex => $periodeId) {
                        $recipientIndex = match ($periodeIndex) {
                            0 => $bantuanIndex,
                            1 => $bantuanIndex + count($bantuanIds),
                            2 => ($bantuanIndex + 1) % count($bantuanIds),
                        };
                        $penerimaId = $penerimaDisetujuiIds[$recipientIndex];
                        $nomorPenerima = $penerimaDisetujuiNumbers[$recipientIndex];
                        $statusIndex = ($nomorWilayah * 7 + $bantuanIndex * 5 + $periodeIndex * 3) % 12;
                        $statusPenyaluran = $statusPolaPeriode[$periodeIndex][$statusIndex];

                        DB::table('penyaluran')->updateOrInsert(
                            [
                                'id_penerima' => $penerimaId,
                                'id_bantuan' => $bantuanId,
                                'id_periode' => $periodeId,
                                'catatan' => $catatanPenyaluran,
                            ],
                            [
                                'id_pengguna' => $petugasIds[$nomorWilayah],
                                'status_penyaluran' => $statusPenyaluran,
                                'tgl_penyaluran' => match ($statusPenyaluran) {
                                    'dijadwalkan' => $periodeData[$periodeIndex]['tgl_mulai'],
                                    'cair' => $now->toDateString(),
                                    default => null,
                                },
                                'catatan' => $catatanPenyaluran,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]
                        );
                        $penyaluranIds[$nomorPenerima] = (int) DB::table('penyaluran')
                            ->where('id_penerima', $penerimaId)
                            ->where('id_bantuan', $bantuanId)
                            ->where('id_periode', $periodeId)
                            ->where('catatan', $catatanPenyaluran)
                            ->value('id');
                    }
                }
            }

            // 6. Lima pengaduan demo, dihubungkan dengan penerima dan wilayah yang sesuai.
            $pengaduanData = [
                [1, 'belum_cair', 'Bantuan untuk keluarga kami belum diterima, mohon informasi jadwal penyaluran.', 'baru'],
                [7, 'data_salah', 'Ada kesalahan penulisan data alamat pada daftar penerima bantuan.', 'diproses'],
                [13, 'salah_sasaran', 'Saya ingin meminta peninjauan kembali terhadap data penerima bantuan di lingkungan kami.', 'eskalasi'],
                [19, 'lainnya', 'Mohon informasi mengenai persyaratan untuk program bantuan pendidikan.', 'selesai'],
                [25, 'belum_cair', 'Status bantuan sudah disetujui tetapi dana belum diterima.', 'baru'],
            ];

            foreach ($pengaduanData as $index => [$nomorPenerima, $kategori, $isi, $status]) {
                $penerimaId = $penerimaIds[$nomorPenerima];
                $wilayahId = (int) DB::table('penerima')->where('id', $penerimaId)->value('id_wilayah');
                $nomorWilayah = array_search($wilayahId, $wilayahIds, true);
                $nomorWilayah = $nomorWilayah === false ? 1 : (int) $nomorWilayah;
                $ticket = sprintf('DEMO-%s-%03d', now()->format('ym'), $index + 1);
                $pengaduanValues = [
                    'id_penerima' => $penerimaId,
                    'id_penyaluran' => $penyaluranIds[$nomorPenerima] ?? null,
                    'ditangani_oleh' => in_array($status, ['diproses', 'selesai'], true) ? $petugasIds[$nomorWilayah] : null,
                    'id_wilayah' => $wilayahId,
                    'kategori' => $kategori,
                    'isi_pengaduan' => $isi,
                    'status_pengaduan' => $status,
                    'tgl_pengaduan' => $now->copy()->subDays(5 - $index),
                    'tgl_tanggapan' => in_array($status, ['diproses', 'selesai'], true) ? $now->copy()->subDays(2) : null,
                    'updated_at' => $now,
                ];
                DB::table('pengaduan')->updateOrInsert(['kode_tiket' => $ticket], $pengaduanValues + ['created_at' => $now]);

                if (in_array($status, ['diproses', 'selesai'], true)) {
                    $pengaduanId = (int) DB::table('pengaduan')->where('kode_tiket', $ticket)->value('id');
                    $isiTanggapan = $status === 'selesai'
                        ? 'Pengaduan telah ditindaklanjuti oleh petugas wilayah. Terima kasih atas informasinya.'
                        : 'Pengaduan telah diterima dan sedang diperiksa oleh petugas wilayah.';
                    DB::table('tanggapan')->updateOrInsert(
                        ['id_pengaduan' => $pengaduanId, 'isi_tanggapan' => $isiTanggapan],
                        [
                            'id_pengguna' => $petugasIds[$nomorWilayah],
                            'waktu' => $now->copy()->subDays(2),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        });
    }
}
