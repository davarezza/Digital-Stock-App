@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Lokasi Gudang</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Inventaris & Logistik</p>
        <h1 class="text-xl font-extrabold text-gray-900">Lokasi Gudang</h1>
    </div>
    <div class="flex items-center gap-2.5">
        <span class="hidden sm:inline-flex items-center text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-xl">
            <i class="fa-solid fa-warehouse mr-1.5"></i> Multi-Gudang Aktif
        </span>
        <button type="button" onclick="document.getElementById('add-location-box').classList.toggle('hidden')"
            class="flex items-center gap-2 bg-gray-900 hover:bg-gray-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition shadow-sm">
            <i class="fa-solid fa-plus text-xs"></i>
            Tambah Lokasi
        </button>
    </div>
</div>

{{-- Form Tambah Lokasi Ringkas (Tersembunyi Default) --}}
<div id="add-location-box" class="{{ $errors->any() ? '' : 'hidden' }} mb-6 bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
    <form action="{{ route('admin.locations.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        @csrf
        <div class="md:col-span-4">
            <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Nama Gudang / Unit <span class="text-red-400">*</span></label>
            <input type="text" name="unit_name" value="{{ old('unit_name') }}" required placeholder="Contoh: Gudang Timur"
                class="w-full px-3.5 py-2 text-sm bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
        </div>
        <div class="md:col-span-6">
            <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Alamat / Keterangan Lokasi</label>
            <input type="text" name="address" value="{{ old('address') }}" placeholder="Contoh: Jl. Raya Singosari - Lawang..."
                class="w-full px-3.5 py-2 text-sm bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
        </div>
        <div class="md:col-span-2 flex gap-2">
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition">
                Simpan
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                    <th class="text-left px-5 py-3.5 w-12">No</th>
                    <th class="text-left px-5 py-3.5">Nama Gudang / Unit</th>
                    <th class="text-left px-5 py-3.5">Alamat / Detail Lokasi</th>
                    <th class="text-center px-5 py-3.5">Variasi Item</th>
                    <th class="text-center px-5 py-3.5">Total Akumulasi Stok</th>
                    <th class="text-center px-5 py-3.5">Rincian</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($locations as $index => $location)
                <tr class="hover:bg-gray-50/60 transition">
                    <td class="px-5 py-4 text-xs text-gray-400 font-medium">
                        {{ $index + 1 }}
                    </td>

                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-gray-100 flex items-center justify-center text-gray-700 font-bold border border-gray-200 shrink-0">
                                <i class="fa-solid fa-warehouse text-xs"></i>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900">{{ $location->unit_name }}</h2>
                                <span class="text-[11px] text-gray-400">ID: #LOC-0{{ $location->id }}</span>
                            </div>
                        </div>
                    </td>

                    <td class="px-5 py-4 text-xs text-gray-600">
                        {{ $location->address ?? 'Lokasi Utama Distribusi' }}
                    </td>

                    <td class="px-5 py-4 text-center whitespace-nowrap">
                        <span class="text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-100 px-3 py-1 rounded-full">
                            {{ $location->inventories_count ?? 0 }} Produk
                        </span>
                    </td>

                    <td class="px-5 py-4 text-center whitespace-nowrap">
                        <span class="text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1 rounded-full">
                            {{ number_format($location->total_stock_pcs ?? 0, 0, ',', '.') }} Pcs
                        </span>
                    </td>

                    <td class="px-5 py-4 text-center whitespace-nowrap">
                        <button type="button"
                            onclick="document.getElementById('detail-loc-{{ $location->id }}').classList.toggle('hidden')"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                            <i class="fa-solid fa-list-ul text-[11px]"></i>
                            Lihat Isi
                        </button>
                    </td>
                </tr>

                {{-- Baris Dropdown Rincian Barang di Gudang Ini --}}
                <tr id="detail-loc-{{ $location->id }}" class="hidden bg-gray-50/70">
                    <td colspan="6" class="px-6 py-4">
                        <div class="bg-white border border-gray-200 rounded-xl p-4">
                            <p class="text-xs font-bold text-gray-700 mb-3">
                                Daftar Stok Barang di {{ $location->unit_name }}:
                            </p>
                            @if ($location->inventories->count() > 0)
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                                    @foreach ($location->inventories as $inv)
                                        <div class="flex items-center justify-between px-3 py-2 bg-gray-50 border border-gray-200/80 rounded-lg text-xs">
                                            <span class="font-semibold text-gray-800 truncate pr-2">
                                                {{ $inv->product->name ?? 'Produk Dihapus' }}
                                            </span>
                                            <span class="font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded whitespace-nowrap">
                                                {{ number_format($inv->stock_pcs, 0, ',', '.') }} Pcs
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-gray-400">Belum ada stok barang tersimpan di lokasi ini.</p>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-8 text-center text-gray-400 text-sm">
                        Belum ada lokasi gudang yang terdaftar.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/40 flex items-center justify-between">
        <p class="text-xs text-gray-400">
            Total <span class="font-semibold text-gray-600">{{ count($locations) }}</span> unit gudang terdaftar
        </p>
    </div>
</div>
@endsection
