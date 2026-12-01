<x-dashboard-layout>
    <x-slot name="title">{{ $dashboardTitle }}</x-slot>

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">{{ $dashboardTitle }}</h1>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Pantau pengajuan penerima dan perkembangan bantuan di {{ $scopeName }}.
            </p>
        </div>
        <div class="sm:pt-1 sm:text-right">
            <p class="text-[10px] text-slate-500">Data diperbarui</p>
            <p class="mt-0.5 text-[11px] font-medium text-slate-700">
                {{ $updatedAt->translatedFormat('d F Y') }} · {{ $updatedAt->format('H.i') }} WIB
            </p>
        </div>
    </div>

    <section class="mt-6" aria-labelledby="recipient-summary">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="recipient-summary" class="text-sm font-bold text-slate-900">Status data penerima</h2>
            <p class="text-[10px] font-medium text-slate-500">{{ $scopeName }}</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.metric-card
                title="Total Data Penerima"
                :value="$recipientTotal"
                unit="penerima"
                detail="Seluruh status"
                note="Data penerima di {{ $scopeName }}"
                tone="blue"
                icon="users"
            />
            <x-dashboard.metric-card
                title="Menunggu Persetujuan"
                :value="$recipientPending"
                unit="pengajuan"
                detail="Perlu ditinjau"
                note="Pengajuan yang belum diputuskan"
                tone="amber"
                icon="users"
            />
            <x-dashboard.metric-card
                title="Data Disetujui"
                :value="$recipientApproved"
                unit="penerima"
                detail="Telah disetujui"
                note="Jumlah penerima yang lolos verifikasi"
                tone="green"
                icon="users"
            />
            <x-dashboard.metric-card
                title="Data Ditolak"
                :value="$recipientRejected"
                unit="pengajuan"
                detail="Tidak disetujui"
                note="Jumlah pengajuan yang ditolak"
                tone="amber"
                icon="users"
            />
        </div>
    </section>

    {{-- Ekspor laporan penyaluran PDF dan Excel --}}
    <section class="mt-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5"
        aria-labelledby="export-report">
        <div class="mb-4">
            <h2 id="export-report" class="text-sm font-bold text-slate-900">
                Ekspor Laporan Penyaluran
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                Pilih periode untuk mengunduh laporan penyaluran bantuan dalam format PDF atau Excel.
            </p>
        </div>

        @if ($reportPeriods->isEmpty())
            <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-700">
                Belum ada periode yang tersedia untuk laporan.
            </p>
        @else
            <form action="{{ route('laporan-penyaluran.pdf') }}" method="GET"
                class="flex flex-col gap-3 sm:flex-row sm:items-end sm:flex-wrap">
                <div class="w-full sm:max-w-md">
                    <label for="periode_id" class="mb-1.5 block text-xs font-semibold text-slate-700">
                        Periode Penyaluran
                    </label>
                    <select
                        name="periode_id"
                        id="periode_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Pilih periode</option>
                        @foreach ($reportPeriods as $period)
                            <option value="{{ $period->id }}">
                                {{ $period->nama_periode }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tombol unduh PDF --}}
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" y1="15" x2="12" y2="3" />
                    </svg>
                    Unduh Laporan PDF
                </button>

                {{-- Tombol unduh Excel --}}
                <button type="submit"
                    formaction="{{ route('laporan-penyaluran.excel') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <path d="m8 13 2 3 2-3" />
                        <path d="m8 16 2-3 2 3" />
                    </svg>
                    Unduh Laporan Excel
                </button>
            </form>
        @endif
    </section>

    <section class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="pending-recipients">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
            <div>
                <h2 id="pending-recipients" class="text-sm font-bold text-slate-900">Pengajuan menunggu persetujuan</h2>
                <p class="mt-1 text-[10px] text-slate-500">Pengajuan terbaru dari wilayah {{ $scopeName }}.</p>
            </div>
            <a href="{{ route('persetujuan-penerima.page') }}"
                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-blue-700">
                Tinjau pengajuan
            </a>
        </div>

        @if ($pendingRecipients->isEmpty())
            <p class="px-5 py-8 text-center text-xs text-slate-500">Tidak ada pengajuan yang menunggu persetujuan.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($pendingRecipients as $pendingRecipient)
                    <div class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div>
                            <p class="text-xs font-semibold text-slate-800">{{ $pendingRecipient->nama_lengkap }}</p>
                            <p class="mt-1 text-[10px] text-slate-500">{{ $pendingRecipient->alamat ?: 'Alamat belum tersedia' }}</p>
                        </div>
                        <x-dashboard.status-badge status="Menunggu" />
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <x-dashboard.recent-activities
        class="mt-5"
        title="Aktivitas terbaru"
        description="Perubahan data penerima, penyaluran, dan pengaduan di wilayah Anda."
        :activities="$recentActivities"
    />

    <footer class="mt-5 text-[10px] text-slate-500">
        Sistem Bansos · {{ $scopeName }} · Kepala Desa
    </footer>
</x-dashboard-layout>
