<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Penyaluran;
use App\Models\Periode;
use App\Models\Wilayah;
use App\Exports\LaporanPenyaluranExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class LaporanPenyaluranController extends Controller
{
    public function download(Request $request)
    {
        $user = $request->user();

        // Pastikan hanya Kepala Desa yang dapat mengunduh laporan.
        abort_unless(
            $user && $user->role === 'kepala_desa',
            403
        );

        // Pastikan akun Kepala Desa memiliki wilayah.
        abort_if(
            $user->id_wilayah === null,
            403,
            'Akun Kepala Desa belum memiliki wilayah.'
        );

        // Validasi periode yang dipilih.
        $validated = $request->validate([
            'periode_id' => [
                'required',
                'integer',
                Rule::exists('periode', 'id'),
            ],
        ]);

        $periode = Periode::findOrFail(
            $validated['periode_id']
        );

        // Ambil penyaluran sesuai periode dan wilayah Kepala Desa.
        $penyalurans = Penyaluran::query()
            ->with([
                'penerima:id,nama_lengkap,alamat,id_wilayah',
                'jenisBantuan:id,nama_bantuan,nominal',
                'periode:id,nama_periode,tgl_mulai,tgl_selesai',
            ])
            ->where('id_periode', $periode->id)
            ->whereHas('penerima', function ($query) use ($user) {
                $query->where(
                    'id_wilayah',
                    $user->id_wilayah
                );
            })
            ->orderBy('tgl_penyaluran')
            ->get();

        // Ambil informasi wilayah.
        $wilayah = Wilayah::find($user->id_wilayah);

        // Buat file PDF dari template laporan.
        $pdf = Pdf::loadView('pdf.laporan-penyaluran', [
            'periode' => $periode,
            'penyalurans' => $penyalurans,
            'wilayah' => $wilayah,
            'kepalaDesa' => $user,
        ])->setPaper('a4', 'landscape');

        // Unduh PDF.
        return $pdf->download(
            'laporan-penyaluran-' . $periode->id . '.pdf'
        );
    }

    public function exportExcel(Request $request)
    {
        $user = $request->user();

        // Pastikan hanya Kepala Desa yang dapat mengunduh laporan.
        abort_unless(
            $user && $user->role === 'kepala_desa',
            403
        );

        // Pastikan akun Kepala Desa memiliki wilayah.
        abort_if(
            $user->id_wilayah === null,
            403,
            'Akun Kepala Desa belum memiliki wilayah.'
        );

        // Validasi periode yang dipilih.
        $validated = $request->validate([
            'periode_id' => [
                'required',
                'integer',
                Rule::exists('periode', 'id'),
            ],
        ]);

        $periode = Periode::findOrFail(
            $validated['periode_id']
        );

        // Ambil penyaluran sesuai periode dan wilayah Kepala Desa.
        $penyalurans = Penyaluran::query()
            ->with([
                'penerima:id,nama_lengkap,alamat,id_wilayah',
                'jenisBantuan:id,nama_bantuan,nominal',
            ])
            ->where('id_periode', $periode->id)
            ->whereHas('penerima', function ($query) use ($user) {
                $query->where(
                    'id_wilayah',
                    $user->id_wilayah
                );
            })
            ->orderBy('tgl_penyaluran')
            ->get();

        // Unduh laporan dalam format Excel.
        return Excel::download(
            new LaporanPenyaluranExport($penyalurans),
            'laporan-penyaluran-' . $periode->id . '.xlsx'
        );
    }
}
