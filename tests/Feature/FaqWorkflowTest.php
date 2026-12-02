<?php

use App\Models\Faq;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * @return array{id: int, name: string}
 */
function createFaqWorkflowWilayah(string $name): array
{
    $id = DB::table('wilayah')->insertGetId([
        'provinsi' => 'Jawa Barat',
        'kabupaten_kota' => 'Bandung',
        'kecamatan' => 'Coblong',
        'kelurahan_desa' => $name,
    ]);

    return ['id' => $id, 'name' => $name];
}

function createFaqWorkflowUser(int $wilayahId, string $role, string $name): User
{
    $id = DB::table('users')->insertGetId([
        'name' => $name,
        'email' => strtolower(str_replace(' ', '-', $name)).'@example.com',
        'password' => 'password',
        'role' => $role,
        'id_wilayah' => $wilayahId,
    ]);

    return User::query()->findOrFail($id);
}

it('shows published global and selected-region FAQs only', function () {
    $wilayah = createFaqWorkflowWilayah('Sukamaju');
    $otherWilayah = createFaqWorkflowWilayah('Mekarjaya');
    $globalFaq = Faq::factory()->create([
        'id_wilayah' => null,
        'pertanyaan' => 'Bagaimana cara melihat bantuan umum?',
        'jawaban' => 'Gunakan menu cek status bantuan.',
        'sumber' => 'admin',
        'status' => 'published',
        'diterbitkan_pada' => now(),
    ]);
    $localFaq = Faq::factory()->create([
        'id_wilayah' => $wilayah['id'],
        'pertanyaan' => 'Kapan jadwal layanan Sukamaju dibuka?',
        'status' => 'published',
        'diterbitkan_pada' => now(),
    ]);
    $otherFaq = Faq::factory()->create([
        'id_wilayah' => $otherWilayah['id'],
        'pertanyaan' => 'Apa jadwal layanan Mekarjaya?',
        'status' => 'published',
        'diterbitkan_pada' => now(),
    ]);
    $draftFaq = Faq::factory()->create([
        'id_wilayah' => $wilayah['id'],
        'pertanyaan' => 'Apakah pertanyaan draf ini bisa dilihat?',
        'status' => 'draft',
    ]);

    $this->get(route('faq.index', ['wilayah' => $wilayah['id']]))
        ->assertOk()
        ->assertSee($globalFaq->pertanyaan)
        ->assertSee($localFaq->pertanyaan)
        ->assertDontSee($otherFaq->pertanyaan)
        ->assertDontSee($draftFaq->pertanyaan);
});

it('lets the admin publish a global FAQ without assigning a village', function () {
    $wilayah = createFaqWorkflowWilayah('Sukamaju');
    $admin = createFaqWorkflowUser($wilayah['id'], 'admin', 'Admin Global FAQ');

    $this->actingAs($admin)
        ->post(route('admin.dashboard.faq.store'), [
            'id_wilayah' => null,
            'pertanyaan' => 'Bagaimana cara menghubungi layanan bantuan?',
            'jawaban' => 'Gunakan menu Pengaduan untuk menghubungi layanan bantuan.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('faqs', [
        'id_wilayah' => null,
        'pertanyaan' => 'Bagaimana cara menghubungi layanan bantuan?',
        'status' => 'published',
        'sumber' => 'admin',
        'ditinjau_oleh' => $admin->id,
    ]);

    $faq = Faq::query()
        ->where('pertanyaan', 'Bagaimana cara menghubungi layanan bantuan?')
        ->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.dashboard.faq.update', $faq), [
            'id_wilayah' => null,
            'pertanyaan' => 'Bagaimana cara menghubungi layanan bantuan terbaru?',
            'jawaban' => 'Gunakan menu Pengaduan untuk menghubungi petugas layanan bantuan.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->get(route('faq.index'))
        ->assertOk()
        ->assertSee('Bagaimana cara menghubungi layanan bantuan terbaru?')
        ->assertDontSee('Bagaimana cara menghubungi layanan bantuan?');
});

it('routes public FAQ requests to the selected region without publishing them', function () {
    $wilayah = createFaqWorkflowWilayah('Sukamaju');

    $invalidResponse = $this->from(route('faq.index'))->post(route('faq.requests.store'), [
        'id_wilayah' => 999999,
        'pertanyaan' => 'Bagaimana cara memperbarui data penerima?',
    ]);

    $invalidResponse->assertSessionHasErrors('id_wilayah');
    $this->assertDatabaseCount('faqs', 0);

    $response = $this->from(route('faq.index'))->post(route('faq.requests.store'), [
        'id_wilayah' => $wilayah['id'],
        'pertanyaan' => 'Bagaimana cara memperbarui data penerima?',
    ]);

    $response->assertRedirect(route('faq.index', ['wilayah' => $wilayah['id']]))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('faqs', [
        'id_wilayah' => $wilayah['id'],
        'pertanyaan' => 'Bagaimana cara memperbarui data penerima?',
        'jawaban' => null,
        'sumber' => 'warga',
        'status' => 'menunggu_tanggapan',
        'dibuat_oleh' => null,
    ]);

    $this->get(route('faq.index', ['wilayah' => $wilayah['id']]))
        ->assertOk()
        ->assertDontSee('Bagaimana cara memperbarui data penerima?');
});

