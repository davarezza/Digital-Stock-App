@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Laporan Bulanan Owner</title>
@endsection

@section('container')
{{-- Header Halaman --}}
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Rekapitulasi Keuangan & Distribusi</p>
        <h1 class="text-xl font-extrabold text-gray-900">
            Laporan Bulanan: {{ $months[$month] ?? '' }} {{ $year }}
        </h1>
    </div>

    <div class="flex items-center gap-2 print:hidden">
        <button type="button" onclick="window.print()"
            class="flex items-center gap-2 text-xs font-bold text-white bg-gray-900 hover:bg-gray-700 px-4 py-2.5 rounded-xl transition shadow-sm">
            <i class="fa-solid fa-print text-xs"></i>
            Cetak / Simpan PDF
        </button>
    </div>
</div>

{{-- Filter Bulan & Tahun --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-6 print:hidden">
    <form action="{{ route('admin.reports.monthly') }}" method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Pilih Bulan</label>
            <select name="month"
                class="px-3.5 py-2 text-xs font-semibold text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                @foreach ($months as $num => $name)
                    <option value="{{ $num }}" {{ $month === $num ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Tahun</label>
            <select name="year"
                class="px-3.5 py-2 text-xs font-semibold text-gray-700 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                @for ($y = now()->year; $y >= 2025; $y--)
                    <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>

        <button type="submit"
            class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition">
            Tampilkan Laporan
        </button>
    </form>
</div>

{{-- 4 Kartu Ringkasan Kinerja Bulan Ini --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Omzet Valid</span>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i class="fa-solid fa-rupiah-sign text-xs"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900">
            Rp {{ number_format($totalRevenue, 0, ',', '.') }}
        </p>
        <p class="text-[11px] text-emerald-600 font-medium mt-1">Dari pesanan disetujui & selesai</p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Pesanan Disetujui</span>
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fa-solid fa-file-circle-check text-xs"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900">{{ $totalOrders }} Transaksi</p>
        <p class="text-[11px] text-gray-400 font-medium mt-1">{{ $pendingCount }} masih menunggu konfirmasi</p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Volume Keluar</span>
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i class="fa-solid fa-boxes-packing text-xs"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900">{{ number_format($totalPackSold, 0, ',', '.') }} Kemasan</p>
        <p class="text-[11px] text-gray-400 font-medium mt-1">Akumulasi Dus / Pack / Box terjual</p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Pesanan Ditolak/Batal</span>
            <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                <i class="fa-solid fa-ban text-xs"></i>
            </div>
        </div>
        <p class="text-xl font-extrabold text-gray-900">{{ $cancelledCount }} Transaksi</p>
        <p class="text-[11px] text-gray-400 font-medium mt-1">Tidak dihitung ke pendapatan</p>
    </div>
</div>

<div class="space-y-6">
    {{-- Tabel 1: Rekap Penjualan per Barang --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-gray-900">Rekapitulasi Penjualan per Barang</h2>
                <p class="text-xs text-gray-400">Urutan produk berdasarkan kontribusi omzet tertinggi pada {{ $months[$month] ?? '' }} {{ $year }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                        <th class="text-left px-5 py-3 w-12">No</th>
                        <th class="text-left px-5 py-3">Nama Barang</th>
                        <th class="text-center px-5 py-3">Jumlah Kemasan Terjual</th>
                        <th class="text-center px-5 py-3">Konversi Satuan Dasar</th>
                        <th class="text-right px-5 py-3">Total Pendapatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($topSellingItems as $idx => $item)
                    <tr class="hover:bg-gray-50/60 transition">
                        <td class="px-5 py-3.5 text-xs text-gray-400 font-medium">{{ $idx + 1 }}</td>
                        <td class="px-5 py-3.5 font-bold text-gray-800">{{ $item->product_name }}</td>
                        <td class="px-5 py-3.5 text-center">
                            <span class="text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100 px-2.5 py-1 rounded-full">
                                {{ number_format($item->total_qty_pack, 0, ',', '.') }} {{ $item->unit_name }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-center text-xs font-semibold text-gray-600">
                            {{ number_format($item->total_pcs, 0, ',', '.') }} Pcs
                        </td>
                        <td class="px-5 py-3.5 text-right font-extrabold text-gray-900">
                            Rp {{ number_format($item->total_sales, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-xs text-gray-400">
                            Belum ada data penjualan barang yang disetujui pada periode ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabel 2: Rincian Transaksi Valid Bulan Ini --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-sm font-extrabold text-gray-900">Rincian Transaksi Disetujui & Selesai</h2>
            <p class="text-xs text-gray-400">Daftar faktur pesanan yang masuk dalam pembukuan bulan {{ $months[$month] ?? '' }} {{ $year }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                        <th class="text-left px-5 py-3">No. Pesanan</th>
                        <th class="text-left px-5 py-3">Tanggal</th>
                        <th class="text-left px-5 py-3">Pelanggan</th>
                        <th class="text-center px-5 py-3">Status</th>
                        <th class="text-right px-5 py-3">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($validOrders as $order)
                    <tr class="hover:bg-gray-50/60 transition">
                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-gray-800">
                            #{{ $order->order_number }}
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-500">
                            {{ $order->created_at ? $order->created_at->format('d M Y, H:i') : '-' }}
                        </td>
                        <td class="px-5 py-3.5 text-xs font-semibold text-gray-800">
                            {{ $order->customer_name }}
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border
                                {{ $order->status === 'completed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                                {{ $order->status === 'completed' ? 'Selesai' : 'Diproses' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right font-extrabold text-gray-900">
                            Rp {{ number_format($order->total_value, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-xs text-gray-400">
                            Tidak ada transaksi yang disetujui pada bulan {{ $months[$month] ?? '' }} {{ $year }}.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if ($validOrders->count() > 0)
                <tfoot>
                    <tr class="bg-gray-50 border-t border-gray-200">
                        <td colspan="4" class="px-5 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">
                            Total Pendapatan Periode Ini
                        </td>
                        <td class="px-5 py-3.5 text-right text-base font-extrabold text-emerald-700">
                            Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
