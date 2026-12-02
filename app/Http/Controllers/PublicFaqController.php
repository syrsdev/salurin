<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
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
            ->with('wilayah:id,kelurahan_desa,kecamatan')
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

        Faq::query()->create([
            'id_wilayah' => $data['id_wilayah'],
            'pertanyaan' => trim($data['pertanyaan']),
            'sumber' => 'warga',
            'status' => 'menunggu_tanggapan',
        ]);

        return redirect()
            ->route('faq.index', ['wilayah' => $data['id_wilayah']])
            ->with('success', 'Pertanyaan terkirim. Petugas wilayah akan menyiapkan jawaban untuk ditinjau Admin sebelum ditampilkan.');
    }
}
