<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * @return array<string, mixed>
 */
function adminWilayahPayload(array $overrides = []): array
{
    return array_merge([
        'provinsi' => 'Jawa Barat',
        'kabupaten_kota' => 'Bandung',
        'kecamatan' => 'Coblong',
        'kelurahan_desa' => 'Dago',
        'rw' => '01',
        'rt' => '02',
    ], $overrides);
}

function createWilayahAdminUser(string $role = 'admin', ?int $wilayahId = null): User
{
    $userId = DB::table('users')->insertGetId([
        'id_wilayah' => $wilayahId,
        'name' => ucfirst(str_replace('_', ' ', $role)),
        'email' => 'wilayah-'.$role.'@example.test',
        'password' => 'password',
        'role' => $role,
        'aktif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return User::query()->findOrFail($userId);
}

function createWilayahRecord(array $attributes = []): int
{
    return DB::table('wilayah')->insertGetId(array_merge(
        adminWilayahPayload(),
        ['created_at' => now(), 'updated_at' => now()],
        $attributes,
    ));
}

function createWilayahReference(string $table, int $wilayahId, int $adminId): void
{
    $timestamps = ['created_at' => now(), 'updated_at' => now()];

    match ($table) {
        'users' => createWilayahAdminUser('petugas', $wilayahId),
        'penerima' => DB::table('penerima')->insert([
            'nik' => '3200000000000001',
            'nama_lengkap' => 'Penerima Uji',
            'status_data' => 'menunggu',
            'id_wilayah' => $wilayahId,
            'dibuat_oleh' => $adminId,
        ]),
        'faqs' => DB::table('faqs')->insert(array_merge([
            'id_wilayah' => $wilayahId,
            'pertanyaan' => 'Bagaimana layanan wilayah ini?',
            'sumber' => 'admin',
            'status' => 'published',
        ], $timestamps)),
        'pengaduan' => DB::table('pengaduan')->insert(array_merge([
            'kode_tiket' => 'WIL-TEST-001',
            'id_wilayah' => $wilayahId,
            'kategori' => 'umum',
            'isi_pengaduan' => 'Pengaduan uji.',
            'status_pengaduan' => 'baru',
            'tgl_pengaduan' => now(),
        ], $timestamps)),
    };
}

it('shows region management to admins', function () {
    $admin = createWilayahAdminUser();
    createWilayahRecord();

    $this->actingAs($admin)
        ->get(route('wilayah.index'))
        ->assertOk()
        ->assertSee('Kelola Wilayah')
        ->assertSee('Dago')
        ->assertSee(route('wilayah.create'));

    expect(view('components.dashboard.sidebar')->render())
        ->toContain(route('wilayah.index'));

    $this->get(route('wilayah.create'))
        ->assertOk()
        ->assertSee('Tambah Wilayah');
});

it('lets admins create and update regions', function () {
    $admin = createWilayahAdminUser();
    $newWilayah = adminWilayahPayload([
        'provinsi' => 'Jawa Timur',
        'kabupaten_kota' => 'Surabaya',
        'kecamatan' => 'Wonocolo',
        'kelurahan_desa' => 'Siwalankerto',
        'rw' => '03',
        'rt' => '04',
    ]);

    $this->actingAs($admin)
        ->post(route('wilayah.store'), array_merge($newWilayah, [
            'id' => 999,
            'created_at' => '2000-01-01 00:00:00',
        ]))
        ->assertRedirect(route('wilayah.index'))
        ->assertSessionHas('success', 'Wilayah berhasil ditambahkan.');

    $wilayahId = (int) DB::table('wilayah')
        ->where('kelurahan_desa', 'Siwalankerto')
        ->value('id');

    $this->assertDatabaseHas('wilayah', $newWilayah);
    $this->assertDatabaseMissing('wilayah', ['id' => 999]);

    $this->get(route('wilayah.edit', $wilayahId))
        ->assertOk()
        ->assertSee('Edit Wilayah')
        ->assertSee('Siwalankerto');

    $updatedWilayah = array_merge($newWilayah, [
        'kelurahan_desa' => 'Bendul Merisi',
        'rw' => '05',
        'rt' => '06',
    ]);

    $this->put(route('wilayah.update', $wilayahId), $updatedWilayah)
        ->assertRedirect(route('wilayah.index'))
        ->assertSessionHas('success', 'Wilayah berhasil diperbarui.');

    $this->assertDatabaseHas('wilayah', array_merge(
        ['id' => $wilayahId],
        $updatedWilayah,
    ));
});

it('lets admins delete an unused region', function () {
    $admin = createWilayahAdminUser();
    $wilayahId = createWilayahRecord();

    $this->actingAs($admin)
        ->delete(route('wilayah.destroy', $wilayahId))
        ->assertRedirect(route('wilayah.index'))
        ->assertSessionHas('success', 'Wilayah berhasil dihapus.');

    $this->assertDatabaseMissing('wilayah', ['id' => $wilayahId]);
});

it('rejects empty region details', function () {
    $admin = createWilayahAdminUser();

    $this->actingAs($admin)
        ->from(route('wilayah.create'))
        ->post(route('wilayah.store'), [])
        ->assertSessionHasErrors([
            'provinsi' => 'Provinsi wajib diisi.',
            'kabupaten_kota' => 'Kabupaten/kota wajib diisi.',
            'kecamatan' => 'Kecamatan wajib diisi.',
            'kelurahan_desa' => 'Kelurahan/desa wajib diisi.',
        ]);

    $this->assertDatabaseCount('wilayah', 0);
});

it('rejects non-text region values', function () {
    $admin = createWilayahAdminUser();
    $invalidWilayah = [
        'provinsi' => ['Jawa Barat'],
        'kabupaten_kota' => ['Bandung'],
        'kecamatan' => ['Coblong'],
        'kelurahan_desa' => ['Dago'],
        'rw' => ['01'],
        'rt' => ['02'],
    ];

    $this->actingAs($admin)
        ->from(route('wilayah.create'))
        ->post(route('wilayah.store'), $invalidWilayah)
        ->assertSessionHasErrors([
            'provinsi' => 'Provinsi harus berupa teks.',
            'kabupaten_kota' => 'Kabupaten/kota harus berupa teks.',
            'kecamatan' => 'Kecamatan harus berupa teks.',
            'kelurahan_desa' => 'Kelurahan/desa harus berupa teks.',
            'rw' => 'RW harus berupa teks.',
            'rt' => 'RT harus berupa teks.',
        ]);

    $this->assertDatabaseCount('wilayah', 0);
});

it('rejects region values longer than their database columns allow', function () {
    $admin = createWilayahAdminUser();
    $oversizedWilayah = [
        'provinsi' => str_repeat('P', 101),
        'kabupaten_kota' => str_repeat('K', 101),
        'kecamatan' => str_repeat('C', 101),
        'kelurahan_desa' => str_repeat('D', 101),
        'rw' => str_repeat('1', 6),
        'rt' => str_repeat('2', 6),
    ];

    $this->actingAs($admin)
        ->from(route('wilayah.create'))
        ->post(route('wilayah.store'), $oversizedWilayah)
        ->assertSessionHasErrors([
            'provinsi' => 'Provinsi maksimal 100 karakter.',
            'kabupaten_kota' => 'Kabupaten/kota maksimal 100 karakter.',
            'kecamatan' => 'Kecamatan maksimal 100 karakter.',
            'kelurahan_desa' => 'Kelurahan/desa maksimal 100 karakter.',
            'rw' => 'RW maksimal 5 karakter.',
            'rt' => 'RT maksimal 5 karakter.',
        ]);

    $this->assertDatabaseCount('wilayah', 0);
});

it('rejects duplicate regions but allows the same village name in another district', function () {
    $admin = createWilayahAdminUser();
    $wilayah = adminWilayahPayload();
    createWilayahRecord($wilayah);

    $this->actingAs($admin)
        ->from(route('wilayah.create'))
        ->post(route('wilayah.store'), $wilayah)
        ->assertSessionHasErrors([
            'kelurahan_desa' => 'Kombinasi wilayah sudah terdaftar.',
        ]);

    $this->post(route('wilayah.store'), array_merge($wilayah, [
        'kecamatan' => 'Sukajadi',
    ]))->assertSessionHasNoErrors();
});

it('escapes region details in the admin table', function () {
    $admin = createWilayahAdminUser();
    $script = '<script>alert(1)</script>';
    $shortMarkup = '<b>';
    createWilayahRecord([
        'provinsi' => $script,
        'kabupaten_kota' => $script,
        'kecamatan' => $script,
        'kelurahan_desa' => $script,
        'rw' => $shortMarkup,
        'rt' => $shortMarkup,
    ]);

    $this->actingAs($admin)
        ->get(route('wilayah.index'))
        ->assertOk()
        ->assertSee($script)
        ->assertSee($shortMarkup)
        ->assertDontSee($script, false);
});

it('does not delete a region that is referenced by related records', function (string $table) {
    $admin = createWilayahAdminUser();
    $wilayahId = createWilayahRecord();
    createWilayahReference($table, $wilayahId, $admin->id);

    $this->actingAs($admin)
        ->from(route('wilayah.index'))
        ->delete(route('wilayah.destroy', $wilayahId))
        ->assertRedirect(route('wilayah.index'))
        ->assertSessionHas(
            'error',
            'Wilayah tidak dapat dihapus karena masih digunakan oleh data lain.',
        );

    $this->assertDatabaseHas('wilayah', ['id' => $wilayahId]);
})->with([
    'akun' => ['users'],
    'penerima bantuan' => ['penerima'],
    'FAQ' => ['faqs'],
    'pengaduan' => ['pengaduan'],
]);

it('forbids users without the admin role from managing regions', function (string $role) {
    $user = createWilayahAdminUser($role);

    $this->actingAs($user)
        ->get(route('wilayah.index'))
        ->assertForbidden();
})->with([
    'petugas' => ['petugas'],
    'kepala desa' => ['kepala_desa'],
]);

it('redirects guests to login before region management', function () {
    $this->get(route('wilayah.index'))
        ->assertRedirect(route('login'));
});
