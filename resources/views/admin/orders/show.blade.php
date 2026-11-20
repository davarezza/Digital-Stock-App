@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Detail Pesanan #{{ $order->order_number }}</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Transaksi & Distribusi</p>
        <h1 class="text-xl font-extrabold text-gray-900">Detail Pesanan #{{ $order->order_number }}</h1>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.orders.index') }}"
           class="flex items-center gap-1.5 text-xs font-semibold text-gray-600 bg-white hover:bg-gray-50 border border-gray-200 px-3.5 py-2 rounded-xl transition">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            Kembali
        </a>
        <a href="{{ route('admin.orders.edit', $order->id) }}"
           class="flex items-center gap-1.5 text-xs font-semibold text-white bg-gray-900 hover:bg-gray-700 px-4 py-2 rounded-xl transition shadow-sm">
            <i class="fa-regular fa-pen-to-square text-xs"></i>
            Edit / Revisi Pesanan
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Kiri: Info Pelanggan & Ringkasan Status --}}
    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Informasi Pesanan</h2>

            <div class="space-y-3.5 text-sm">
                <div class="flex justify-between items-center pb-3 border-b border-gray-50">
                    <span class="text-gray-500 text-xs">No. Pesanan</span>
                    <span class="font-mono text-xs font-bold text-gray-800 bg-gray-100 px-2.5 py-1 rounded border border-gray-200">
                        #{{ $order->order_number }}
                    </span>
                </div>

                <div class="flex justify-between items-center pb-3 border-b border-gray-50">
                    <span class="text-gray-500 text-xs">Waktu Masuk</span>
                    <span class="font-semibold text-gray-800 text-xs">
                        {{ $order->created_at ? $order->created_at->format('d M Y, H:i') : '-' }}
                    </span>
                </div>

                <div class="flex justify-between items-center pb-3 border-b border-gray-50">
                    <span class="text-gray-500 text-xs">Saluran Order</span>
                    <span class="text-xs font-semibold capitalize px-2.5 py-0.5 rounded bg-emerald-50 text-emerald-600 border border-emerald-100">
                        {{ $order->order_type }}
                    </span>
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-gray-500 text-xs">Status Saat Ini</span>
                    @php
                        $statusClasses = [
                            'pending'   => 'bg-amber-50 text-amber-600 border-amber-200',
                            'processed' => 'bg-blue-50 text-blue-600 border-blue-200',
                            'completed' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                            'cancelled' => 'bg-rose-50 text-rose-600 border-rose-200',
                        ];
                    @endphp
                    <span class="text-xs font-bold border px-3 py-1 rounded-full capitalize {{ $statusClasses[$order->status] ?? 'bg-gray-50 text-gray-600' }}">
                        {{ $order->status }}
                    </span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Data Pelanggan</h2>

            <div class="space-y-3 text-sm">
                <div>
                    <p class="text-[11px] text-gray-400">Nama Pemesan</p>
                    <p class="font-bold text-gray-900">{{ $order->customer_name }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-gray-400">Nomor WhatsApp</p>
                    <div class="flex items-center justify-between mt-1">
                        <p class="font-semibold text-gray-800">{{ $order->customer_phone }}</p>
                        @php
                            $cleanPhone = preg_replace('/[^0-9]/', '', $order->customer_phone);
                            if (str_starts_with($cleanPhone, '0')) {
                                $cleanPhone = '62' . substr($cleanPhone, 1);
                            }
                        @endphp
                        @if($cleanPhone)
                            <a href="https://wa.me/{{ $cleanPhone }}" target="_blank"
                               class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-2.5 py-1 rounded-lg transition">
                                <i class="fa-brands fa-whatsapp"></i> Chat WA
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Rincian Daftar Barang --}}
    <div class="lg:col-span-2">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-gray-900">Rincian Item Pesanan</h2>
                <span class="text-xs font-semibold text-gray-500">{{ $order->orderItems->count() }} Item</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                            <th class="text-left px-5 py-3">Produk</th>
                            <th class="text-center px-5 py-3">Satuan</th>
                            <th class="text-center px-5 py-3">Qty</th>
                            <th class="text-right px-5 py-3">Harga Satuan</th>
                            <th class="text-right px-5 py-3">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($order->orderItems as $item)
                        <tr class="hover:bg-gray-50/40">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-gray-900">{{ $item->product->name ?? 'Produk Dihapus' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-xs font-medium bg-gray-100 text-gray-700 px-2.5 py-0.5 rounded-md">
                                    {{ $item->productUnit->unit_name ?? ($item->product->unit_description ?? 'Pcs') }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center font-bold text-gray-800">
                                {{ $item->quantity }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-gray-600">
                                Rp {{ number_format($item->price_at_purchase, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-gray-900">
                                Rp {{ number_format($item->price_at_purchase * $item->quantity, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-400 text-xs">
                                Tidak ada item dalam pesanan ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-50/80 border-t border-gray-100">
                            <td colspan="4" class="px-5 py-4 text-right text-xs font-bold text-gray-500 uppercase">
                                Total Nilai Transaksi
                            </td>
                            <td class="px-5 py-4 text-right text-base font-extrabold text-gray-900">
                                Rp {{ number_format($order->total_value, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
