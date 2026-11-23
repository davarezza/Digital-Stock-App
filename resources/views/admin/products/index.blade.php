@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Barang</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Master Data</p>
        <h1 class="text-xl font-extrabold text-gray-900">Barang</h1>
    </div>
    <a href="{{ route('admin.products.create') }}"
       class="flex items-center gap-2 bg-gray-900 hover:bg-gray-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition shadow-sm">
        <i class="fa-solid fa-plus text-xs"></i>
        Tambah Barang
    </a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                    <th class="text-left px-5 py-3.5 w-12">#</th>
                    <th class="text-left px-5 py-3.5">Barang</th>
                    <th class="text-left px-5 py-3.5">Kategori</th>
                    <th class="text-left px-5 py-3.5">Daftar Harga & Satuan</th>
                    <th class="text-left px-5 py-3.5">Stok Gudang</th>
                    <th class="text-center px-5 py-3.5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($products ?? [] as $index => $product)
                @php
                    $mainUnit = $product->productUnits->sortByDesc('conversion_factor')->first();
                    $smallestUnit = $product->productUnits->sortBy('conversion_factor')->first();
                    $smallestUnitName = $smallestUnit->unit_name ?? 'Pcs';
                @endphp
                <tr class="hover:bg-gray-50/70 transition align-middle">
                    <td class="px-5 py-4 text-xs text-gray-400 font-medium">
                        {{ $products->firstItem() + $index }}
                    </td>

                    {{-- Kolom Barang --}}
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-13 h-13 rounded-xl overflow-hidden bg-gray-100 shrink-0 border border-gray-200">
                                @if ($product->image)
                                    <img src="{{ asset('img/products/' . $product->image) }}"
                                         alt="{{ $product->name }}"
                                         class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center">
                                        <i class="fa-regular fa-image text-gray-300 text-lg"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-sm font-bold text-gray-800">{{ $product->name }}</span>
                                    @if ($product->is_best_seller)
                                        <span class="text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 px-1.5 py-0.5 rounded-md whitespace-nowrap">
                                            Terlaris
                                        </span>
                                    @endif
                                    @if (!$product->is_visible)
                                        <span class="text-[10px] font-bold bg-gray-100 text-gray-500 border border-gray-200 px-1.5 py-0.5 rounded-md whitespace-nowrap">
                                            Disembunyikan
                                        </span>
                                    @endif
                                </div>
                                <span class="text-xs text-gray-400 mt-0.5 block">
                                    {{ $product->unit_description ?: '-' }}
                                </span>
                            </div>
                        </div>
                    </td>

                    {{-- Kolom Kategori --}}
                    <td class="px-5 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-100 px-2.5 py-1 rounded-full">
                            {{ $product->category->name ?? '-' }}
                        </span>
                    </td>

                    {{-- Kolom Daftar Harga & Satuan --}}
                    <td class="px-5 py-4">
                        @if ($product->productUnits && $product->productUnits->count() > 0)
                            <div class="space-y-1.5">
                                @foreach ($product->productUnits->sortByDesc('conversion_factor') as $unit)
                                    @php
                                        $regPrice = $unit->productPrices->where('price_type', 'regular')->first();
                                        $grosirPrice = $unit->productPrices->where('price_type', 'grosir')->first();
                                    @endphp
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="font-bold text-gray-800 whitespace-nowrap">
                                            Rp {{ number_format($regPrice->price ?? $product->price, 0, ',', '.') }}
                                        </span>
                                        <span class="text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-md whitespace-nowrap">
                                            / {{ $unit->unit_name }}
                                            @if ($unit->conversion_factor > 1)
                                                ({{ $unit->conversion_factor }} {{ $smallestUnitName }})
                                            @endif
                                        </span>
                                        @if ($grosirPrice)
                                            <span class="text-[10px] font-semibold bg-indigo-50 text-indigo-600 border border-indigo-100 px-1.5 py-0.5 rounded whitespace-nowrap" title="Harga grosir minimal {{ $grosirPrice->min_quantity }} {{ $unit->unit_name }}">
                                                Grosir ≥{{ $grosirPrice->min_quantity }}: Rp {{ number_format($grosirPrice->price, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm font-bold text-gray-800">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </p>
                        @endif
                    </td>

                    {{-- Kolom Stok --}}
                    <td class="px-5 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center text-xs font-bold
                            {{ $product->stock > 10 ? 'text-green-700 bg-green-50 border-green-200' : 'text-red-600 bg-red-50 border-red-200' }}
                            border px-2.5 py-1 rounded-full">
                            {{ number_format($product->stock, 0, ',', '.') }} {{ $smallestUnitName }}
                        </span>
                        @if ($mainUnit && $mainUnit->conversion_factor > 1 && $product->stock > 0)
                            @php
                                $fullMainUnits = intdiv($product->stock, $mainUnit->conversion_factor);
                                $remainder = $product->stock % $mainUnit->conversion_factor;
                            @endphp
                            <span class="text-[11px] text-gray-400 block mt-1">
                                ± {{ number_format($fullMainUnits, 0, ',', '.') }} {{ $mainUnit->unit_name }}{{ $remainder > 0 ? " + {$remainder} {$smallestUnitName}" : '' }}
                            </span>
                        @endif
                    </td>

                    {{-- Kolom Aksi --}}
                    <td class="px-5 py-4 whitespace-nowrap">
                        <div class="flex items-center justify-center gap-1.5">
                            <a href="{{ route('admin.products.edit', $product->id) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 px-2.5 py-1.5 rounded-lg transition">
                                <i class="fa-regular fa-pen-to-square text-xs"></i>
                                Edit
                            </a>
                            <a href="{{ route('admin.products.show', $product->id) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 px-2.5 py-1.5 rounded-lg transition">
                                <i class="fa-regular fa-eye text-xs"></i>
                                Lihat
                            </a>
                            <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus barang ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-2.5 py-1.5 rounded-lg transition">
                                    <i class="fa-regular fa-trash-can text-xs"></i>
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-gray-400 text-xs">
                        Belum ada data barang terdaftar.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50/40 flex items-center justify-between">
        <p class="text-xs text-gray-400">
            Total <span class="font-semibold text-gray-600">{{ $products->total() ?? count($products ?? []) }}</span> barang terdaftar
        </p>
        @if (isset($products) && method_exists($products, 'links'))
            <div class="text-xs">{{ $products->links() }}</div>
        @endif
    </div>
</div>
@endsection
