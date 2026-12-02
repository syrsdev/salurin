<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->with(['pembuat:id,name', 'penjawab:id,name', 'peninjau:id,name'])
            ->orderByRaw("CASE status WHEN 'menunggu_tanggapan' THEN 0 WHEN 'draft' THEN 1 WHEN 'menunggu_review' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->paginate(20);

        return view('pages.faq.staff.index', compact('faqs'));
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
        abort_unless($faq->sumber === 'internal' && $faq->status === 'draft', 404);

        if (blank($faq->jawaban)) {
            throw ValidationException::withMessages([
                'jawaban' => 'Isi jawaban sebelum mengajukan FAQ ke Admin.',
            ]);
        }

        $faq->update(['status' => 'menunggu_review']);

        return back()->with('success', 'FAQ diajukan ke Admin untuk ditinjau.');
    }

    public function answer(Request $request, Faq $faq): RedirectResponse
    {
        $user = $request->user();
        $this->ensureFaqBelongsToUser($user, $faq);
        abort_unless($faq->sumber === 'warga' && $faq->status === 'menunggu_tanggapan', 404);

        $data = $request->validate([
            'jawaban' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'jawaban.required' => 'Jawaban wajib diisi.',
            'jawaban.min' => 'Jawaban minimal 10 karakter.',
            'jawaban.max' => 'Jawaban maksimal 5000 karakter.',
        ]);

        $faq->update([
            'jawaban' => trim($data['jawaban']),
            'sumber' => 'warga',
            'status' => 'menunggu_review',
            'dijawab_oleh' => $user->id,
            'catatan_admin' => null,
        ]);

        return back()->with('success', 'Jawaban dikirim ke Admin untuk ditinjau sebelum dipublikasikan.');
    }

    private function ensureFaqBelongsToUser(User $user, Faq $faq): void
    {
        abort_unless(
            $user->id_wilayah !== null && (int) $faq->id_wilayah === (int) $user->id_wilayah,
            404
        );
    }
}
