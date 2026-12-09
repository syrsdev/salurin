<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'wilayah' => ['nullable', 'integer', Rule::exists('wilayah', 'id')],
        ]);
        $selectedWilayahId = isset($filters['wilayah']) ? (int) $filters['wilayah'] : null;

        $faqQuery = Faq::query()
            ->whereNull('merged_into_id')
            ->with([
                'wilayah:id,kelurahan_desa,kecamatan',
                'pembuat:id,name',
                'penjawab:id,name',
                'peninjau:id,name',
                'mergedFaqs:id,merged_into_id,pertanyaan',
            ]);

        if ($selectedWilayahId !== null) {
            $faqQuery->where('id_wilayah', $selectedWilayahId);
        }

        $faqs = $faqQuery
            ->orderByRaw("CASE status WHEN 'menunggu_review' THEN 0 WHEN 'menunggu_tanggapan' THEN 1 WHEN 'draft' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        $wilayahOptions = DB::table('wilayah')
            ->orderBy('kelurahan_desa')
            ->get(['id', 'kelurahan_desa', 'kecamatan']);

        return view('pages.faq.admin.index', compact('faqs', 'wilayahOptions', 'selectedWilayahId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedContent($request);
        $userId = $request->user()->id;

        Faq::query()->create([
            'id_wilayah' => $data['id_wilayah'],
            'pertanyaan' => trim($data['pertanyaan']),
            'jawaban' => trim($data['jawaban']),
            'sumber' => 'admin',
            'status' => 'published',
            'dibuat_oleh' => $userId,
            'ditinjau_oleh' => $userId,
            'diterbitkan_pada' => now(),
        ]);

        return back()->with('success', 'FAQ berhasil diterbitkan.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        abort_unless($faq->merged_into_id === null && $faq->status === 'published', 404);
        $data = $this->validatedContent($request);

        DB::transaction(function () use ($faq, $data, $request): void {
            $faq->update([
                'id_wilayah' => $data['id_wilayah'],
                'pertanyaan' => trim($data['pertanyaan']),
                'jawaban' => trim($data['jawaban']),
                'ditinjau_oleh' => $request->user()->id,
                'diterbitkan_pada' => $faq->diterbitkan_pada ?? now(),
            ]);

            $faq->mergedFaqs()->update([
                'id_wilayah' => $faq->id_wilayah,
                'jawaban' => $faq->jawaban,
                'ditinjau_oleh' => $faq->ditinjau_oleh,
                'diterbitkan_pada' => $faq->diterbitkan_pada,
            ]);
        });

        return back()->with('success', 'FAQ berhasil diperbarui.');
    }

    public function publish(Request $request, Faq $faq): RedirectResponse
    {
        abort_unless($faq->merged_into_id === null && $faq->status === 'menunggu_review', 404);

        if (blank($faq->jawaban)) {
            throw ValidationException::withMessages([
                'jawaban' => 'FAQ harus memiliki jawaban sebelum diterbitkan.',
            ]);
        }

        $publishData = [
            'status' => 'published',
            'ditinjau_oleh' => $request->user()->id,
            'catatan_admin' => null,
            'diterbitkan_pada' => now(),
        ];

        DB::transaction(function () use ($faq, $publishData): void {
            $faq->update($publishData);
            $faq->mergedFaqs()->where('sumber', 'warga')->update(array_merge($publishData, [
                'jawaban' => $faq->jawaban,
            ]));
        });

        return back()->with('success', 'FAQ berhasil ditinjau dan dipublikasikan.');
    }

    public function returnForRevision(Request $request, Faq $faq): RedirectResponse
    {
        abort_unless($faq->merged_into_id === null && $faq->status === 'menunggu_review', 404);

        $data = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ], [
            'catatan_admin.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $returnData = [
            'status' => $faq->sumber === 'warga' ? 'menunggu_tanggapan' : 'draft',
            'jawaban' => $faq->sumber === 'warga' ? null : $faq->jawaban,
            'ditinjau_oleh' => $request->user()->id,
            'catatan_admin' => isset($data['catatan_admin']) ? trim($data['catatan_admin']) : null,
            'diterbitkan_pada' => null,
        ];

        DB::transaction(function () use ($faq, $returnData): void {
            $faq->update($returnData);
            $faq->mergedFaqs()->where('sumber', 'warga')->update($returnData);
        });

        return back()->with('success', 'FAQ dikembalikan ke petugas wilayah untuk diperbaiki.');
    }

    /**
     * @return array{id_wilayah: int|null, pertanyaan: string, jawaban: string}
     */
    private function validatedContent(Request $request): array
    {
        $data = $request->validate([
            'id_wilayah' => ['nullable', 'integer', Rule::exists('wilayah', 'id')],
            'pertanyaan' => ['required', 'string', 'min:10', 'max:500'],
            'jawaban' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'id_wilayah.exists' => 'Desa/kelurahan yang dipilih tidak tersedia.',
            'pertanyaan.required' => 'Pertanyaan wajib diisi.',
            'pertanyaan.min' => 'Pertanyaan minimal 10 karakter.',
            'pertanyaan.max' => 'Pertanyaan maksimal 500 karakter.',
            'jawaban.required' => 'Jawaban wajib diisi.',
            'jawaban.min' => 'Jawaban minimal 10 karakter.',
            'jawaban.max' => 'Jawaban maksimal 5000 karakter.',
        ]);

        $data['id_wilayah'] = isset($data['id_wilayah']) ? (int) $data['id_wilayah'] : null;

        return $data;
    }
}
