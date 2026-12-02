<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WilayahController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $cari = trim($filters['cari'] ?? '');

        $wilayah = DB::table('wilayah')
            ->when($cari !== '', function (Builder $query) use ($cari): void {
                $query->where(function (Builder $query) use ($cari): void {
                    $query->where('provinsi', 'like', "%{$cari}%")
                        ->orWhere('kabupaten_kota', 'like', "%{$cari}%")
                        ->orWhere('kecamatan', 'like', "%{$cari}%")
                        ->orWhere('kelurahan_desa', 'like', "%{$cari}%")
                        ->orWhere('rw', 'like', "%{$cari}%")
                        ->orWhere('rt', 'like', "%{$cari}%");
                });
            })
            ->orderBy('provinsi')
            ->orderBy('kabupaten_kota')
            ->orderBy('kecamatan')
            ->orderBy('kelurahan_desa')
            ->orderBy('rw')
            ->orderBy('rt')
            ->paginate(10)
            ->withQueryString();

        return view('pages.wilayah.index', compact('wilayah', 'cari'));
    }

    public function create(): View
    {
        return view('pages.wilayah.form', ['wilayah' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedWilayah($request);
        $now = now();

        DB::table('wilayah')->insert(array_merge($data, [
            'created_at' => $now,
            'updated_at' => $now,
        ]));

        return redirect()->route('wilayah.index')
            ->with('success', 'Wilayah berhasil ditambahkan.');
    }

    public function edit(int $wilayah): View
    {
        return view('pages.wilayah.form', [
            'wilayah' => $this->findWilayah($wilayah),
        ]);
    }

    public function update(Request $request, int $wilayah): RedirectResponse
    {
        $this->findWilayah($wilayah);
        $data = $this->validatedWilayah($request, $wilayah);
        $data['updated_at'] = now();

        DB::table('wilayah')->where('id', $wilayah)->update($data);

        return redirect()->route('wilayah.index')
            ->with('success', 'Wilayah berhasil diperbarui.');
    }

    public function destroy(int $wilayah): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($wilayah): bool {
            $record = DB::table('wilayah')
                ->where('id', $wilayah)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if ($this->hasDependents($wilayah)) {
                return false;
            }

            DB::table('wilayah')->where('id', $wilayah)->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Wilayah tidak dapat dihapus karena masih digunakan oleh data lain.');
        }

        return redirect()->route('wilayah.index')
            ->with('success', 'Wilayah berhasil dihapus.');
    }

    /**
     * @return array{provinsi: string, kabupaten_kota: string, kecamatan: string, kelurahan_desa: string, rw?: string|null, rt?: string|null}
     */
    private function validatedWilayah(Request $request, ?int $wilayahId = null): array
    {
        $data = $request->validate([
            'provinsi' => ['required', 'string', 'max:100'],
            'kabupaten_kota' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kelurahan_desa' => ['required', 'string', 'max:100'],
            'rw' => ['nullable', 'string', 'max:5'],
            'rt' => ['nullable', 'string', 'max:5'],
        ], [
            'provinsi.required' => 'Provinsi wajib diisi.',
            'provinsi.string' => 'Provinsi harus berupa teks.',
            'provinsi.max' => 'Provinsi maksimal 100 karakter.',
            'kabupaten_kota.required' => 'Kabupaten/kota wajib diisi.',
            'kabupaten_kota.string' => 'Kabupaten/kota harus berupa teks.',
            'kabupaten_kota.max' => 'Kabupaten/kota maksimal 100 karakter.',
            'kecamatan.required' => 'Kecamatan wajib diisi.',
            'kecamatan.string' => 'Kecamatan harus berupa teks.',
            'kecamatan.max' => 'Kecamatan maksimal 100 karakter.',
            'kelurahan_desa.required' => 'Kelurahan/desa wajib diisi.',
            'kelurahan_desa.string' => 'Kelurahan/desa harus berupa teks.',
            'kelurahan_desa.max' => 'Kelurahan/desa maksimal 100 karakter.',
            'rw.string' => 'RW harus berupa teks.',
            'rw.max' => 'RW maksimal 5 karakter.',
            'rt.string' => 'RT harus berupa teks.',
            'rt.max' => 'RT maksimal 5 karakter.',
        ]);

        $data['rw'] = $data['rw'] ?? null;
        $data['rt'] = $data['rt'] ?? null;

        $duplicate = DB::table('wilayah')
            ->where('provinsi', $data['provinsi'])
            ->where('kabupaten_kota', $data['kabupaten_kota'])
            ->where('kecamatan', $data['kecamatan'])
            ->where('kelurahan_desa', $data['kelurahan_desa'])
            ->where('rw', $data['rw'])
            ->where('rt', $data['rt'])
            ->when(
                $wilayahId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $wilayahId),
            )
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'kelurahan_desa' => 'Kombinasi wilayah sudah terdaftar.',
            ]);
        }

        return $data;
    }

    private function findWilayah(int $wilayahId): object
    {
        $wilayah = DB::table('wilayah')->where('id', $wilayahId)->first();

        abort_if($wilayah === null, 404);

        return $wilayah;
    }

    private function hasDependents(int $wilayahId): bool
    {
        return DB::table('users')->where('id_wilayah', $wilayahId)->exists()
            || DB::table('penerima')->where('id_wilayah', $wilayahId)->exists()
            || DB::table('faqs')->where('id_wilayah', $wilayahId)->exists()
            || DB::table('pengaduan')->where('id_wilayah', $wilayahId)->exists();
    }
}
