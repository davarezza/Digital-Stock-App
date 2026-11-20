@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Edit Pesanan #{{ $order->order_number }}</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Transaksi & Distribusi</p>
        <h1 class="text-xl font-extrabold text-gray-900">Edit & Revisi Pesanan #{{ $order->order_number }}</h1>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.orders.index') }}"
           class="flex items-center gap-1.5 text-xs font-semibold text-gray-600 bg-white hover:bg-gray-50 border border-gray-200 px-3.5 py-2 rounded-xl transition">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            Kembali
        </a>
    </div>
</div>

@if ($errors->any())
    <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-600 text-xs rounded-xl p-4">
        <ul class="list-disc pl-4 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.orders.update', $order->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Kolom Kiri: Data Pelanggan & Kontrol Status --}}
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 space-y-4">
                <h2 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Status & Pelanggan</h2>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Status Pesanan</label>
                    <select name="status" class="w-full px-3.5 py-2.5 text-sm font-semibold bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white focus:border-gray-400">
                        @if($order->status === 'pending')
                            <option value="pending" selected>Pending (Menunggu Konfirmasi)</option>
                        @endif
                        @if(in_array($order->status, ['pending', 'processed']))
                            <option value="processed" {{ $order->status === 'processed' ? 'selected' : '' }}>Processed (Diproses / Potong Stok)</option>
                        @endif
                        @if(in_array($order->status, ['pending', 'processed', 'completed']))
                            <option value="completed" {{ $order->status === 'completed' ? 'selected' : '' }}>Completed (Selesai / Terkirim)</option>
                        @endif
                        <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled (Dibatalkan / Kembalikan Stok)</option>
                    </select>

                    <p class="text-[11px] text-gray-400 mt-1.5 leading-relaxed">
                        Pesanan yang sudah <strong>Processed</strong> atau <strong>Completed</strong> tidak dapat dikembalikan ke <strong>Pending</strong>. Pilih <strong>Cancelled</strong> jika transaksi batal untuk mengembalikan stok otomatis.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Pelanggan</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name) }}" required
                        class="w-full px-3.5 py-2 text-sm bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white focus:border-gray-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Nomor WhatsApp</label>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone) }}" required
                        class="w-full px-3.5 py-2 text-sm bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white focus:border-gray-400">
                </div>

                <input type="hidden" name="order_type" value="{{ $order->order_type }}">
            </div>
        </div>

        {{-- Kolom Kanan: Revisi Kuantitas Item --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-extrabold text-gray-900">Revisi Item Pesanan</h2>
                        <p class="text-[11px] text-gray-400">Ubah jumlah item sesuai kesepakatan akhir di WhatsApp. Isi 0 untuk menghapus item.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                                <th class="text-left px-5 py-3">Produk</th>
                                <th class="text-center px-5 py-3">Satuan</th>
                                <th class="text-right px-5 py-3">Harga Satuan</th>
                                <th class="text-center px-5 py-3 w-28">Qty Revisi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach ($order->orderItems as $item)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-gray-900">{{ $item->product->name ?? 'Produk Dihapus' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="text-xs font-medium bg-gray-100 text-gray-700 px-2.5 py-0.5 rounded-md">
                                        {{ $item->productUnit->unit_name ?? ($item->product->unit_description ?? 'Pcs') }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right text-gray-600">
                                    Rp {{ number_format($item->price_at_purchase, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <input type="number" name="items[{{ $item->id }}][quantity]"
                                           value="{{ old("items.{$item->id}.quantity", $item->quantity) }}"
                                           min="0" required
                                           class="w-20 text-center text-sm font-bold bg-gray-50 border border-gray-200 rounded-lg py-1.5 focus:outline-none focus:bg-white focus:border-gray-400">
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-4 bg-gray-50/60 border-t border-gray-100 flex items-center justify-between">
                    <div class="text-xs text-gray-500">
                        Total awal: <span class="font-bold text-gray-800">Rp {{ number_format($order->total_value, 0, ',', '.') }}</span> (akan dihitung ulang otomatis)
                    </div>
                    <button type="submit"
                        class="flex items-center gap-2 bg-gray-900 hover:bg-gray-700 text-white text-sm font-semibold px-6 py-2.5 rounded-xl transition shadow-sm">
                        <i class="fa-solid fa-check text-xs"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
