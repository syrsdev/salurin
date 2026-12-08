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
        <div role="status" class="p-4 mt-5 text-sm text-green-800 border border-green-200 rounded-lg bg-green-50">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="p-4 mt-5 text-sm text-red-800 border border-red-200 rounded-lg bg-red-50">
            <p class="font-semibold">Periksa kembali formulir.</p>
            <ul class="mt-2 list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="p-5 mt-6 bg-white border shadow-sm rounded-xl border-slate-200 sm:p-6">
        <h2 class="font-bold text-slate-900">Buat draf FAQ wilayah</h2>
        <p class="mt-1 text-sm text-slate-500">FAQ baru disimpan sebagai draf. Ajukan untuk ditinjau Admin sebelum
            tampil ke publik.</p>

        <form method="POST" action="{{ route('dashboard.faq.store') }}" class="grid gap-4 mt-5">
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

    <section class="space-y-4 mt-7" aria-label="Pertanyaan dan FAQ wilayah">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Pertanyaan dan FAQ wilayah</h2>
                <p class="mt-1 text-sm text-slate-500">Pertanyaan warga hanya terlihat oleh petugas wilayah dan Admin
                    sampai diterbitkan.</p>
            </div>
            <span class="text-xs text-slate-500"> {{ $faqs->total() }} grup FAQ</span>
        </div>

        @forelse ($faqs as $faq)
            <article class="p-5 bg-white border shadow-sm rounded-xl border-slate-200">
                @php
                    $similarCandidates = $similarFaqsById[$faq->id] ?? collect();
                    $manualMergeTargets = $mergeTargetsById[$faq->id] ?? collect();
                @endphp
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                {{ \App\Models\Faq::STATUS[$faq->status] ?? $faq->status }}
                            </span>
                            <span class="text-xs text-slate-500">
                                {{ $faq->sumber === 'warga'
                                    ? 'Usulan warga'
                                    : ($faq->status === 'draft'
                                        ? 'Draf petugas/kepala desa'
                                        : 'FAQ petugas/kepala desa') }}
                            </span>
                        </div>
                        <h3 class="mt-3 font-semibold text-slate-900">{{ $faq->pertanyaan }}</h3>
                        @if ($faq->mergedFaqs->isNotEmpty())
                            <div class="p-3 mt-3 border border-blue-100 rounded-lg bg-blue-50">
                                <p class="text-xs font-semibold text-blue-900">
                                    {{ $faq->mergedFaqs->count() + 1 }} pertanyaan tergabung
                                </p>
                                <ul class="mt-2 space-y-1 text-sm text-blue-900 list-disc list-inside">
                                    @foreach ($faq->mergedFaqs as $mergedFaq)
                                        <li>{{ $mergedFaq->pertanyaan }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($faq->catatan_admin)
                            <p class="p-3 mt-3 text-sm rounded-lg bg-amber-50 text-amber-800">
                                Catatan Admin: {{ $faq->catatan_admin }}
                            </p>
                        @endif
                    </div>
                    <time class="text-xs shrink-0 text-slate-500">{{ $faq->updated_at?->format('d-m-Y H:i') }}</time>
                </div>

                @if ($similarCandidates->isNotEmpty())
                    <details class="p-4 mt-4 border rounded-lg border-amber-200 bg-amber-50">
                        <summary class="text-sm font-semibold cursor-pointer text-amber-900">
                            {{ $similarCandidates->count() }} kemungkinan duplikat atau FAQ serupa
                        </summary>
                        <p class="mt-2 text-xs text-amber-800">
                            Periksa kecocokannya. Jika digabung, status dan jawaban FAQ tujuan akan digunakan untuk
                            pertanyaan ini.
                        </p>
                        <div class="grid gap-3 mt-3">
                            @foreach ($similarCandidates as $candidate)
                                @php
                                    $sameQuestion =
                                        \App\Models\Faq::normalizeQuestion($faq->pertanyaan) ===
                                        \App\Models\Faq::normalizeQuestion($candidate->pertanyaan);
                                @endphp
                                <div class="p-3 bg-white border rounded-lg border-amber-100">
                                    <span
                                        class="text-xs font-semibold {{ $sameQuestion ? 'text-red-700' : 'text-amber-700' }}">
                                        {{ $sameQuestion ? 'Duplikat pertanyaan' : 'Kemungkinan serupa' }}
                                    </span>
                                    <p class="mt-1 text-sm font-medium text-slate-900">{{ $candidate->pertanyaan }}</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ \App\Models\Faq::STATUS[$candidate->status] ?? $candidate->status }}
                                        · {{ $candidate->sumber === 'warga' ? 'Pertanyaan warga' : 'FAQ wilayah' }}
                                    </p>
                                    @if ($candidate->jawaban)
                                        <p class="mt-2 text-sm whitespace-pre-line text-slate-600">
                                            {{ $candidate->jawaban }}</p>
                                    @endif
                                    <form method="POST" action="{{ route('dashboard.faq.merge', $faq) }}"
                                        class="mt-3">
                                        @csrf
                                        <input type="hidden" name="target_id" value="{{ $candidate->id }}">
                                        <button type="submit"
                                            class="px-3 py-2 text-xs font-semibold border rounded-lg border-amber-300 text-amber-900 hover:bg-amber-100">
                                            Gabungkan ke FAQ ini
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif

                @if ($faq->sumber === 'warga' && $faq->status === 'menunggu_tanggapan' && $manualMergeTargets->isNotEmpty())
                    <details class="p-4 mt-4 border rounded-lg border-slate-200">
                        <summary class="text-sm font-semibold cursor-pointer text-slate-700">
                            Gabungkan pertanyaan ini jika FAQ serupa sudah ada
                        </summary>
                        <p class="mt-2 text-xs text-slate-500">
                            Pilih FAQ wilayah yang seharusnya menjadi pertanyaan utama. Jawaban dan status FAQ tersebut
                            akan digunakan untuk grup.
                        </p>
                        <form method="POST" action="{{ route('dashboard.faq.merge', $faq) }}"
                            class="flex flex-col gap-3 mt-3 sm:flex-row">
                            @csrf
                            <label class="sr-only" for="manual-merge-target-{{ $faq->id }}">Pilih FAQ
                                tujuan</label>
                            <select id="manual-merge-target-{{ $faq->id }}" name="target_id" required
                                class="flex-1 min-w-0 px-3 py-2 text-sm border rounded-lg border-slate-300 focus:border-blue-600 focus:ring-blue-600">
                                <option value="">Pilih FAQ tujuan</option>
                                @foreach ($manualMergeTargets as $target)
                                    <option value="{{ $target->id }}">
                                        {{ $target->pertanyaan }} —
                                        {{ \App\Models\Faq::STATUS[$target->status] ?? $target->status }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit"
                                class="px-4 py-2 text-sm font-semibold border rounded-lg border-slate-300 text-slate-700 hover:bg-slate-50">
                                Gabungkan manual
                            </button>
                        </form>
                    </details>
                @endif

                @if ($faq->sumber === 'warga' && $faq->status === 'menunggu_tanggapan')
                    <form method="POST" action="{{ route('dashboard.faq.answer', $faq) }}"
                        class="grid gap-3 pt-4 mt-4 border-t border-slate-100">
                        @csrf
                        @method('PATCH')
                        <label for="answer-{{ $faq->id }}" class="text-sm font-semibold text-slate-700">Jawaban
                            petugas</label>
                        <textarea id="answer-{{ $faq->id }}" name="jawaban" rows="4" required maxlength="5000"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600"></textarea>
                        <button type="submit"
                            class="w-fit rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                            Kirim ke Admin untuk Ditinjau
                        </button>
                    </form>
                @elseif ($faq->sumber === 'internal' && $faq->status === 'draft')
                    <div class="grid gap-3 pt-4 mt-4 border-t border-slate-100">
                        <form method="POST" action="{{ route('dashboard.faq.update', $faq) }}" class="grid gap-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="question-{{ $faq->id }}"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Pertanyaan</label>
                                <input id="question-{{ $faq->id }}" name="pertanyaan"
                                    value="{{ $faq->pertanyaan }}" required maxlength="500"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                            </div>
                            <div>
                                <label for="draft-answer-{{ $faq->id }}"
                                    class="mb-1.5 block text-sm font-semibold text-slate-700">Jawaban</label>
                                <textarea id="draft-answer-{{ $faq->id }}" name="jawaban" rows="3" required maxlength="5000"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">{{ $faq->jawaban }}</textarea>
                            </div>
                            <button type="submit"
                                class="px-4 py-2 text-sm font-semibold border rounded-lg w-fit border-slate-300 text-slate-700 hover:bg-slate-50">
                                Simpan Perubahan
                            </button>
                        </form>
                        <form method="POST" action="{{ route('dashboard.faq.submit', $faq) }}">
                            @csrf
                            <button type="submit"
                                class="px-4 py-2 text-sm font-semibold text-white bg-blue-700 rounded-lg hover:bg-blue-800">
                                Ajukan ke Admin
                            </button>
                        </form>
                    </div>
                @else
                    @if ($faq->jawaban)
                        <p class="mt-3 text-sm leading-6 whitespace-pre-line text-slate-700">{{ $faq->jawaban }}</p>
                    @endif
                    @if ($faq->status === 'menunggu_review')
                        <p class="mt-3 text-xs text-blue-700">Menunggu tinjauan Admin sebelum dipublikasikan.</p>
                    @elseif ($faq->status === 'published')
                        <p class="mt-3 text-xs text-green-700">FAQ ini sudah tampil di halaman publik.</p>
                    @endif
                @endif
            </article>
        @empty
            <div
                class="p-8 text-sm text-center bg-white border border-dashed rounded-xl border-slate-300 text-slate-500">
                Belum ada pertanyaan warga atau draf FAQ di wilayah ini.
            </div>
        @endforelse

        @if ($faqs->hasPages())
            <div>{{ $faqs->links() }}</div>
        @endif
    </section>
</x-dashboard-layout>