it('lets only staff from the request region answer before admin publication', function () {
    $wilayah = createFaqWorkflowWilayah('Sukamaju');
    $otherWilayah = createFaqWorkflowWilayah('Mekarjaya');
    $kades = createFaqWorkflowUser($wilayah['id'], 'kepala_desa', 'Kepala Desa Sukamaju');
    $otherPetugas = createFaqWorkflowUser($otherWilayah['id'], 'petugas', 'Petugas Mekarjaya');
    $admin = createFaqWorkflowUser($wilayah['id'], 'admin', 'Admin Salurin');
    $faq = Faq::factory()->create([
        'id_wilayah' => $wilayah['id'],
        'pertanyaan' => 'Bagaimana cara meminta informasi lokal?',
        'jawaban' => null,
        'sumber' => 'warga',
        'status' => 'menunggu_tanggapan',
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard.faq.index'))
        ->assertForbidden();

    $this->actingAs($otherPetugas)
        ->patch(route('dashboard.faq.answer', $faq), [
            'jawaban' => 'Silakan datang ke kantor desa pada jam layanan.',
        ])
        ->assertNotFound();

    $this->actingAs($kades)
        ->get(route('dashboard.faq.index'))
        ->assertOk()
        ->assertSee($faq->pertanyaan);

    $this->actingAs($kades)
        ->patch(route('dashboard.faq.answer', $faq), [
            'jawaban' => 'Silakan datang ke kantor desa pada jam layanan.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('faqs', [
        'id' => $faq->id,
        'status' => 'menunggu_review',
        'dijawab_oleh' => $kades->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard.faq.index'))
        ->assertOk()
        ->assertSee($faq->pertanyaan)
        ->assertSee('Tinjau dan Terbitkan');

    $this->get(route('faq.index', ['wilayah' => $wilayah['id']]))
        ->assertDontSee('Silakan datang ke kantor desa pada jam layanan.');

    $this->actingAs($admin)
        ->patch(route('admin.dashboard.faq.publish', $faq))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('faqs', [
        'id' => $faq->id,
        'status' => 'published',
        'ditinjau_oleh' => $admin->id,
    ]);

    $this->get(route('faq.index', ['wilayah' => $wilayah['id']]))
        ->assertSee($faq->pertanyaan)
        ->assertSee('Silakan datang ke kantor desa pada jam layanan.');
});

it('keeps staff FAQs as drafts until they are reviewed by an admin', function () {
    $wilayah = createFaqWorkflowWilayah('Sukamaju');
    $otherWilayah = createFaqWorkflowWilayah('Mekarjaya');
    $petugas = createFaqWorkflowUser($wilayah['id'], 'petugas', 'Petugas Sukamaju');
    $admin = createFaqWorkflowUser($wilayah['id'], 'admin', 'Admin FAQ');

    $this->actingAs($petugas)
        ->post(route('dashboard.faq.store'), [
            'id_wilayah' => $otherWilayah['id'],
            'pertanyaan' => 'Bagaimana cara menyampaikan perubahan data?',
            'jawaban' => 'Hubungi petugas desa dengan membawa dokumen pendukung.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $faq = Faq::query()->where('pertanyaan', 'Bagaimana cara menyampaikan perubahan data?')->firstOrFail();

    expect($faq->id_wilayah)->toBe($wilayah['id'])
        ->and($faq->status)->toBe('draft');

    $this->actingAs($petugas)
        ->put(route('dashboard.faq.update', $faq), [
            'pertanyaan' => 'Bagaimana cara memperbarui data yang berubah?',
            'jawaban' => 'Hubungi petugas desa dengan membawa dokumen pendukung terbaru.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($petugas)
        ->post(route('dashboard.faq.submit', $faq))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('faqs', [
        'id' => $faq->id,
        'status' => 'menunggu_review',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.dashboard.faq.publish', $faq))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->get(route('faq.index', ['wilayah' => $wilayah['id']]))
        ->assertSee('Bagaimana cara memperbarui data yang berubah?')
        ->assertSee('Hubungi petugas desa dengan membawa dokumen pendukung terbaru.');
});

it('returns rejected citizen answers to the regional staff with admin feedback', function () {
    $wilayah = createFaqWorkflowWilayah('Sukamaju');
    $petugas = createFaqWorkflowUser($wilayah['id'], 'petugas', 'Petugas Sukamaju');
    $admin = createFaqWorkflowUser($wilayah['id'], 'admin', 'Admin FAQ');
    $faq = Faq::factory()->create([
        'id_wilayah' => $wilayah['id'],
        'pertanyaan' => 'Bagaimana prosedur layanan bantuan wilayah?',
        'jawaban' => 'Jawaban perlu dilengkapi dengan informasi jadwal.',
        'sumber' => 'warga',
        'status' => 'menunggu_review',
        'dijawab_oleh' => $petugas->id,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.dashboard.faq.return', $faq), [
            'catatan_admin' => 'Tambahkan jadwal layanan yang berlaku.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('faqs', [
        'id' => $faq->id,
        'status' => 'menunggu_tanggapan',
        'jawaban' => null,
        'catatan_admin' => 'Tambahkan jadwal layanan yang berlaku.',
    ]);

    $this->actingAs($petugas)
        ->get(route('dashboard.faq.index'))
        ->assertOk()
        ->assertSee('Tambahkan jadwal layanan yang berlaku.')
        ->assertSee($faq->pertanyaan);
});
