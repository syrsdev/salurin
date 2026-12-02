<?php

namespace App\Models;

use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    protected $fillable = [
        'id_wilayah',
        'pertanyaan',
        'jawaban',
        'sumber',
        'status',
        'dibuat_oleh',
        'dijawab_oleh',
        'ditinjau_oleh',
        'catatan_admin',
        'diterbitkan_pada',
    ];

    public const STATUS = [
        'draft' => 'Draf',
        'menunggu_tanggapan' => 'Menunggu Tanggapan',
        'menunggu_review' => 'Menunggu Review Admin',
        'published' => 'Terbit',
    ];

    protected function casts(): array
    {
        return [
            'diterbitkan_pada' => 'datetime',
        ];
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(wilayah::class, 'id_wilayah');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penjawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dijawab_oleh');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }
}
