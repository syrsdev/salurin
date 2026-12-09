<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class FaqSeeder extends Seeder
{
    /**
     * @var list<array{0: string, 1: string}>
     */
    private const GLOBAL_FAQS = [
        [
            'Bagaimana cara melihat status bantuan?',
            'Buka menu Cek Status Bantuan, lalu masukkan data yang diminta sesuai data saat pendaftaran. Jangan kirim NIK atau data pribadi melalui formulir FAQ.',
        ],
        [
            'Bagaimana cara mengirim pertanyaan tentang bantuan?',
            'Kirim pertanyaan melalui formulir di halaman FAQ dan pilih desa/kelurahan. Petugas wilayah akan menyiapkan jawaban untuk ditinjau Admin sebelum ditampilkan.',
        ],
        [
            'Bagaimana cara menyampaikan pengaduan bantuan sosial?',
            'Gunakan menu Pengaduan pada aplikasi dan isi informasi yang diperlukan. Pengaduan akan diteruskan kepada petugas sesuai wilayah.',
        ],
        [
            'Apa yang harus dilakukan jika data penerima bantuan tidak sesuai?',
            'Hubungi petugas di desa/kelurahan untuk meminta pemeriksaan data. Sampaikan perubahan melalui kanal resmi dan ikuti arahan petugas.',
        ],
        [
            'Bagaimana cara mengetahui apakah saya terdaftar sebagai penerima?',
            'Gunakan menu Cek Status Bantuan. Jika hasilnya tidak sesuai dengan kondisi Anda, mintalah petugas wilayah memeriksa data melalui kanal resmi.',
        ],
        [
            'Apakah pertanyaan FAQ langsung ditampilkan ke publik?',
            'Tidak. Pertanyaan warga akan ditinjau dan dijawab oleh petugas, kemudian Admin memeriksa jawaban sebelum FAQ diterbitkan.',
        ],
        [
            'Informasi pribadi apa yang tidak boleh dicantumkan dalam pertanyaan?',
            'Jangan mencantumkan NIK, nomor Kartu Keluarga, kata sandi, nomor rekening, atau dokumen pribadi pada pertanyaan yang dikirim melalui FAQ.',
        ],
        [
            'Ke mana saya harus bertanya jika belum menerima bantuan?',
            'Periksa status melalui menu Cek Status Bantuan. Untuk pemeriksaan lebih lanjut, hubungi petugas wilayah atau sampaikan pengaduan melalui aplikasi.',
        ],
    ];

    /**
     * @var list<array{0: string, 1: string}>
     */
    private const REGIONAL_FAQS = [
        [
            'Bagaimana cara melihat jadwal penyaluran bantuan di {wilayah}?',
            'Jadwal penyaluran di {wilayah} mengikuti pengumuman resmi. Pantau informasi dari desa/kelurahan atau tanyakan langsung kepada petugas wilayah.',
        ],
        [
            'Bagaimana cara memeriksa data penerima bantuan di {wilayah}?',
            'Gunakan menu Cek Status Bantuan untuk memeriksa status. Jika ada informasi yang belum sesuai, petugas {wilayah} dapat membantu memeriksa data melalui kanal resmi.',
        ],
        [
            'Bagaimana cara memperbaiki data penerima bantuan di {wilayah}?',
            'Sampaikan permintaan pemeriksaan kepada petugas {wilayah}. Petugas akan menjelaskan langkah dan dokumen yang diperlukan sesuai program bantuan.',
        ],
        [
            'Apa yang harus dilakukan jika bantuan belum diterima di {wilayah}?',
            'Periksa status bantuan terlebih dahulu, lalu hubungi petugas {wilayah} atau kirim pengaduan melalui aplikasi agar kondisi penyaluran dapat diperiksa.',
        ],
        [
            'Bagaimana cara menghubungi petugas bantuan di {wilayah}?',
            'Pilih kategori wilayah pada halaman FAQ atau Pengaduan dan kirim pertanyaan melalui aplikasi. Petugas {wilayah} akan menindaklanjuti sesuai informasi yang disampaikan.',
        ],
        [
            'Dokumen apa yang perlu disiapkan untuk konsultasi bantuan di {wilayah}?',
            'Persyaratan dapat berbeda menurut program. Tanyakan terlebih dahulu kepada petugas {wilayah} dan jangan mengirim salinan dokumen pribadi melalui FAQ publik.',
        ],
    ];

    /**
     * @var array<string, array{canonical: string, variants: list<string>}>
     */
    private const MERGED_QUESTION_VARIANTS = [
        'Jemur Wonosari' => [
            'canonical' => 'Bagaimana cara melihat jadwal penyaluran bantuan di {wilayah}?',
            'variants' => [
                'Kapan bantuan disalurkan di {wilayah}?',
                'Di mana saya bisa mengetahui jadwal pencairan bantuan di {wilayah}?',
            ],
        ],
        'Wonokromo' => [
            'canonical' => 'Bagaimana cara memeriksa data penerima bantuan di {wilayah}?',
            'variants' => [
                'Bagaimana saya mengecek status sebagai penerima bantuan di {wilayah}?',
                'Cara melihat apakah saya terdaftar menerima bantuan di {wilayah}?',
            ],
        ],
    ];

    /**
     * @var list<string>
     */
    private const DEMO_WILAYAH = [
        'Siwalankerto',
        'Wonokromo',
        'Ketintang',
        'Jemur Wonosari',
        'Darmo',
        'Rungkut Menanggal',
        'Medokan Ayu',
        'Songgokerto',
        'Sisir',
        'Temas',
    ];

    public function run(): void
    {
        foreach (self::GLOBAL_FAQS as [$question, $answer]) {
            $this->seedPublishedFaq(null, $question, $answer);
        }

        $wilayahs = DB::table('wilayah')
            ->whereIn('kelurahan_desa', self::DEMO_WILAYAH)
            ->get(['id', 'kelurahan_desa']);

        foreach ($wilayahs as $wilayah) {
            $wilayahId = (int) $wilayah->id;
            $wilayahName = $wilayah->kelurahan_desa;
            $seededFaqs = [];

            foreach (self::REGIONAL_FAQS as [$question, $answer]) {
                $question = str_replace('{wilayah}', $wilayahName, $question);
                $answer = str_replace('{wilayah}', $wilayahName, $answer);
                $seededFaqs[$question] = $this->seedPublishedFaq($wilayahId, $question, $answer);
            }

            $pendingQuestion = "Apakah ada informasi terbaru tentang perubahan jadwal bantuan di {$wilayahName}?";
            Faq::query()->firstOrCreate(
                [
                    'id_wilayah' => $wilayahId,
                    'pertanyaan' => $pendingQuestion,
                ],
                [
                    'sumber' => 'warga',
                    'status' => 'menunggu_tanggapan',
                ]
            );

            $variantGroup = self::MERGED_QUESTION_VARIANTS[$wilayahName] ?? null;

            if ($variantGroup === null) {
                continue;
            }

            $canonicalQuestion = str_replace('{wilayah}', $wilayahName, $variantGroup['canonical']);
            $canonicalFaq = $seededFaqs[$canonicalQuestion] ?? throw new LogicException(
                "The canonical FAQ for {$wilayahName} is missing from the regional FAQ definitions."
            );

            foreach ($variantGroup['variants'] as $variantQuestion) {
                $variantQuestion = str_replace('{wilayah}', $wilayahName, $variantQuestion);
                Faq::query()->firstOrCreate(
                    [
                        'id_wilayah' => $wilayahId,
                        'pertanyaan' => $variantQuestion,
                    ],
                    [
                        'merged_into_id' => $canonicalFaq->id,
                        'jawaban' => $canonicalFaq->jawaban,
                        'sumber' => 'warga',
                        'status' => 'published',
                        'diterbitkan_pada' => now(),
                    ]
                );
            }
        }
    }

    private function seedPublishedFaq(?int $wilayahId, string $question, string $answer): Faq
    {
        return Faq::query()->firstOrCreate(
            [
                'id_wilayah' => $wilayahId,
                'pertanyaan' => $question,
            ],
            [
                'jawaban' => $answer,
                'sumber' => 'admin',
                'status' => 'published',
                'diterbitkan_pada' => now(),
            ]
        );
    }
}
