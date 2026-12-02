<x-dashboard-layout>
    <x-slot name="title">Kelola FAQ Wilayah</x-slot>

    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola FAQ Wilayah</h1>
            <p class="mt-1 text-sm text-slate-500">
                Jawab pertanyaan warga dan ajukan FAQ wilayah kepada Admin untuk ditinjau.
            </p>
        </div>
        <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
            {{ auth()->user()->wilayah?->kelurahan_desa ?? 'Wilayah belum diatur' }}
        </span>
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
        <h2 class="font-bold text-slate-900">Buat draf FAQ wilayah</h2>
        <p class="mt-1 text-sm text-slate-500">FAQ baru disimpan sebagai draf. Ajukan untuk ditinjau Admin sebelum tampil ke publik.</p>

        <form method="POST" action="{{ route('dashboard.faq.store') }}" class="mt-5 grid gap-4">
            @csrf
            <div>
                <label for="new-question" class="mb-1.5 block text-sm font-semibold text-slate-700">Pertanyaan</label>
                <input id="new-question" name="pertanyaan" value="{{ old('pertanyaan') }}" required maxlength="500"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
            </div>
            <div>
                <label for="new-answer" class="mb-1.5 block text-sm font-semibold text-slate-700">Jawaban</label>
                <textarea id="new-answer" name="jawaban" rows="4" required maxlength="5000"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">{{ old('jawaban') }}</textarea>
            </div>
            <button type="submit"
                class="w-fit rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                Simpan sebagai Draf
            </button>
        </form>
    </section>

    <section class="mt-7 space-y-4" aria-label="Pertanyaan dan FAQ wilayah">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Pertanyaan dan FAQ wilayah</h2>
                <p class="mt-1 text-sm text-slate-500">Pertanyaan warga hanya terlihat oleh petugas wilayah dan Admin sampai diterbitkan.</p>
            </div>
            <span class="text-xs text-slate-500">{{ $faqs->total() }} data</span>
        </div>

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
                                    : ($faq->status === 'draft' ? 'Draf petugas/kepala desa' : 'FAQ petugas/kepala desa') }}
                            </span>
                        </div>
                        <h3 class="mt-3 font-semibold text-slate-900">{{ $faq->pertanyaan }}</h3>
                        @if ($faq->catatan_admin)
                            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                                Catatan Admin: {{ $faq->catatan_admin }}
                            </p>
                        @endif
                    </div>
                    <time class="shrink-0 text-xs text-slate-500">{{ $faq->updated_at?->format('d-m-Y H:i') }}</time>
                </div>

                @if ($faq->sumber === 'warga' && $faq->status === 'menunggu_tanggapan')
                    <form method="POST" action="{{ route('dashboard.faq.answer', $faq) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4">
                        @csrf
                        @method('PATCH')
                        <label for="answer-{{ $faq->id }}" class="text-sm font-semibold text-slate-700">Jawaban petugas</label>
                        <textarea id="answer-{{ $faq->id }}" name="jawaban" rows="4" required maxlength="5000"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600"></textarea>
                        <button type="submit" class="w-fit rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                            Kirim ke Admin untuk Ditinjau
                        </button>
                    </form>
                @elseif ($faq->sumber === 'internal' && $faq->status === 'draft')
                    <div class="mt-4 grid gap-3 border-t border-slate-100 pt-4">
                        <form method="POST" action="{{ route('dashboard.faq.update', $faq) }}" class="grid gap-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="question-{{ $faq->id }}" class="mb-1.5 block text-sm font-semibold text-slate-700">Pertanyaan</label>
                                <input id="question-{{ $faq->id }}" name="pertanyaan" value="{{ $faq->pertanyaan }}" required maxlength="500"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                            </div>
                            <div>
                                <label for="draft-answer-{{ $faq->id }}" class="mb-1.5 block text-sm font-semibold text-slate-700">Jawaban</label>
                                <textarea id="draft-answer-{{ $faq->id }}" name="jawaban" rows="3" required maxlength="5000"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">{{ $faq->jawaban }}</textarea>
                            </div>
                            <button type="submit" class="w-fit rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Simpan Perubahan
                            </button>
                        </form>
                        <form method="POST" action="{{ route('dashboard.faq.submit', $faq) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                                Ajukan ke Admin
                            </button>
                        </form>
                    </div>
                @else
                    @if ($faq->jawaban)
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $faq->jawaban }}</p>
                    @endif
                    @if ($faq->status === 'menunggu_review')
                        <p class="mt-3 text-xs text-blue-700">Menunggu tinjauan Admin sebelum dipublikasikan.</p>
                    @elseif ($faq->status === 'published')
                        <p class="mt-3 text-xs text-green-700">FAQ ini sudah tampil di halaman publik.</p>
                    @endif
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada pertanyaan warga atau draf FAQ di wilayah ini.
            </div>
        @endforelse

        @if ($faqs->hasPages())
            <div>{{ $faqs->links() }}</div>
        @endif
    </section>
</x-dashboard-layout>
