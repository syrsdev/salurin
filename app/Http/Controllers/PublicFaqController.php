<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicFaqController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'wilayah' => ['nullable', 'integer', Rule::exists('wilayah', 'id')],
        ]);
        $wilayahId = isset($filters['wilayah']) ? (int) $filters['wilayah'] : null;

        $wilayahOptions = DB::table('wilayah')
            ->orderBy('kelurahan_desa')
            ->get(['id', 'kelurahan_desa', 'kecamatan']);

        $faqs = Faq::query()
            ->with([
                'wilayah:id,kelurahan_desa,kecamatan',
                'mergedFaqs' => function (HasMany $query): void {
                    $query->where('status', 'published')
                        ->select('id', 'merged_into_id', 'pertanyaan');
                },
            ])
            ->whereNull('merged_into_id')
            ->where('status', 'published')
            ->whereNotNull('jawaban')
            ->where(function (Builder $query) use ($wilayahId): void {
                $query->whereNull('id_wilayah');

                if ($wilayahId !== null) {
                    $query->orWhere('id_wilayah', $wilayahId);
                }
            })
            ->orderByDesc('diterbitkan_pada')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('pages.faq.index', compact('faqs', 'wilayahOptions', 'wilayahId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_wilayah' => ['required', 'integer', Rule::exists('wilayah', 'id')],
            'pertanyaan' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'id_wilayah.required' => 'Desa/kelurahan wajib dipilih agar pertanyaan diteruskan ke petugas yang tepat.',
            'id_wilayah.exists' => 'Desa/kelurahan yang dipilih tidak tersedia.',
            'pertanyaan.required' => 'Pertanyaan wajib diisi.',
            'pertanyaan.min' => 'Pertanyaan minimal 10 karakter.',
            'pertanyaan.max' => 'Pertanyaan maksimal 500 karakter.',
        ]);

        $normalizedQuestion = Faq::normalizeQuestion($data['pertanyaan']);
        $matchingFaq = $normalizedQuestion === ''
            ? null
            : Faq::query()
                ->where('id_wilayah', $data['id_wilayah'])
                ->whereNull('merged_into_id')
                ->orderByRaw("CASE status WHEN 'published' THEN 0 WHEN 'menunggu_review' THEN 1 WHEN 'draft' THEN 2 ELSE 3 END")
                ->orderByDesc('id')
                ->get(['id', 'pertanyaan'])
                ->first(fn (Faq $faq): bool => Faq::normalizeQuestion($faq->pertanyaan) === $normalizedQuestion);
        $existingFaq = $matchingFaq?->fresh();

        $faqData = [
            'id_wilayah' => $data['id_wilayah'],
            'pertanyaan' => trim($data['pertanyaan']),
            'sumber' => 'warga',
            'status' => 'menunggu_tanggapan',
        ];

        if ($existingFaq !== null) {
            $faqData = array_merge($faqData, [
                'merged_into_id' => $existingFaq->id,
                'jawaban' => $existingFaq->jawaban,
                'status' => $existingFaq->status,
                'dijawab_oleh' => $existingFaq->dijawab_oleh,
                'ditinjau_oleh' => $existingFaq->ditinjau_oleh,
                'catatan_admin' => $existingFaq->catatan_admin,
                'diterbitkan_pada' => $existingFaq->diterbitkan_pada,
            ]);
        }

        Faq::query()->create($faqData);

        $successMessage = match ($existingFaq?->status) {
            'published' => 'Pertanyaan sudah terjawab oleh FAQ yang tersedia dan berhasil digabungkan.',
            null => 'Pertanyaan terkirim. Petugas wilayah akan menyiapkan jawaban untuk ditinjau Admin sebelum ditampilkan.',
            default => 'Pertanyaan serupa sudah ada dan berhasil digabungkan. Petugas akan menangani satu grup pertanyaan.',
        };

        return redirect()
            ->route('faq.index', ['wilayah' => $data['id_wilayah']])
            ->with('success', $successMessage);
    }
}
