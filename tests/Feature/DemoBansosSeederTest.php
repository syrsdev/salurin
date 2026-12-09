<?php

use Database\Seeders\DemoBansosSeeder;
use Illuminate\Support\Facades\DB;

it('seeds multiple assistance types and recipients without duplicates', function () {
    $seeder = app(DemoBansosSeeder::class);

    $seeder->run();
    $seeder->run();

    expect(DB::table('jenis_bantuan')
        ->whereIn('nama_bantuan', [
            'Bantuan Langsung Tunai Desa',
            'Bantuan Pangan Desa',
            'Bantuan Pendidikan Desa',
        ])
        ->count())->toBe(3);

    expect(DB::table('penerima')
        ->whereIn('nik', [
            '3200000000000001',
            '3200000000000002',
            '3200000000000003',
            '3200000000000004',
            '3200000000000005',
            '3200000000000006',
        ])
        ->count())->toBe(6);

    $recipientIds = DB::table('penerima')
        ->whereIn('nik', [
            '3200000000000001',
            '3200000000000002',
            '3200000000000003',
            '3200000000000004',
            '3200000000000005',
            '3200000000000006',
        ])
        ->pluck('id');

    expect(DB::table('penyaluran')
        ->whereIn('id_penerima', $recipientIds)
        ->distinct()
        ->count('id_bantuan'))->toBe(6);

    expect(DB::table('penyaluran')
        ->whereIn('id_penerima', $recipientIds)
        ->count())->toBe(12);
});

it('distributes demo payouts across every region assistance and period combination', function () {
    app(DemoBansosSeeder::class)->run();

    $wilayahIds = DB::table('wilayah')->pluck('id');
    $periodeIds = DB::table('periode')->pluck('id');
    $bantuanIds = DB::table('jenis_bantuan')->pluck('id');
    $novemberPeriodeId = DB::table('periode')
        ->where('nama_periode', 'Periode November 2026')
        ->value('id');

    expect(DB::table('penyaluran')
        ->where('id_periode', $novemberPeriodeId)
        ->where('status_penyaluran', '!=', 'cair')
        ->count())->toBe(0);

    foreach ($wilayahIds as $wilayahId) {
        $statusCount = DB::table('penyaluran as ps')
            ->join('penerima as p', 'p.id', '=', 'ps.id_penerima')
            ->where('p.id_wilayah', $wilayahId)
            ->distinct()
            ->count('ps.status_penyaluran');

        expect($statusCount)->toBe(4);

        foreach ($periodeIds as $periodeId) {
            foreach ($bantuanIds as $bantuanId) {
                $count = DB::table('penyaluran as ps')
                    ->join('penerima as p', 'p.id', '=', 'ps.id_penerima')
                    ->where('p.id_wilayah', $wilayahId)
                    ->where('p.status_data', 'disetujui')
                    ->where('ps.id_periode', $periodeId)
                    ->where('ps.id_bantuan', $bantuanId)
                    ->count();

                expect($count)->toBe(1);
            }
        }
    }

    expect(DB::table('penyaluran')
        ->where('status_penyaluran', 'dijadwalkan')
        ->whereNull('tgl_penyaluran')
        ->count())->toBe(0);
});

it('runs the demo seeder through the standard database seeder', function () {
    $this->artisan('db:seed')->assertSuccessful();

    $this->assertDatabaseHas('users', [
        'email' => 'kades@sukamaju.test',
        'role' => 'kepala_desa',
    ]);
    $this->assertDatabaseHas('penerima', [
        'nik' => '3200000000000001',
        'nama_lengkap' => 'Siti Aminah',
    ]);
});

it('seeds a large idempotent set of global and regional FAQs', function () {
    $this->artisan('db:seed')->assertSuccessful();

    $wilayahId = DB::table('wilayah')
        ->where('kelurahan_desa', 'Jemur Wonosari')
        ->value('id');
    $canonicalFaqId = DB::table('faqs')
        ->where('id_wilayah', $wilayahId)
        ->where('pertanyaan', 'Bagaimana cara melihat jadwal penyaluran bantuan di Jemur Wonosari?')
        ->value('id');

    expect(DB::table('faqs')->count())->toBe(82);

    $this->assertDatabaseHas('faqs', [
        'id_wilayah' => $wilayahId,
        'merged_into_id' => $canonicalFaqId,
        'pertanyaan' => 'Kapan bantuan disalurkan di Jemur Wonosari?',
        'status' => 'published',
    ]);

    $this->assertDatabaseHas('faqs', [
        'id_wilayah' => $wilayahId,
        'pertanyaan' => 'Apakah ada informasi terbaru tentang perubahan jadwal bantuan di Jemur Wonosari?',
        'jawaban' => null,
        'status' => 'menunggu_tanggapan',
    ]);

    $this->artisan('db:seed')->assertSuccessful();

    expect(DB::table('faqs')->count())->toBe(82);
});
