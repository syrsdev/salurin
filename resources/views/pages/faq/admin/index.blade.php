<x-dashboard-layout>
    <x-slot name="title">Review FAQ</x-slot>

    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Review dan Publikasi FAQ</h1>
            <p class="mt-1 text-sm text-slate-500">
                Tinjau jawaban dari petugas wilayah. Hanya FAQ yang diterbitkan Admin tampil ke publik.
            </p>
        </div>
        <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">{{ $faqs->total() }} grup
            FAQ</span>
    </div>

    @if (session('success'))
        <div role="status" class="mt-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold">Periksa kembali formulir.</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="font-bold text-slate-900">Terbitkan FAQ baru</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih FAQ umum atau tetapkan satu desa/kelurahan.</p>

        <form method="POST" action="{{ route('admin.dashboard.faq.store') }}" class="mt-5 grid gap-4">
            @csrf
            <div class="w-full">
                <label for="new-faq-wilayah" class="mb-1.5 block text-sm font-semibold text-slate-700">Cakupan</label>
                <select id="new-faq-wilayah" name="id_wilayah"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                    <option value="">FAQ umum</option>
                    @foreach ($wilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected((string) old('id_wilayah') === (string) $wilayah->id)>
                            {{ $wilayah->kelurahan_desa }} — {{ $wilayah->kecamatan }}
                        </option>
                    @endforeach
                </select>
                @error('id_wilayah')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="new-faq-question"
                    class="mb-1.5 block text-sm font-semibold text-slate-700">Pertanyaan</label>
                <input id="new-faq-question" name="pertanyaan" value="{{ old('pertanyaan') }}" required maxlength="500"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div>
                <label for="new-faq-answer" class="mb-1.5 block text-sm font-semibold text-slate-700">Jawaban</label>
                <textarea id="new-faq-answer" name="jawaban" rows="4" required maxlength="5000"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">{{ old('jawaban') }}</textarea>
            </div>
            <button type="submit"
                class="w-fit rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                Terbitkan FAQ
            </button>
        </form>
    </section>

    <section class="mt-7 space-y-4" aria-label="Daftar FAQ untuk ditinjau">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Semua FAQ dan permintaan warga</h2>
            <p class="mt-1 text-sm text-slate-500">Permintaan warga belum tampil di publik sampai petugas menjawab dan
                Admin menerbitkannya.</p>
        </div>

        <form method="GET" action="{{ route('admin.dashboard.faq.index') }}"
            class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="faq-region-filter" class="mb-1.5 block text-sm font-semibold text-slate-700">Filter
                    wilayah</label>
                <select id="faq-region-filter" name="wilayah"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                    <option value="">Semua wilayah</option>
                    @foreach ($wilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected($selectedWilayahId === (int) $wilayah->id)>
                            {{ $wilayah->kelurahan_desa }} — {{ $wilayah->kecamatan }}
                        </option>
                    @endforeach
                </select>
                @error('wilayah')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit"
                    class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    Terapkan filter
                </button>
                @if ($selectedWilayahId !== null)
                    <a href="{{ route('admin.dashboard.faq.index') }}"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Hapus filter
                    </a>
                @endif
            </div>
        </form>

        @forelse ($faqs as $faq)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                {{ \App\Models\Faq::STATUS[$faq->status] ?? $faq->status }}
                            </span>
                            <span class="text-xs text-slate-500">
                                {{ $faq->sumber === 'warga'
                                    ? 'Usulan warga'
                                    : ($faq->sumber === 'admin'
                                        ? 'Admin'
                                        : ($faq->status === 'draft'
                                            ? 'Draf petugas/kepala desa'
                                            : 'FAQ petugas/kepala desa')) }}
                            </span>
                            <span class="text-xs text-slate-500">
                                {{ $faq->wilayah ? $faq->wilayah->kelurahan_desa . ' — ' . $faq->wilayah->kecamatan : 'FAQ Umum' }}
                            </span>
                        </div>
                        <h3 class="mt-3 font-semibold text-slate-900">{{ $faq->pertanyaan }}</h3>
                        @if ($faq->mergedFaqs->isNotEmpty())
                            <div class="mt-3 rounded-lg border border-blue-100 bg-blue-50 p-3">
                                <p class="text-xs font-semibold text-blue-900">
                                    {{ $faq->mergedFaqs->count() + 1 }} pertanyaan tergabung
                                </p>
                                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-blue-900">
                                    @foreach ($faq->mergedFaqs as $mergedFaq)
                                        <li>{{ $mergedFaq->pertanyaan }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">
                            Dibuat oleh
                            {{ $faq->sumber === 'warga' ? 'Warga' : $faq->pembuat?->name ?? 'Pengguna tidak tersedia' }}
                            @if ($faq->penjawab)
                                · Dijawab oleh {{ $faq->penjawab->name }}
                            @endif
                        </p>
                        @if ($faq->jawaban)
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $faq->jawaban }}
                            </p>
                        @endif
                        @if ($faq->catatan_admin)
                            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Catatan sebelumnya:
                                {{ $faq->catatan_admin }}</p>
                        @endif
                    </div>
                    <time class="shrink-0 text-xs text-slate-500">{{ $faq->updated_at?->format('d-m-Y H:i') }}</time>
                </div>

                @if ($faq->status === 'menunggu_review')
                    <div class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-end">
                        <form method="POST" action="{{ route('admin.dashboard.faq.publish', $faq) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800">
                                Tinjau dan Terbitkan
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.dashboard.faq.return', $faq) }}"
                            class="grid flex-1 gap-2 sm:grid-cols-[1fr_auto]">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="review-note-{{ $faq->id }}" class="sr-only">Catatan perbaikan</label>
                                <input id="review-note-{{ $faq->id }}" name="catatan_admin" maxlength="1000"
                                    placeholder="Catatan perbaikan (opsional)"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                            </div>
                            <button type="submit"
                                class="rounded-lg border border-amber-300 px-4 py-2.5 text-sm font-semibold text-amber-800 hover:bg-amber-50">
                                Kembalikan ke Petugas
                            </button>
                        </form>
                    </div>
                @elseif ($faq->status === 'published')
                    <details class="mt-4 border-t border-slate-100 pt-4">
                        <summary class="cursor-pointer text-sm font-semibold text-blue-700">Ubah FAQ terbit</summary>
                        <form method="POST" action="{{ route('admin.dashboard.faq.update', $faq) }}"
                            class="mt-4 grid gap-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="edit-wilayah-{{ $faq->id }}"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Cakupan</label>
                                <select id="edit-wilayah-{{ $faq->id }}" name="id_wilayah"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                                    <option value="">FAQ umum</option>
                                    @foreach ($wilayahOptions as $wilayah)
                                        <option value="{{ $wilayah->id }}" @selected((int) $faq->id_wilayah === (int) $wilayah->id)>
                                            {{ $wilayah->kelurahan_desa }} — {{ $wilayah->kecamatan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="edit-question-{{ $faq->id }}"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Pertanyaan</label>
                                <input id="edit-question-{{ $faq->id }}" name="pertanyaan"
                                    value="{{ $faq->pertanyaan }}" required maxlength="500"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                            </div>
                            <div>
                                <label for="edit-answer-{{ $faq->id }}"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Jawaban</label>
                                <textarea id="edit-answer-{{ $faq->id }}" name="jawaban" rows="3" required maxlength="5000"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">{{ $faq->jawaban }}</textarea>
                            </div>
                            <button type="submit"
                                class="w-fit rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Simpan Perubahan
                            </button>
                        </form>
                    </details>
                @elseif ($faq->status === 'menunggu_tanggapan')
                    <p class="mt-4 border-t border-slate-100 pt-4 text-sm text-amber-700">Menunggu tanggapan petugas
                        wilayah.</p>
                @elseif ($faq->status === 'draft')
                    <p class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-500">Draf belum diajukan oleh
                        petugas untuk ditinjau.</p>
                @endif
            </article>
        @empty
            <div
                class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada FAQ atau pertanyaan warga.
            </div>
        @endforelse

        @if ($faqs->hasPages())
            <div>{{ $faqs->links() }}</div>
        @endif
    </section>
</x-dashboard-layout>
