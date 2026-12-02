<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        Faq::query()->firstOrCreate(
            [
                'id_wilayah' => null,
                'pertanyaan' => 'Bagaimana cara melihat status bantuan?',
            ],
            [
                'jawaban' => 'Buka menu Cek Status Bantuan, lalu masukkan NIK dan tanggal lahir sesuai data saat pendaftaran.',
                'sumber' => 'admin',
                'status' => 'published',
                'diterbitkan_pada' => now(),
            ]
        );

        Faq::query()->firstOrCreate(
            [
                'id_wilayah' => null,
                'pertanyaan' => 'Bagaimana cara mengirim pertanyaan tentang bantuan?',
            ],
            [
                'jawaban' => 'Kirim pertanyaan melalui formulir di halaman FAQ dan pilih desa/kelurahan. Petugas wilayah akan menyiapkan jawaban untuk ditinjau Admin sebelum ditampilkan.',
                'sumber' => 'admin',
                'status' => 'published',
                'diterbitkan_pada' => now(),
            ]
        );
    }
}
