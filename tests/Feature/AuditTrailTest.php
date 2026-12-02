<?php

use App\Models\AuditTrail;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * @return array{user: User, wilayahId: int}
 */
function createAuditTrailUser(string $role, ?int $wilayahId = null): array
{
    if ($wilayahId === null) {
        $wilayahId = DB::table('wilayah')->insertGetId([
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Bandung',
            'kecamatan' => 'Coblong',
            'kelurahan_desa' => 'Dago',
        ]);
    }

    $userId = DB::table('users')->insertGetId([
        'name' => ucfirst(str_replace('_', ' ', $role)).' Uji',
        'email' => "audit-{$role}-{$wilayahId}@example.com",
        'password' => 'password',
        'role' => $role,
        'id_wilayah' => $wilayahId,
    ]);

    return [
        'user' => User::query()->findOrFail($userId),
        'wilayahId' => $wilayahId,
    ];
}

it('shows public complaint submissions only to the assigned village head', function () {
    $localKepalaDesa = createAuditTrailUser('kepala_desa');
    $otherKepalaDesa = createAuditTrailUser('kepala_desa');

    $this->post(route('pengaduan.store'), [
        'id_wilayah' => $localKepalaDesa['wilayahId'],
        'kategori' => 'belum_cair',
        'isi_pengaduan' => 'Bantuan saya belum cair sampai saat ini.',
    ])->assertRedirect();

    $pengaduan = Pengaduan::query()->firstOrFail();
    $kodeTiket = $pengaduan->kode_tiket;
    $audit = AuditTrail::query()->where('nama_tabel', 'pengaduan')->firstOrFail();

    expect($audit->id_pengguna)->toBeNull()
        ->and($audit->data_baru['id_wilayah'])->toBe($localKepalaDesa['wilayahId']);

    $pengaduan->delete();

    $this->actingAs($localKepalaDesa['user'])
        ->get(route('audit-trail.index'))
        ->assertOk()
        ->assertSee('Menampilkan 1')
        ->assertSee('Pelapor publik');

    $this->actingAs($otherKepalaDesa['user'])
        ->get(route('audit-trail.index'))
        ->assertOk()
        ->assertSee('Belum ada riwayat perubahan');

    $this->get(route('audit-trail.show', $audit))
        ->assertNotFound();

    $this->actingAs($localKepalaDesa['user'])
        ->get(route('audit-trail.show', $audit))
        ->assertOk()
        ->assertSee('Pelapor publik')
        ->assertSee($kodeTiket)
        ->assertSee('Bantuan saya belum cair sampai saat ini.');
});

it('records petugas replies and complaint status changes in the village audit trail', function () {
    $petugas = createAuditTrailUser('petugas');
    $kepalaDesa = createAuditTrailUser('kepala_desa', $petugas['wilayahId']);
    $pengaduan = Pengaduan::create([
        'kode_tiket' => 'ADU-2612-001',
        'id_wilayah' => $petugas['wilayahId'],
        'kategori' => 'belum_cair',
        'isi_pengaduan' => 'Bantuan belum diterima sejak bulan lalu.',
        'status_pengaduan' => 'baru',
    ]);

    $this->actingAs($petugas['user'])
        ->post(route('dashboard.pengaduan.tanggapan', $pengaduan), [
            'isi_tanggapan' => 'Pengaduan sedang kami tindak lanjuti.',
            'status_pengaduan' => 'diproses',
        ])
        ->assertRedirect(route('dashboard.pengaduan.show', $pengaduan));

    $tanggapanAudit = AuditTrail::query()
        ->where('nama_tabel', 'tanggapan')
        ->firstOrFail();
    $pengaduanAudit = AuditTrail::query()
        ->where('nama_tabel', 'pengaduan')
        ->where('aksi', 'update')
        ->firstOrFail();

    expect($tanggapanAudit->data_baru['id_wilayah'])->toBe($petugas['wilayahId'])
        ->and($tanggapanAudit->data_baru['isi_tanggapan'])->toBe('Pengaduan sedang kami tindak lanjuti.')
        ->and($pengaduanAudit->data_lama['status_pengaduan'])->toBe('baru')
        ->and($pengaduanAudit->data_baru['status_pengaduan'])->toBe('diproses');

    $this->actingAs($kepalaDesa['user'])
        ->get(route('audit-trail.index'))
        ->assertOk()
        ->assertSee('Tanggapan Pengaduan')
        ->assertSee('Pengaduan');

    $this->get(route('audit-trail.show', $tanggapanAudit))
        ->assertOk()
        ->assertSee('Pengaduan sedang kami tindak lanjuti.');
});

it('offers PDF and Excel report exports from the audit trail page', function () {
    $kepalaDesa = createAuditTrailUser('kepala_desa');
    DB::table('periode')->insert([
        'nama_periode' => 'Bantuan Tahun 2026',
        'tgl_mulai' => '2026-01-01',
        'tgl_selesai' => '2026-12-31',
    ]);

    $this->actingAs($kepalaDesa['user'])
        ->get(route('audit-trail.index'))
        ->assertOk()
        ->assertSee('Ekspor Laporan Penyaluran')
        ->assertSee('Bantuan Tahun 2026')
        ->assertSee(route('laporan-penyaluran.pdf'))
        ->assertSee(route('laporan-penyaluran.excel'))
        ->assertSee('Unduh Laporan PDF')
        ->assertSee('Unduh Laporan Excel');
});
