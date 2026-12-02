@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Operasional Gudang</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Operasional Staf Gudang</p>
        <h1 class="text-xl font-extrabold text-gray-900">Mutasi Antar-Gudang & Damage Log</h1>
    </div>
    <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-3 py-1.5 rounded-lg border border-gray-200">
        Operator: {{ auth()->user()->name }}
    </span>
</div>

@if (session('success'))
    <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold flex items-center gap-2.5">
        <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-semibold flex items-center gap-2.5">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs">
        <ul class="list-disc pl-4 space-y-1 font-medium">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Form 1: Mutasi Stok Antar-Gudang (UC-07) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-gray-100">
            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fa-solid fa-right-left text-sm"></i>
            </div>
            <div>
                <h2 class="text-sm font-extrabold text-gray-900">Mutasi Stok Antar-Gudang (UC-07)</h2>
                <p class="text-[11px] text-gray-400">Pemindahan stok fisik dari Rumah Sebelah ke Gudang Utama</p>
            </div>
        </div>

        <form action="{{ route('admin.stock.transfer') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Pilih Barang</label>
                <select name="product_id" required
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                    <option value="">-- Pilih Produk --</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}">
                            {{ $product->name }} (Total Stok: {{ $product->stock }} Pcs)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Gudang Asal</label>
                    <select name="from_location_id" required
                        class="w-full px-3 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" {{ $loc->id == 2 ? 'selected' : '' }}>
                                {{ $loc->unit_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Gudang Tujuan</label>
                    <select name="to_location_id" required
                        class="w-full px-3 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" {{ $loc->id == 1 ? 'selected' : '' }}>
                                {{ $loc->unit_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Jumlah Dipindahkan (Satuan Dasar Pcs)</label>
                <input type="number" name="quantity" min="1" placeholder="Contoh: 60" required
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
            </div>

            <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold py-2.5 rounded-xl transition shadow-sm">
                Proses Mutasi Stok
            </button>
        </form>
    </div>

    {{-- Form 2: Lapor Barang Rusak / Expired (UC-08) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center gap-2.5 mb-4 pb-3 border-b border-gray-100">
            <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <i class="fa-solid fa-box-archive text-sm"></i>
            </div>
            <div>
                <h2 class="text-sm font-extrabold text-gray-900">Lapor Barang Rusak / Damage Log (UC-08)</h2>
                <p class="text-[11px] text-gray-400">Pengurangan stok akibat kemasan penyok, rusak, atau kadaluwarsa</p>
            </div>
        </div>

        <form action="{{ route('admin.stock.adjustment') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Pilih Barang</label>
                <select name="product_id" required
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                    <option value="">-- Pilih Produk --</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}">
                            {{ $product->name }} (Total Stok: {{ $product->stock }} Pcs)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Lokasi Gudang</label>
                    <select name="location_id" required
                        class="w-full px-3 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->unit_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jumlah Rusak (Pcs)</label>
                    <input type="number" name="qty_pcs" min="1" placeholder="Contoh: 5" required
                        class="w-full px-3 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Keterangan Kerusakan</label>
                <input type="text" name="reason" placeholder="Contoh: Kemasan sobek / Expired" required
                    class="w-full px-3.5 py-2 text-xs font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
            </div>

            <button type="submit"
                class="w-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold py-2.5 rounded-xl transition shadow-sm">
                Simpan Laporan Kerusakan
            </button>
        </form>
    </div>
</div>

{{-- Riwayat Mutasi & Damage Log --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 bg-gray-50/60">
            <h3 class="text-xs font-extrabold text-gray-800 uppercase tracking-wider">Riwayat Mutasi Antar-Gudang</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="text-[10px] font-bold text-gray-400 uppercase border-b border-gray-100">
                        <th class="text-left px-4 py-2.5">Kode & Barang</th>
                        <th class="text-left px-4 py-2.5">Rute Gudang</th>
                        <th class="text-right px-4 py-2.5">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($transfers as $trf)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-mono font-bold text-gray-700 block">{{ $trf->transfer_code }}</span>
                            <span class="text-gray-500">{{ $trf->product_name }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $trf->from_location_name }} &rarr; {{ $trf->to_location_name }}
                            <span class="block text-[10px] text-gray-400">Oleh: {{ $trf->operator_name }}</span>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-blue-600">
                            {{ $trf->qty_pcs }} Pcs
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-4 py-6 text-center text-gray-400">Belum ada catatan mutasi.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 bg-gray-50/60">
            <h3 class="text-xs font-extrabold text-gray-800 uppercase tracking-wider">Riwayat Barang Rusak (Damage Log)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="text-[10px] font-bold text-gray-400 uppercase border-b border-gray-100">
                        <th class="text-left px-4 py-2.5">Barang & Lokasi</th>
                        <th class="text-left px-4 py-2.5">Alasan</th>
                        <th class="text-right px-4 py-2.5">Pengurangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($adjustments as $adj)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-bold text-gray-700 block">{{ $adj->product_name }}</span>
                            <span class="text-[10px] text-gray-400">{{ $adj->location_name }} ({{ $adj->operator_name }})</span>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $adj->reason }}</td>
                        <td class="px-4 py-3 text-right font-bold text-rose-600">
                            -{{ $adj->qty_pcs }} Pcs
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-4 py-6 text-center text-gray-400">Belum ada catatan barang rusak.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
