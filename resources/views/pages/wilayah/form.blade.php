<x-dashboard-layout>
    @php
        $editing = $wilayah !== null;
    @endphp
    <x-slot name="title">{{ $editing ? 'Edit' : 'Tambah' }} Wilayah</x-slot>
    <x-slot name="breadcrumb">Kelola Wilayah / {{ $editing ? 'Edit' : 'Tambah' }}</x-slot>

    <div class="mb-6">
        <a href="{{ route('wilayah.index') }}" class="text-sm font-medium text-blue-700 hover:underline">
            ← Kembali ke Kelola Wilayah
        </a>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">{{ $editing ? 'Edit' : 'Tambah' }} Wilayah</h1>
        <p class="mt-1 text-sm text-slate-500">Isi data administrasi wilayah secara lengkap.</p>
    </div>

    <form method="POST" action="{{ $editing ? route('wilayah.update', $wilayah->id) : route('wilayah.store') }}"
        class="max-w-3xl space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="provinsi" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Provinsi <span class="text-red-600">*</span>
                </label>
                <input id="provinsi" type="text" name="provinsi" required maxlength="100"
                    value="{{ old('provinsi', $wilayah->provinsi ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                @error('provinsi')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="kabupaten_kota" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Kabupaten/Kota <span class="text-red-600">*</span>
                </label>
                <input id="kabupaten_kota" type="text" name="kabupaten_kota" required maxlength="100"
                    value="{{ old('kabupaten_kota', $wilayah->kabupaten_kota ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                @error('kabupaten_kota')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="kecamatan" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Kecamatan <span class="text-red-600">*</span>
                </label>
                <input id="kecamatan" type="text" name="kecamatan" required maxlength="100"
                    value="{{ old('kecamatan', $wilayah->kecamatan ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                @error('kecamatan')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="kelurahan_desa" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    Kelurahan/Desa <span class="text-red-600">*</span>
                </label>
                <input id="kelurahan_desa" type="text" name="kelurahan_desa" required maxlength="100"
                    value="{{ old('kelurahan_desa', $wilayah->kelurahan_desa ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                @error('kelurahan_desa')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="rw" class="mb-1.5 block text-sm font-semibold text-slate-700">RW</label>
                <input id="rw" type="text" name="rw" maxlength="5"
                    value="{{ old('rw', $wilayah->rw ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                @error('rw')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="rt" class="mb-1.5 block text-sm font-semibold text-slate-700">RT</label>
                <input id="rt" type="text" name="rt" maxlength="5"
                    value="{{ old('rt', $wilayah->rt ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:ring-blue-600">
                @error('rt')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5">
            <button type="submit"
                class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                {{ $editing ? 'Simpan Perubahan' : 'Tambah Wilayah' }}
            </button>
            <a href="{{ route('wilayah.index') }}"
                class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
        </div>
    </form>
</x-dashboard-layout>
