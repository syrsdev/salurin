<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanPenyaluranExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private Collection $penyalurans
    ) {}

    public function collection(): Collection
    {
        return $this->penyalurans;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Penerima',
            'Alamat',
            'Nama Bantuan',
            'Nominal Bantuan',
            'Status Penyaluran',
            'Tanggal Penyaluran',
        ];
    }

    public function map($penyaluran): array
    {
        static $no = 0;

        return [
            ++$no,
            $penyaluran->penerima?->nama_lengkap ?? '-',
            $penyaluran->penerima?->alamat ?? '-',
            $penyaluran->jenisBantuan?->nama_bantuan ?? '-',
            $penyaluran->jenisBantuan?->nominal ?? 0,
            \App\Models\Penyaluran::STATUS[$penyaluran->status_penyaluran]
                ?? $penyaluran->status_penyaluran,
            $penyaluran->tgl_penyaluran?->format('Y-m-d') ?? '-',
        ];
    }
}
