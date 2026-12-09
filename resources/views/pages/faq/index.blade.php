<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FAQ - Transparansi Bantuan Sosial</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <x-public-navbar />

    <main class="mx-auto w-full max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">FAQ Bantuan Sosial</h1>
            <p class="mt-2 text-sm text-slate-600">
                Temukan jawaban umum atau pilih wilayah untuk melihat informasi setempat.
            </p>
        </header>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="faq-filter-title">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="faq-filter-title" class="font-semibold text-slate-900">FAQ berdasarkan wilayah</h2>
                    <p class="mt-1 text-sm text-slate-500">FAQ umum selalu ditampilkan bersama FAQ wilayah yang dipilih.</p>
                </div>
                <form method="GET" action="{{ route('faq.index') }}" class="flex w-full flex-col gap-2 sm:max-w-md sm:flex-row">
                    <label class="sr-only" for="filter-wilayah">Pilih desa/kelurahan</label>
                    <select id="filter-wilayah" name="wilayah"
                        class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                        <option value="">FAQ umum saja</option>
                        @foreach ($wilayahOptions as $wilayah)
                            <option value="{{ $wilayah->id }}" @selected($wilayahId === (int) $wilayah->id)>
                                {{ $wilayah->kelurahan_desa }} — {{ $wilayah->kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                        Tampilkan
                    </button>
                </form>
            </div>
        </section>

        <section class="space-y-3" aria-label="Daftar pertanyaan yang sering diajukan">
            @forelse ($faqs as $faq)
                <details class="group rounded-xl border border-slate-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-4 p-5 font-semibold text-slate-900">
                        <span>
                            {{ $faq->pertanyaan }}
                            <span class="mt-2 block text-xs font-medium text-blue-700">
                                {{ $faq->wilayah
                                    ? $faq->wilayah->kelurahan_desa . ' — ' . $faq->wilayah->kecamatan
                                    : 'FAQ Umum' }}
                            </span>
                        </span>
                        <span aria-hidden="true" class="shrink-0 text-lg text-slate-400 transition group-open:rotate-45">+</span>
                    </summary>
                    <div class="border-t border-slate-100 px-5 py-4 text-sm leading-6 text-slate-700">
                        {{ $faq->jawaban }}
                        @if ($faq->mergedFaqs->isNotEmpty())
                            <details class="mt-4 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3">
                                <summary class="cursor-pointer text-sm font-semibold text-blue-800">
                                    Pertanyaan sejenis ({{ $faq->mergedFaqs->count() }})
                                </summary>
                                <ul class="mt-3 list-inside list-disc space-y-2 text-sm text-slate-700">
                                    @foreach ($faq->mergedFaqs as $mergedFaq)
                                        <li>{{ $mergedFaq->pertanyaan }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                </details>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
                    <p class="font-semibold text-slate-800">Belum ada FAQ untuk ditampilkan.</p>
                    <p class="mt-1 text-sm text-slate-500">Anda tetap dapat mengirim pertanyaan kepada petugas wilayah.</p>
                </div>
            @endforelse
        </section>

        @if ($faqs->hasPages())
            <div>{{ $faqs->links() }}</div>
        @endif

        <section class="rounded-xl border border-blue-100 bg-blue-50/60 p-5 sm:p-7" aria-labelledby="request-faq-title">
            <div class="max-w-2xl">
                <h2 id="request-faq-title" class="text-lg font-bold text-slate-900">Belum menemukan jawabannya?</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">
                    Kirim pertanyaan dan pilih wilayah. Petugas atau Kepala Desa wilayah tersebut akan menyiapkan jawaban.
                    Admin meninjau jawaban sebelum dipublikasikan.
                </p>
            </div>

            <form method="POST" action="{{ route('faq.requests.store') }}" class="mt-5 grid gap-4">
                @csrf
                <div>
                    <label for="request-wilayah" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Desa/Kelurahan <span class="text-red-600">*</span>
                    </label>
                    <select id="request-wilayah" name="id_wilayah" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600 sm:max-w-xl">
                        <option value="">-- Pilih desa/kelurahan --</option>
                        @foreach ($wilayahOptions as $wilayah)
                            <option value="{{ $wilayah->id }}" @selected((string) old('id_wilayah', $wilayahId) === (string) $wilayah->id)>
                                {{ $wilayah->kelurahan_desa }} — {{ $wilayah->kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_wilayah')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="pertanyaan" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        Pertanyaan <span class="text-red-600">*</span>
                    </label>
                    <textarea id="pertanyaan" name="pertanyaan" rows="4" required maxlength="500"
                        placeholder="Tuliskan pertanyaan tentang bantuan sosial..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">{{ old('pertanyaan') }}</textarea>
                    @error('pertanyaan')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <button type="submit"
                        class="w-fit rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                        Kirim Pertanyaan
                    </button>
                    <p class="text-xs text-slate-500">Pertanyaan baru tampil setelah ditinjau Admin. Jangan cantumkan NIK, nomor KK, atau data pribadi.</p>
                </div>
            </form>
        </section>
    </main>
</body>

</html>
