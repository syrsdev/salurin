<x-dashboard-layout>
    <x-slot name="title">Kelola Wilayah</x-slot>
    <x-slot name="breadcrumb">Kelola Wilayah</x-slot>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kelola Wilayah</h1>
            <p class="mt-1 text-sm text-slate-500">Tambah, ubah, dan hapus data wilayah operasional.</p>
        </div>
        <a href="{{ route('wilayah.create') }}"
            class="inline-flex justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
            + Tambah Wilayah
        </a>
    </div>

    @if (session('success'))
        <div role="status" class="mt-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div role="alert" class="mt-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('wilayah.index') }}"
            class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:flex-row">
            <label class="sr-only" for="cari">Cari wilayah</label>
            <input id="cari" name="cari" value="{{ $cari }}" placeholder="Cari desa, kecamatan, kabupaten, atau provinsi..."
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:ring-blue-600">
            <button type="submit"
                class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Cari
            </button>
            @if ($cari !== '')
                <a href="{{ route('wilayah.index') }}"
                    class="rounded-lg px-3 py-2 text-center text-sm text-slate-600 hover:bg-slate-100">
                    Reset
                </a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3">Kelurahan/Desa</th>
                        <th scope="col" class="px-5 py-3">Kecamatan</th>
                        <th scope="col" class="px-5 py-3">Kabupaten/Kota</th>
                        <th scope="col" class="px-5 py-3">Provinsi</th>
                        <th scope="col" class="px-5 py-3">RW / RT</th>
                        <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($wilayah as $item)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $item->kelurahan_desa }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $item->kecamatan }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $item->kabupaten_kota }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $item->provinsi }}</td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $item->rw ?? '—' }} / {{ $item->rt ?? '—' }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('wilayah.edit', $item->id) }}"
                                        class="rounded-md border border-blue-200 px-3 py-1.5 font-medium text-blue-700 hover:bg-blue-50">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('wilayah.destroy', $item->id) }}"
                                        onsubmit="return confirm('Hapus wilayah ini? Wilayah yang masih digunakan tidak dapat dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="rounded-md border border-red-200 px-3 py-1.5 font-medium text-red-700 hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                Belum ada wilayah yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $wilayah->links() }}</div>
    </div>
</x-dashboard-layout>
