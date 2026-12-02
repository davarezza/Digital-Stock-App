@extends('layouts.main')

@section('container')
<div class="max-w-5xl mx-auto px-4 py-8">
    <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <div>
            <p class="text-xs font-bold text-green-600 uppercase tracking-widest mb-1">Riwayat Transaksi</p>
            <h1 class="text-2xl font-extrabold text-gray-900">Pesanan Saya</h1>
        </div>
        <a href="{{ route('wishlist.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 px-4 py-2.5 rounded-full transition shadow-sm">
            <i class='bx bx-heart text-base text-orange-500'></i>
            Kembali ke Wishlist
        </a>
    </div>

    <div class="space-y-4">
        @forelse ($orders as $order)
            @php
                $statusConfig = [
                    'pending'   => [
                        'label' => 'Menunggu Konfirmasi Owner',
                        'desc'  => 'Pesanan Anda sedang dicek ketersediaan stoknya oleh admin.',
                        'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'icon'  => 'bx-time-five',
                    ],
                    'processed' => [
                        'label' => 'Disetujui & Sedang Diproses',
                        'desc'  => 'Pesanan telah disetujui owner dan sedang disiapkan untuk pengiriman.',
                        'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'icon'  => 'bx-check-circle',
                    ],
                    'completed' => [
                        'label' => 'Pesanan Selesai',
                        'desc'  => 'Transaksi telah selesai. Terima kasih telah berbelanja grosir.',
                        'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'icon'  => 'bx-badge-check',
                    ],
                    'cancelled' => [
                        'label' => 'Pesanan Ditolak / Dibatalkan',
                        'desc'  => 'Mohon maaf, pesanan tidak dapat diproses (stok kosong atau dibatalkan).',
                        'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'icon'  => 'bx-x-circle',
                    ],
                ];
                $st = $statusConfig[$order->status] ?? [
                    'label' => ucfirst($order->status),
                    'desc'  => '',
                    'badge' => 'bg-gray-100 text-gray-700 border-gray-200',
                    'icon'  => 'bx-info-circle',
                ];
            @endphp

            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <span class="font-mono text-xs font-extrabold text-gray-800 bg-white px-2.5 py-1 rounded-lg border border-gray-200">
                            #{{ $order->order_number }}
                        </span>
                        <span class="text-xs text-gray-400">
                            {{ $order->created_at ? $order->created_at->format('d M Y, H:i') : '-' }}
                        </span>
                    </div>

                    <span class="inline-flex items-center gap-1.5 text-xs font-bold border px-3 py-1 rounded-full {{ $st['badge'] }}">
                        <i class='bx {{ $st['icon'] }} text-sm'></i>
                        {{ $st['label'] }}
                    </span>
                </div>

                <div class="p-5">
                    <p class="text-xs text-gray-500 mb-4">{{ $st['desc'] }}</p>

                    <div class="divide-y divide-gray-100 border-t border-b border-gray-100">
                        @foreach ($order->orderItems as $item)
                            <div class="py-3 flex items-center justify-between gap-4 text-sm">
                                <div>
                                    <p class="font-bold text-gray-800">{{ $item->product->name ?? 'Produk' }}</p>
                                    <p class="text-xs text-gray-400">
                                        {{ $item->quantity }} {{ $item->productUnit->unit_name ?? 'Kemasan' }}
                                        × Rp {{ number_format($item->price_at_purchase, 0, ',', '.') }}
                                    </p>
                                </div>
                                <p class="font-bold text-gray-900 whitespace-nowrap">
                                    Rp {{ number_format($item->quantity * $item->price_at_purchase, 0, ',', '.') }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-4 flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Estimasi Tagihan</span>
                        <span class="text-lg font-extrabold text-green-600">
                            Rp {{ number_format($order->total_value, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center">
                <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3 text-gray-400">
                    <i class='bx bx-receipt text-2xl'></i>
                </div>
                <p class="text-sm font-bold text-gray-700">Belum ada riwayat pesanan</p>
                <p class="text-xs text-gray-400 mt-1 mb-4">Silakan pilih barang di katalog dan checkout melalui wishlist Anda.</p>
                <a href="{{ route('product-list') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-white bg-green-600 hover:bg-green-700 px-5 py-2.5 rounded-full transition">
                    Lihat Katalog Barang
                </a>
            </div>
        @endforelse
    </div>

    @if (method_exists($orders, 'links'))
        <div class="mt-6">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
