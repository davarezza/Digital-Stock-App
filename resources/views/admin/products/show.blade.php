@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Detail Barang</title>
@endsection

@section('container')

@php
    $mainUnit = $product->productUnits->sortByDesc('conversion_factor')->first();
    $smallestUnit = $product->productUnits->sortBy('conversion_factor')->first();
    $smallestUnitName = $smallestUnit->unit_name ?? 'Pcs';

    $fullMainUnits = ($mainUnit && $mainUnit->conversion_factor > 1)
        ? intdiv($product->stock ?? 0, $mainUnit->conversion_factor)
        : 0;
    $remainderUnits = ($mainUnit && $mainUnit->conversion_factor > 1)
        ? ($product->stock ?? 0) % $mainUnit->conversion_factor
        : 0;
@endphp

{{-- Header --}}
<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Master Data</p>
        <h1 class="text-xl font-extrabold text-gray-900">Detail Barang</h1>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.products.edit', $product->id) }}"
           class="flex items-center gap-2 text-sm font-semibold text-white bg-gray-900 hover:bg-gray-700 px-4 py-2.5 rounded-xl transition shadow-sm">
            <i class="fa-regular fa-pen-to-square text-xs"></i>
            Edit Barang
        </a>
        <a href="{{ route('admin.products.index') }}"
           class="flex items-center gap-2 text-sm font-semibold text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 px-4 py-2.5 rounded-xl transition shadow-sm">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            Kembali
        </a>
    </div>
</div>

