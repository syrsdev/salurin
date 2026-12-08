<?php

namespace App\Models;

use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    protected $fillable = [
        'id_wilayah',
        'merged_into_id',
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

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    public function mergedFaqs(): HasMany
    {
        return $this->hasMany(self::class, 'merged_into_id')->orderBy('created_at');
    }

    public static function normalizeQuestion(string $question): string
    {
        $normalized = preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower($question)) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $normalized) ?? '');
    }

    public static function hasSimilarQuestion(string $question, string $candidate): bool
    {
        $normalizedQuestion = self::normalizeQuestion($question);
        $normalizedCandidate = self::normalizeQuestion($candidate);

        if ($normalizedQuestion === '' || $normalizedCandidate === '' || $normalizedQuestion === $normalizedCandidate) {
            return false;
        }

        similar_text($normalizedQuestion, $normalizedCandidate, $textSimilarity);

        if ($textSimilarity >= 70) {
            return true;
        }

        $stopWords = [
            'apa', 'apakah', 'bagaimana', 'berapa', 'bisa', 'cara', 'dan', 'dapat', 'dari',
            'di', 'dimana', 'ini', 'itu', 'ke', 'kapan', 'kami', 'kita', 'mohon', 'saya',
            'serta', 'sosial', 'tentang', 'tolong', 'untuk', 'yang', 'bantuan',
        ];
        $questionWords = array_values(array_diff(explode(' ', $normalizedQuestion), $stopWords));
        $candidateWords = array_values(array_diff(explode(' ', $normalizedCandidate), $stopWords));
        $sharedWords = count(array_intersect($questionWords, $candidateWords));
        $wordSimilarity = ($sharedWords * 2) / max(count($questionWords) + count($candidateWords), 1);

        return $sharedWords >= 2 && $wordSimilarity >= 0.5;
    }
}
