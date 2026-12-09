<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\Penerima;
use App\Models\Penyaluran;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CekStatusBantuanController extends Controller
{
    public function index(): View
    {
        return view('pages.cek-status-bantuan.index');
    }

    public function cari(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->only(['nik', 'tanggal_lahir']), [
            'nik' => ['required', 'string', 'digits:16'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date_format' => 'Tanggal lahir harus menggunakan format yang valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('cek-status-bantuan.index')
                ->withErrors($validator)
                ->withInput([]);
        }

        $data = $validator->validated();

        $penerima = Penerima::query()
            ->select('id', 'nama_lengkap', 'status_data', 'tgl_disetujui', 'id_wilayah')
            ->with([
                'wilayah:id,kelurahan_desa,kecamatan',
                'penyalurans' => function (HasMany $query): void {
                    $query->select(
                        'id',
                        'id_penerima',
                        'id_bantuan',
                        'id_periode',
                        'status_penyaluran',
                        'tgl_penyaluran',
                        'catatan',
                        'created_at',
                        'updated_at'
                    )
                        ->with([
                            'jenisBantuan:id,nama_bantuan,nominal',
                            'periode:id,nama_periode,tgl_mulai,tgl_selesai',
                            'buktiPenyalurans:id,id_penyaluran,path_file,tgl_unggah',
                        ])
                        ->orderByDesc('id');
                },
            ])
            ->matchingIdentity($data['nik'], $data['tanggal_lahir'])
            ->first();

        $auditRiwayat = collect();

        if ($penerima !== null && $penerima->penyalurans->isNotEmpty()) {
            $auditRiwayat = AuditTrail::query()
                ->where('nama_tabel', 'penyaluran')
                ->whereIn('id_record', $penerima->penyalurans->modelKeys())
                ->with('pengguna:id,name')
                ->orderBy('waktu')
                ->orderBy('id')
                ->get(['id_record', 'id_pengguna', 'aksi', 'data_lama', 'data_baru', 'waktu'])
                ->groupBy('id_record')
                ->map(fn (Collection $audits): Collection => $audits
                    ->map(function (AuditTrail $audit): ?array {
                        $statusBaru = $audit->data_baru['status_penyaluran'] ?? null;

                        if (! is_string($statusBaru) || ! isset(Penyaluran::STATUS[$statusBaru])) {
                            return null;
                        }

                        $statusLama = $audit->data_lama['status_penyaluran'] ?? null;
                        $statusLamaLabel = is_string($statusLama)
                            ? (Penyaluran::STATUS[$statusLama] ?? null)
                            : null;

                        if (! in_array($audit->aksi, ['create', 'update'], true)
                            || ($audit->aksi === 'update' && $statusLamaLabel === Penyaluran::STATUS[$statusBaru])) {
                            return null;
                        }

                        return [
                            'waktu' => $audit->waktu,
                            'pengubah' => $audit->pengguna?->name ?? 'Nama pengguna tidak tersedia',
                            'statusLama' => $statusLamaLabel,
                            'statusBaru' => Penyaluran::STATUS[$statusBaru],
                            'aksi' => $audit->aksi,
                        ];
                    })
                    ->filter()
                    ->values());
        }

        return view('pages.cek-status-bantuan.show', compact('penerima', 'auditRiwayat'));
    }
}
