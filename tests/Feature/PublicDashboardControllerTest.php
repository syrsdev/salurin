<?php

use Database\Seeders\DemoBansosSeeder;
use Illuminate\Support\Facades\DB;

it('shows region results when no period filter is selected', function () {
    $wilayahId = DB::table('wilayah')->insertGetId([
        'provinsi' => 'Jawa Barat',
        'kabupaten_kota' => 'Bandung',
        'kecamatan' => 'Coblong',
        'kelurahan_desa' => 'Dago',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $userId = DB::table('users')->insertGetId([
        'id_wilayah' => $wilayahId,
        'name' => 'Petugas Uji',
        'email' => 'petugas-public-dashboard@example.test',
        'password' => 'password',
        'role' => 'petugas',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $recipientId = DB::table('penerima')->insertGetId([
        'nik' => '1234567890123456',
        'nama_lengkap' => 'Penerima Filter',
        'status_data' => 'disetujui',
        'id_wilayah' => $wilayahId,
        'dibuat_oleh' => $userId,
    ]);
    $assistanceId = DB::table('jenis_bantuan')->insertGetId([
        'nama_bantuan' => 'Bantuan Filter',
        'nominal' => 100000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $olderPeriodId = DB::table('periode')->insertGetId([
        'nama_periode' => 'Periode Lama',
        'tgl_mulai' => '2026-01-01',
        'tgl_selesai' => '2026-01-31',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('periode')->insert([
        'nama_periode' => 'Periode Terbaru',
        'tgl_mulai' => '2026-12-01',
        'tgl_selesai' => '2026-12-31',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('penyaluran')->insert([
        'id_penerima' => $recipientId,
        'id_bantuan' => $assistanceId,
        'id_periode' => $olderPeriodId,
        'id_pengguna' => $userId,
        'status_penyaluran' => 'cair',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->get(route('transparansi', [
        'wilayah' => $wilayahId,
        'bantuan' => '',
        'periode' => '',
    ]));

    $response->assertOk()
        ->assertViewHas('penerima', fn ($penerima): bool => $penerima->total() === 1
            && $penerima->getCollection()->contains('nama_lengkap', 'Penerima Filter'))
        ->assertViewHas('filters', fn (array $filters): bool => $filters['periode'] === '');
});

it('returns matching recipients for a region assistance and period combination', function () {
    app(DemoBansosSeeder::class)->run();

    $wilayahId = DB::table('wilayah')->where('kelurahan_desa', 'Siwalankerto')->value('id');
    $bantuanId = DB::table('jenis_bantuan')
        ->where('nama_bantuan', 'Bantuan Langsung Tunai Desa')
        ->value('id');
    $periodeId = DB::table('periode')
        ->where('nama_periode', 'Periode Desember 2026')
        ->value('id');

    $response = $this->get(route('transparansi', [
        'wilayah' => $wilayahId,
        'bantuan' => $bantuanId,
        'periode' => $periodeId,
    ]));

    $response->assertOk()
        ->assertViewHas('penerima', fn ($penerima): bool => $penerima->total() === 1);
});
