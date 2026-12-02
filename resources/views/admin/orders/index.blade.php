@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Kelola Pesanan</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Transaksi & Approval</p>
        <h1 class="text-xl font-extrabold text-gray-900">Daftar Pesanan Masuk</h1>
    </div>
</div>

@if (session('error'))
    <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-center gap-2.5">
        <i class="fa-solid fa-circle-exclamation text-base shrink-0"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if (session('success'))
    <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2.5">
        <i class="fa-solid fa-circle-check text-base shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                    <th class="text-left px-5 py-3.5">No. Pesanan</th>
                    <th class="text-left px-5 py-3.5">Pelanggan</th>
                    <th class="text-left px-5 py-3.5">Rincian Item & Cek Stok</th>
                    <th class="text-left px-5 py-3.5">Total Tagihan</th>
                    <th class="text-center px-5 py-3.5">Status</th>
                    <th class="text-center px-5 py-3.5">Persetujuan Owner</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($orders as $order)
                @php
                    $isOverStock = false;
                    foreach ($order->orderItems as $item) {
                        $unit = $item->productUnit ?? ($item->product ? $item->product->productUnits->sortByDesc('conversion_factor')->first() : null);
                        $factor = $unit ? $unit->conversion_factor : 1;
                        $neededPcs = $item->quantity * $factor;
                        if ($item->product && $item->product->stock < $neededPcs) {
                            $isOverStock = true;
                            break;
                        }
                    }
                @endphp
                <tr class="hover:bg-gray-50/60 transition align-top">
                    <td class="px-5 py-4 whitespace-nowrap">
                        <span class="text-xs font-extrabold text-gray-900 block">{{ $order->order_number }}</span>
                        <span class="text-[11px] text-gray-400">{{ $order->created_at->format('d M Y, H:i') }}</span>
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap">
                        <p class="text-sm font-bold text-gray-800">{{ $order->customer_name }}</p>
                        <p class="text-xs text-gray-400">{{ $order->customer_phone !== '-' ? $order->customer_phone : ($order->user->email ?? '-') }}</p>
                    </td>

                    <td class="px-5 py-4">
                        <div class="space-y-1.5">
                            @foreach ($order->orderItems as $item)
                                @php
                                    $unit = $item->productUnit ?? ($item->product ? $item->product->productUnits->sortByDesc('conversion_factor')->first() : null);
                                    $unitName = $unit->unit_name ?? 'Unit';
                                    $factor = $unit ? $unit->conversion_factor : 1;
                                    $neededPcs = $item->quantity * $factor;
                                    $currentStock = $item->product->stock ?? 0;
                                    $itemShortage = $order->status === 'pending' && $currentStock < $neededPcs;
                                @endphp
                                <div class="text-xs flex items-center gap-2 flex-wrap">
                                    <span class="font-semibold text-gray-800">
                                        {{ $item->product->name ?? 'Produk' }}
                                    </span>
                                    <span class="font-bold text-gray-600 bg-gray-100 px-2 py-0.5 rounded">
                                        {{ $item->quantity }} {{ $unitName }}
                                    </span>
                                    @if ($itemShortage)
                                        <span class="text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200 px-1.5 py-0.5 rounded">
                                            Stok Kurang (Sisa {{ floor($currentStock / max(1, $factor)) }} {{ $unitName }})
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap">
                        <p class="text-sm font-extrabold text-gray-900">
                            Rp {{ number_format($order->total_value, 0, ',', '.') }}
                        </p>
                        @if ($order->status === 'pending' && $isOverStock)
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded mt-1">
                                <i class="fa-solid fa-triangle-exclamation"></i> Melebihi Stok (PO)
                            </span>
                        @endif
                    </td>

                    <td class="px-5 py-4 text-center whitespace-nowrap">
                        @if ($order->status === 'pending')
                            <span class="text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-1 rounded-full">
                                Menunggu Persetujuan
                            </span>
                        @elseif ($order->status === 'processed')
                            <span class="text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-1 rounded-full">
                                Disetujui & Diproses
                            </span>
                        @elseif ($order->status === 'completed')
                            <span class="text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-full">
                                Selesai
                            </span>
                        @else
                            <span class="text-xs font-bold bg-red-50 text-red-600 border border-red-200 px-2.5 py-1 rounded-full">
                                Ditolak / Batal
                            </span>
                        @endif
                    </td>

                    <td class="px-5 py-4 text-center whitespace-nowrap">
                        <div class="flex items-center justify-center gap-1.5">
                            @if ($order->status === 'pending')
                                <form action="{{ route('admin.orders.update', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="processed">
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg transition shadow-sm">
                                        <i class="fa-solid fa-check text-[11px]"></i> Setujui
                                    </button>
                                </form>

                                <form action="{{ route('admin.orders.update', $order->id) }}" method="POST"
                                      onsubmit="return confirm('Tolak pesanan ini?')">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-1.5 rounded-lg transition">
                                        <i class="fa-solid fa-xmark text-[11px]"></i> Tolak
                                    </button>
                                </form>
                            @elseif ($order->status === 'processed')
                                <form action="{{ route('admin.orders.update', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-white bg-gray-900 hover:bg-gray-700 px-3 py-1.5 rounded-lg transition">
                                        <i class="fa-solid fa-flag-checkered text-[11px]"></i> Selesaikan
                                    </button>
                                </form>

                                <form action="{{ route('admin.orders.update', $order->id) }}" method="POST"
                                      onsubmit="return confirm('Batalkan pesanan ini? Stok yang sudah dipotong akan dikembalikan.')">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 px-2.5 py-1.5 rounded-lg transition">
                                        Batal
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('admin.orders.edit', $order->id) }}"
                                   class="inline-flex items-center gap-1 text-xs font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 px-3 py-1.5 rounded-lg transition">
                                    Detail
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-gray-400 text-xs">
                        Belum ada pesanan masuk.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50/40 flex items-center justify-between">
        <p class="text-xs text-gray-400">
            Total <span class="font-semibold text-gray-600">{{ $orders->total() }}</span> pesanan tercatat
        </p>
        <div class="text-xs">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
