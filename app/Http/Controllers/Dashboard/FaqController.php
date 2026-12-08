<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\User;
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
        $user = $request->user();
        abort_if($user->id_wilayah === null, 403, 'Akun belum memiliki wilayah tugas.');

        $faqs = Faq::query()
            ->where('id_wilayah', $user->id_wilayah)
            ->whereNull('merged_into_id')
            ->with([
                'pembuat:id,name',
                'penjawab:id,name',
                'peninjau:id,name',
                'mergedFaqs:id,merged_into_id,pertanyaan',
            ])
            ->orderByRaw("CASE status WHEN 'menunggu_tanggapan' THEN 0 WHEN 'draft' THEN 1 WHEN 'menunggu_review' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->paginate(20);

        $similarFaqsById = [];
        $mergeTargetsById = [];

        if ($faqs->getCollection()->contains(
            fn (Faq $faq): bool => $faq->sumber === 'warga' && $faq->status === 'menunggu_tanggapan'
        )) {
            $comparisonFaqs = Faq::query()
                ->where('id_wilayah', $user->id_wilayah)
                ->whereNull('merged_into_id')
                ->orderByRaw("CASE status WHEN 'published' THEN 0 WHEN 'menunggu_review' THEN 1 WHEN 'draft' THEN 2 ELSE 3 END")
                ->orderByDesc('updated_at')
                ->get(['id', 'pertanyaan', 'status', 'sumber', 'jawaban']);

            foreach ($faqs as $faq) {
                if ($faq->sumber !== 'warga' || $faq->status !== 'menunggu_tanggapan') {
                    continue;
                }

                $mergeTargets = $comparisonFaqs
                    ->reject(fn (Faq $candidate): bool => (int) $candidate->id === (int) $faq->id)
                    ->values();

                $mergeTargetsById[$faq->id] = $mergeTargets;
                $similarFaqsById[$faq->id] = $mergeTargets
                    ->filter(fn (Faq $candidate): bool => Faq::normalizeQuestion($faq->pertanyaan) === Faq::normalizeQuestion($candidate->pertanyaan)
                        || Faq::hasSimilarQuestion($faq->pertanyaan, $candidate->pertanyaan))
                    ->take(5)
                    ->values();
            }
        }

        return view('pages.faq.staff.index', compact('faqs', 'similarFaqsById', 'mergeTargetsById'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->id_wilayah === null, 403, 'Akun belum memiliki wilayah tugas.');

        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'min:10', 'max:500'],
            'jawaban' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'pertanyaan.required' => 'Pertanyaan wajib diisi.',
            'pertanyaan.min' => 'Pertanyaan minimal 10 karakter.',
            'pertanyaan.max' => 'Pertanyaan maksimal 500 karakter.',
            'jawaban.required' => 'Jawaban wajib diisi.',
            'jawaban.min' => 'Jawaban minimal 10 karakter.',
            'jawaban.max' => 'Jawaban maksimal 5000 karakter.',
        ]);

        Faq::query()->create([
            'id_wilayah' => $user->id_wilayah,
            'pertanyaan' => trim($data['pertanyaan']),
            'jawaban' => trim($data['jawaban']),
            'sumber' => 'internal',
            'status' => 'draft',
            'dibuat_oleh' => $user->id,
        ]);

        return redirect()->route('dashboard.faq.index')
            ->with('success', 'FAQ disimpan sebagai draf. Ajukan ke Admin setelah siap ditinjau.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $this->ensureFaqBelongsToUser($request->user(), $faq);
        abort_unless($faq->sumber === 'internal' && $faq->status === 'draft', 404);

        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'min:10', 'max:500'],
            'jawaban' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'pertanyaan.required' => 'Pertanyaan wajib diisi.',
            'pertanyaan.min' => 'Pertanyaan minimal 10 karakter.',
            'jawaban.required' => 'Jawaban wajib diisi.',
            'jawaban.min' => 'Jawaban minimal 10 karakter.',
        ]);

        $faq->update([
            'pertanyaan' => trim($data['pertanyaan']),
            'jawaban' => trim($data['jawaban']),
        ]);

        return back()->with('success', 'Draf FAQ berhasil diperbarui.');
    }

    public function submit(Request $request, Faq $faq): RedirectResponse
    {
        $this->ensureFaqBelongsToUser($request->user(), $faq);
        abort_unless($faq->merged_into_id === null && $faq->sumber === 'internal' && $faq->status === 'draft', 404);

        if (blank($faq->jawaban)) {
            throw ValidationException::withMessages([
                'jawaban' => 'Isi jawaban sebelum mengajukan FAQ ke Admin.',
            ]);
        }

        DB::transaction(function () use ($faq, $request): void {
            $faq->update(['status' => 'menunggu_review']);
            $faq->mergedFaqs()->where('sumber', 'warga')->update([
                'jawaban' => $faq->jawaban,
                'status' => 'menunggu_review',
                'dijawab_oleh' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'FAQ diajukan ke Admin untuk ditinjau.');
    }

    public function answer(Request $request, Faq $faq): RedirectResponse
    {
        $user = $request->user();
        $this->ensureFaqBelongsToUser($user, $faq);
        abort_unless($faq->merged_into_id === null && $faq->sumber === 'warga' && $faq->status === 'menunggu_tanggapan', 404);

        $data = $request->validate([
            'jawaban' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'jawaban.required' => 'Jawaban wajib diisi.',
            'jawaban.min' => 'Jawaban minimal 10 karakter.',
            'jawaban.max' => 'Jawaban maksimal 5000 karakter.',
        ]);

        $answerData = [
            'jawaban' => trim($data['jawaban']),
            'status' => 'menunggu_review',
            'dijawab_oleh' => $user->id,
            'catatan_admin' => null,
        ];

        DB::transaction(function () use ($faq, $answerData): void {
            $faq->update($answerData);
            $faq->mergedFaqs()->where('sumber', 'warga')->update($answerData);
        });

        return back()->with('success', 'Jawaban dikirim ke Admin untuk ditinjau sebelum dipublikasikan.');
    }

    public function merge(Request $request, Faq $faq): RedirectResponse
    {
        $user = $request->user();
        $this->ensureFaqBelongsToUser($user, $faq);
        abort_unless($faq->merged_into_id === null && $faq->sumber === 'warga' && $faq->status === 'menunggu_tanggapan', 404);

        $data = $request->validate([
            'target_id' => ['required', 'integer', Rule::exists('faqs', 'id')],
        ], [
            'target_id.required' => 'FAQ tujuan wajib dipilih.',
            'target_id.exists' => 'FAQ tujuan tidak ditemukan.',
        ]);

        DB::transaction(function () use ($faq, $data, $user): void {
            $targetFaq = Faq::query()
                ->where('id_wilayah', $user->id_wilayah)
                ->whereNull('merged_into_id')
                ->whereKey($data['target_id'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($targetFaq->is($faq), 404);

            $faq->update([
                'merged_into_id' => $targetFaq->id,
                'jawaban' => $targetFaq->jawaban,
                'status' => $targetFaq->status,
                'dijawab_oleh' => $targetFaq->dijawab_oleh,
                'ditinjau_oleh' => $targetFaq->ditinjau_oleh,
                'catatan_admin' => $targetFaq->catatan_admin,
                'diterbitkan_pada' => $targetFaq->diterbitkan_pada,
            ]);
        });

        return back()->with('success', 'Pertanyaan berhasil digabungkan. Jawaban FAQ utama akan digunakan untuk seluruh grup.');
    }

    private function ensureFaqBelongsToUser(User $user, Faq $faq): void
    {
        abort_unless(
            $user->id_wilayah !== null && (int) $faq->id_wilayah === (int) $user->id_wilayah,
            404
        );
    }
}
