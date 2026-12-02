<div class="flex flex-col h-full">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 border-b min-h-16 border-white/10">
        <span class="flex items-center justify-center w-10 h-10 text-white shrink-0 rounded-xl bg-white/15">
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3 10h18M5 10v9m4-9v9m6-9v9m4-9v9M3 21h18M12 3 3 8h18l-9-5Z" />
            </svg>
        </span>
        <span class="min-w-0">
            <span class="block text-sm font-bold tracking-wide truncate">Salurin</span>
            <span class="mt-0.5 block text-[10px] text-blue-200">Transparansi Bantuan Sosial</span>
        </span>
    </a>
    @if (auth()->user()->role != 'admin')
        <div class="px-3 pt-5">
            <div class="rounded-lg border border-white/10 bg-white/[0.04] px-3 py-3">
                <p class="text-[9px] font-semibold uppercase tracking-wider text-blue-200">Wilayah operasional</p>
                <p class="mt-1.5 text-xs font-semibold text-white">
                    {{ $wilayahOperasional ? 'Desa/Kelurahan ' . $wilayahOperasional->kelurahan_desa : 'Wilayah belum diatur' }}
                </p>
                @if ($wilayahOperasional)
                    <p class="mt-1 text-[10px] text-blue-200">Kecamatan {{ $wilayahOperasional->kecamatan }}</p>
                @endif
            </div>
        </div>
    @endif

    <nav class="flex-1 px-3 mt-6" aria-label="Menu ruang kerja">
        <p class="px-2 text-[9px] font-semibold uppercase tracking-wider text-blue-200">Ruang kerja</p>
        <div class="mt-2 space-y-1">
            <a href="{{ route('dashboard') }}" @click="sidebarOpen = false" @class([
                'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                'bg-blue-800 text-white shadow-sm' => request()->routeIs('dashboard'),
                'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                    'dashboard'),
            ])
                @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" aria-hidden="true">
                    <rect x="4" y="4" width="6" height="6" rx="1" />
                    <rect x="14" y="4" width="6" height="6" rx="1" />
                    <rect x="4" y="14" width="6" height="6" rx="1" />
                    <rect x="14" y="14" width="6" height="6" rx="1" />
                </svg>
                <span>Dashboard</span>
            </a>
            @if (auth()->user()->role == 'kepala_desa')
                <a href="{{ route('persetujuan-penerima.page') }}" x-on:click="sidebarOpen = false"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                        'bg-blue-800 text-white shadow-sm' => request()->routeIs(
                            'persetujuan-penerima.page'),
                        'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                            'persetujuan-penerima.page'),
                    ]) @if (request()->routeIs('persetujuan-penerima.page')) aria-current="page" @endif>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 7h8m-8 4h8m-8 4h5M5 3h14a2 2 0 0 1 2 2v14l-4-2H7l-4 2V5a2 2 0 0 1 2-2Z" />
                    </svg>
                    <span>Persetujuan Data</span>
                </a>
                <a href="{{ route('audit-trail.index') }}" x-on:click="sidebarOpen = false" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                    'bg-blue-800 text-white shadow-sm' => request()->routeIs('audit-trail.*'),
                    'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                        'audit-trail.*'),
                ])
                    @if (request()->routeIs('audit-trail.*')) aria-current="page" @endif>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M4 4h16v16H4zM8 8h8M8 12h5M8 16h3M17 12v4" />
                    </svg>
                    <span>Audit Trail</span>
                </a>
                <a href="{{ route('kades.pengaduan.index') }}" x-on:click="sidebarOpen = false"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                        'bg-blue-800 text-white shadow-sm' => request()->routeIs(
                            'kades.pengaduan.*'),
                        'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                            'kades.pengaduan.*'),
                    ])>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v12H8l-4 3V5Z" />
                    </svg>
                    <span>Pengaduan Diteruskan</span>
                </a>
            @endif

            @if (auth()->user()->role == 'petugas')
                <a href="{{ route('penerima.index') }}" x-on:click="sidebarOpen = false" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                    'bg-blue-800 text-white shadow-sm' => request()->routeIs('penerima.*'),
                    'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                        'penerima.*'),
                ])
                    @if (request()->routeIs('penerima.*')) aria-current="page" @endif>

                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <circle cx="9" cy="8" r="3" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.8" />
                    </svg>

                    <span>Data Penerima</span>
                </a>

                <a href="{{ route('jenis-bantuan.index') }}" @click="sidebarOpen = false" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                    'bg-blue-800 text-white shadow-sm' => request()->routeIs('jenis-bantuan.*'),
                    'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                        'jenis-bantuan.*'),
                ])>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 5 9 5 9-5" />
                    </svg>
                    <span>Jenis Bantuan</span>
                </a>


                <a href="{{ route('periode.page') }}" x-on:click="sidebarOpen = false" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                    'bg-blue-800 text-white shadow-sm' => request()->routeIs('periode.*'),
                    'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                        'periode.*'),
                ])
                    @if (request()->routeIs('periode.*')) aria-current="page" @endif>

                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7 3v4M17 3v4M3 10h18M8 14h3M8 17h3" />
                    </svg>

                    <span>Kelola Periode</span>
                </a>


                <a href="{{ route('penyaluran.page') }}" x-on:click="sidebarOpen = false"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                        'bg-blue-800 text-white shadow-sm' => request()->routeIs('penyaluran.*'),
                        'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                            'penyaluran.*'),
                    ]) @if (request()->routeIs('penyaluran.*')) aria-current="page" @endif>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M5 4h14a2 2 0 0 1 2 2v14l-4-2H7a2 2 0 0 1-2-2V4Zm4 5h6m-6 4h4" />
                    </svg>
                    <span>Penyaluran Bantuan</span>
                </a>

                <a href="{{ route('dashboard.pengaduan.index') }}" x-on:click="sidebarOpen = false"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                        'bg-blue-800 text-white shadow-sm' => request()->routeIs(
                            'dashboard.pengaduan.*'),
                        'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                            'dashboard.pengaduan.*'),
                    ]) @if (request()->routeIs('dashboard.pengaduan.*')) aria-current="page" @endif>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v12H8l-4 3V5Z" />
                    </svg>
                    <span class="flex-1">Pengaduan Masuk</span>
                    @if ($pengaduanBaru > 0)
                        <span
                            class="rounded bg-blue-800 px-1.5 py-0.5 text-[9px] font-semibold text-blue-100">{{ $pengaduanBaru }}</span>
                    @endif
                </a>
            @endif
            @if (in_array(auth()->user()->role, ['petugas', 'kepala_desa'], true))
                <a href="{{ route('dashboard.faq.index') }}" x-on:click="sidebarOpen = false"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                        'bg-blue-800 text-white shadow-sm' => request()->routeIs('dashboard.faq.*'),
                        'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                            'dashboard.faq.*'),
                    ]) @if (request()->routeIs('dashboard.faq.*')) aria-current="page" @endif>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 9h8m-8 4h5m-8 8 3.5-3H19a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                    </svg>
                    <span>Kelola FAQ Wilayah</span>
                </a>
            @endif
            @if (auth()->user()->role == 'admin')
                <a href="{{ route('akun.index') }}" x-on:click="sidebarOpen = false" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                    'bg-blue-800 text-white shadow-sm' => request()->routeIs('akun.*'),
                    'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                        'akun.*'),
                ])>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <circle cx="9" cy="8" r="3" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.8" />
                    </svg>
                    <span>Kelola Akun</span>
                </a>
                <a href="{{ route('wilayah.index') }}" x-on:click="sidebarOpen = false" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                    'bg-blue-800 text-white shadow-sm' => request()->routeIs('wilayah.*'),
                    'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                        'wilayah.*'),
                ]) @if (request()->routeIs('wilayah.*')) aria-current="page" @endif>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 10h18M5 10v9m4-9v9m6-9v9m4-9v9M3 21h18M12 3 3 8h18l-9-5Z" />
                    </svg>
                    <span>Kelola Wilayah</span>
                </a>
                <a href="{{ route('admin.dashboard.access') }}" x-on:click="sidebarOpen = false"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                        'bg-blue-800 text-white shadow-sm' => request()->routeIs(
                            'admin.dashboard.access'),
                        'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                            'admin.dashboard.access'),
                    ])>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Zm-3 9 2 2 4-4" />
                    </svg>
                    <span>Hak Akses</span>
                </a>
                <a href="{{ route('admin.dashboard.faq.index') }}" x-on:click="sidebarOpen = false"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold transition',
                        'bg-blue-800 text-white shadow-sm' => request()->routeIs(
                            'admin.dashboard.faq.*'),
                        'text-blue-100 hover:bg-white/10 hover:text-white' => !request()->routeIs(
                            'admin.dashboard.faq.*'),
                    ]) @if (request()->routeIs('admin.dashboard.faq.*')) aria-current="page" @endif>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 9h8m-8 4h5m-8 8 3.5-3H19a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                    </svg>
                    <span>Review FAQ</span>
                </a>
            @endif
        </div>
    </nav>

    <div class="p-3 border-t border-white/10">
        <div class="flex items-center gap-2.5 rounded-lg px-2 py-2">
            <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-[10px] font-bold text-blue-900">
                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 2)) }}
            </span>
            <span class="flex-1 min-w-0">
                <span class="block truncate text-[11px] font-semibold text-white">{{ Auth::user()->name }}</span>
                <span
                    class="mt-0.5 block truncate text-[9px] text-blue-200">{{ auth()->user()->role === 'kepala_desa' ? 'Kepala Desa' : (auth()->user()->role === 'admin' ? 'Administrator' : 'Petugas Desa/Kelurahan') }}</span>
            </span>
            <a href="{{ route('profile.edit') }}"
                class="p-1 text-blue-200 rounded hover:bg-white/10 hover:text-white" aria-label="Buka profil">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    aria-hidden="true">
                    <circle cx="12" cy="12" r="3" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m19.4 15 .1.1a1.7 1.7 0 0 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 0 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 0 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 0 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 0 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 0 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 0 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 0 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z" />
                </svg>
            </a>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="px-2">
            @csrf
            <button type="submit"
                class="w-full mt-3 rounded-lg px-2 py-1.5 text-left text-[10px]  bg-red-600 hover:bg-red-700 text-white">
                Keluar
            </button>
        </form>
    </div>
</div>