<div class="space-y-6">
    {{-- Card 1: Informasi Umum Barang --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-gray-900 rounded-lg flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-box text-white text-xs"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-800 leading-none">{{ $product->name }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">ID #{{ $product->id }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if ($product->is_visible)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1.5 rounded-full">
                        <i class="fa-regular fa-eye text-xs"></i>
                        Tampil di Katalog
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-gray-100 text-gray-500 border border-gray-200 px-3 py-1.5 rounded-full">
                        <i class="fa-regular fa-eye-slash text-xs"></i>
                        Disembunyikan
                    </span>
                @endif

                <span class="text-xs font-semibold
                    {{ ($product->stock ?? 0) > 10 ? 'bg-green-50 text-green-600 border-green-100' : 'bg-red-50 text-red-500 border-red-100' }}
                    border px-3 py-1.5 rounded-full">
                    {{ ($product->stock ?? 0) > 10 ? 'Stok Tersedia' : 'Stok Menipis' }}
                </span>
            </div>
        </div>

        <div class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Gambar Barang</p>
                    <div class="w-full aspect-square rounded-2xl overflow-hidden bg-gray-100 border border-gray-200 max-w-44">
                        @if ($product->image)
                            <img src="{{ asset('img/products/' . $product->image) }}"
                                 alt="{{ $product->name }}"
                                 class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center gap-2">
                                <i class="fa-regular fa-image text-gray-300 text-3xl"></i>
                                <p class="text-xs text-gray-300">Tidak ada gambar</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-5">
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Nama Barang</p>
                        <p class="text-base font-bold text-gray-800">{{ $product->name }}</p>
                    </div>

                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Kategori</p>
                        <span class="inline-flex items-center text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-100 px-3 py-1 rounded-full">
                            {{ $product->category->name ?? '-' }}
                        </span>
                    </div>

                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Keterangan Konversi</p>
                        <p class="text-sm font-medium text-gray-700">
                            {{ $product->unit_description ?? '-' }}
                        </p>
                    </div>
                </div>

                <div class="space-y-5">
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Harga Utama Katalog</p>
                        <p class="text-2xl font-extrabold text-gray-900">
                            Rp {{ number_format($product->price ?? 0, 0, ',', '.') }}
                        </p>
                        @if ($mainUnit)
                            <p class="text-xs text-gray-400 mt-0.5">per {{ $mainUnit->unit_name }}</p>
                        @endif
                    </div>

                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Total Stok Gudang</p>
                        <div class="flex items-baseline gap-1.5">
                            <p class="text-2xl font-extrabold text-gray-900">{{ number_format($product->stock ?? 0, 0, ',', '.') }}</p>
                            <p class="text-sm font-semibold text-gray-500">{{ $smallestUnitName }}</p>
                        </div>
                        @if ($mainUnit && $mainUnit->conversion_factor > 1 && ($product->stock ?? 0) > 0)
                            <p class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 inline-block px-2.5 py-1 rounded-lg mt-1.5">
                                Setara {{ number_format($fullMainUnits, 0, ',', '.') }} {{ $mainUnit->unit_name }}{{ $remainderUnits > 0 ? " + {$remainderUnits} {$smallestUnitName}" : '' }}
                            </p>
                        @endif
                    </div>

                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Label Katalog</p>
                        @if ($product->is_best_seller == 1)
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 px-3 py-1 rounded-full">
                                <i class="fa-solid fa-fire text-xs"></i>
                                Produk Terlaris
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-gray-100 text-gray-500 border border-gray-200 px-3 py-1 rounded-full">
                                <i class="fa-solid fa-check text-xs"></i>
                                Produk Reguler
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-5 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-gray-500">
                <div>
                    <span class="font-bold text-gray-400 uppercase tracking-wider mr-2">Ditambahkan:</span>
                    <span class="font-medium text-gray-700">{{ $product->created_at ? $product->created_at->format('d M Y, H:i') : '-' }}</span>
                </div>
                <div class="md:text-right">
                    <span class="font-bold text-gray-400 uppercase tracking-wider mr-2">Terakhir Diperbarui:</span>
                    <span class="font-medium text-gray-700">{{ $product->updated_at ? $product->updated_at->format('d M Y, H:i') : '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Card 2: Rincian Satuan Kemasan & Skema Harga --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-8 h-8 bg-emerald-600 rounded-lg flex items-center justify-center shrink-0">
                <i class="fa-solid fa-boxes-stacked text-white text-xs"></i>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-800 leading-none">Rincian Satuan Kemasan & Harga Jual</p>
                <p class="text-xs text-gray-400 mt-0.5">Skema harga kemasan besar, potongan grosir, dan satuan eceran</p>
            </div>
        </div>

        <div class="p-6">
            @if ($product->productUnits && $product->productUnits->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($product->productUnits->sortByDesc('conversion_factor') as $unit)
                        @php
                            $regPrice = $unit->productPrices->where('price_type', 'regular')->first();
                            $grosirPrice = $unit->productPrices->where('price_type', 'grosir')->first();
                            $isBulk = $unit->conversion_factor > 1;
                        @endphp
                        <div class="p-4 rounded-xl border {{ $isBulk ? 'bg-gray-50 border-gray-200' : 'bg-gray-50/50 border-dashed border-gray-200' }} space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-extrabold text-gray-900">{{ $unit->unit_name }}</span>
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md {{ $isBulk ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                                        {{ $isBulk ? 'Kemasan Besar' : 'Satuan Eceran' }}
                                    </span>
                                </div>
                                <span class="text-xs font-semibold text-gray-500">
                                    Isi: <strong class="text-gray-800">{{ $unit->conversion_factor }} {{ $smallestUnitName }}</strong>
                                </span>
                            </div>

                            <div class="border-t border-gray-200/80 pt-3 space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-gray-500 font-medium">Harga Normal (Min. 1 {{ $unit->unit_name }})</span>
                                    <span class="text-sm font-extrabold text-gray-900">
                                        Rp {{ number_format($regPrice->price ?? $product->price, 0, ',', '.') }}
                                    </span>
                                </div>

                                @if ($grosirPrice)
                                    <div class="flex items-center justify-between text-xs bg-indigo-50/80 border border-indigo-100 px-3 py-2 rounded-lg">
                                        <span class="text-indigo-700 font-semibold">
                                            Harga Grosir (Min. {{ $grosirPrice->min_quantity }} {{ $unit->unit_name }})
                                        </span>
                                        <span class="text-sm font-extrabold text-indigo-700">
                                            Rp {{ number_format($grosirPrice->price, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-gray-400 text-center py-4">Belum ada konfigurasi satuan kemasan untuk barang ini.</p>
            @endif
        </div>
    </div>
</div>

@endsection
