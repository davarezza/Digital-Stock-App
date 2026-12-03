@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Kasbon & Piutang Pelanggan</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Keuangan & Piutang B2B</p>
        <h1 class="text-xl font-extrabold text-gray-900">Catatan Kasbon & Tempo Pelanggan</h1>
    </div>
    <button type="button" onclick="document.getElementById('add-kasbon-box').classList.toggle('hidden')"
        class="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm">
        <i class="fa-solid fa-plus text-xs"></i>
        Catat Kasbon Manual
    </button>
</div>

@if (session('success'))
    <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold flex items-center gap-2.5">
        <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
        <span>{{ session('success') }}</span>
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

{{-- Kartu Ringkasan Piutang & Peringatan Jatuh Tempo --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <span class="text-[11px] font-bold text-gray-400 uppercase">Total Sisa Piutang Aktif</span>
        <p class="text-xl font-extrabold text-gray-900 mt-1">Rp {{ number_format($totalRemaining, 0, ',', '.') }}</p>
    </div>

    <div class="bg-rose-50/70 rounded-2xl border border-rose-200 shadow-sm p-4">
        <span class="text-[11px] font-bold text-rose-700 uppercase">Lewat Jatuh Tempo (Overdue)</span>
        <p class="text-xl font-extrabold text-rose-700 mt-1">{{ $overdueCount }} Tagihan</p>
    </div>

    <div class="bg-amber-50/70 rounded-2xl border border-amber-200 shadow-sm p-4">
        <span class="text-[11px] font-bold text-amber-800 uppercase">Mendekati Jatuh Tempo (H-3)</span>
        <p class="text-xl font-extrabold text-amber-800 mt-1">{{ $dueSoonCount }} Tagihan</p>
    </div>
</div>

{{-- Form Catat Kasbon Manual --}}
<div id="add-kasbon-box" class="{{ $errors->any() ? '' : 'hidden' }} mb-6 bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
    <h2 class="text-xs font-extrabold text-gray-800 uppercase tracking-wider mb-3">Input Catatan Kasbon Baru</h2>
    <form action="{{ route('admin.receivables.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Akun Toko (Opsional)</label>
            <select name="user_id" class="w-full px-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-xl">
                <option value="">-- Manual --</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Nama Pelanggan / Toko</label>
            <input type="text" name="customer_name" placeholder="Contoh: Toko Barokah"
                class="w-full px-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-xl">
        </div>
        <div>
            <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Total Kasbon (Rp)</label>
            <input type="number" name="total_amount" min="1000" required placeholder="500000"
                class="w-full px-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-xl">
        </div>
        <div>
            <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">DP Awal (Rp)</label>
            <input type="number" name="paid_amount" min="0" value="0"
                class="w-full px-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-xl">
        </div>
        <div>
            <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Jatuh Tempo</label>
            <input type="date" name="due_date" value="{{ now()->addDays(7)->format('Y-m-d') }}" required
                class="w-full px-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-xl">
        </div>
        <div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl transition">
                Simpan Kasbon
            </button>
        </div>
    </form>
</div>

{{-- Filter Tab Status --}}
<div class="flex items-center gap-2 mb-4 flex-wrap">
    <a href="{{ route('admin.receivables.index', ['status' => 'active']) }}"
       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filter === 'active' ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 border border-gray-200' }}">
        Belum Lunas
    </a>
    <a href="{{ route('admin.receivables.index', ['status' => 'overdue']) }}"
       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filter === 'overdue' ? 'bg-rose-600 text-white' : 'bg-white text-rose-600 border border-rose-200' }}">
        Lewat Jatuh Tempo
    </a>
    <a href="{{ route('admin.receivables.index', ['status' => 'paid']) }}"
       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filter === 'paid' ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-700 border border-emerald-200' }}">
        Sudah Lunas
    </a>
    <a href="{{ route('admin.receivables.index', ['status' => 'all']) }}"
       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filter === 'all' ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 border border-gray-200' }}">
        Semua Riwayat
    </a>
</div>

{{-- Tabel Daftar Kasbon --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 bg-gray-50/60">
                    <th class="text-left px-5 py-3.5">Kode & Pelanggan</th>
                    <th class="text-left px-5 py-3.5">Jatuh Tempo</th>
                    <th class="text-right px-5 py-3.5">Total Tagihan</th>
                    <th class="text-right px-5 py-3.5">Sisa Piutang</th>
                    <th class="text-center px-5 py-3.5">Status</th>
                    <th class="text-left px-5 py-3.5">Input Pembayaran / Pelunasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($receivables as $rec)
                <tr class="hover:bg-gray-50/60 transition align-middle {{ $rec->is_overdue ? 'bg-rose-50/30' : '' }}">
                    <td class="px-5 py-4">
                        <span class="font-mono text-xs font-bold text-gray-800 block">#{{ $rec->invoice_code }}</span>
                        <span class="text-xs font-semibold text-gray-700">{{ $rec->customer_name }}</span>
                        @if ($rec->customer_phone && $rec->customer_phone !== '-')
                            <span class="block text-[11px] text-gray-400">WA: {{ $rec->customer_phone }}</span>
                        @endif
                    </td>

                    <td class="px-5 py-4 whitespace-nowrap text-xs">
                        <span class="font-bold {{ $rec->is_overdue ? 'text-rose-600' : 'text-gray-800' }}">
                            {{ $rec->due_date->format('d M Y') }}
                        </span>
                        @if ($rec->is_overdue)
                            <span class="block text-[10px] font-extrabold text-rose-600 uppercase">
                                Terlambat {{ $rec->due_date->diffInDays(now()) }} Hari
                            </span>
                        @elseif ($rec->status !== 'paid')
                            <span class="block text-[10px] text-gray-400">
                                {{ $rec->due_date->isToday() ? 'Jatuh Tempo Hari Ini' : 'Sisa ' . now()->startOfDay()->diffInDays($rec->due_date) . ' hari' }}
                            </span>
                        @endif
                    </td>

                    <td class="px-5 py-4 text-right whitespace-nowrap text-xs">
                        <span class="font-semibold text-gray-700 block">Rp {{ number_format($rec->total_amount, 0, ',', '.') }}</span>
                        <span class="text-[10px] text-gray-400">Terbayar: Rp {{ number_format($rec->paid_amount, 0, ',', '.') }}</span>
                    </td>

                    <td class="px-5 py-4 text-right whitespace-nowrap text-xs font-extrabold {{ $rec->remaining_amount > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                        Rp {{ number_format($rec->remaining_amount, 0, ',', '.') }}
                    </td>

                    <td class="px-5 py-4 text-center whitespace-nowrap">
                        @if ($rec->status === 'paid')
                            <span class="text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-full">Lunas</span>
                        @elseif ($rec->status === 'partial')
                            <span class="text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-1 rounded-full">Dicicil</span>
                        @else
                            <span class="text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-1 rounded-full">Belum Bayar</span>
                        @endif
                    </td>

                    <td class="px-5 py-4">
                        @if ($rec->status !== 'paid')
                            <form action="{{ route('admin.receivables.pay', $rec->id) }}" method="POST" class="flex items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="payment_amount" value="{{ $rec->remaining_amount }}" min="1" max="{{ $rec->remaining_amount }}" required
                                    class="w-28 px-2.5 py-1.5 text-xs font-semibold bg-gray-50 border border-gray-200 rounded-lg">
                                <button type="submit"
                                    class="text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg transition whitespace-nowrap">
                                    Bayar
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-gray-400 italic">Selesai</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-8 text-center text-xs text-gray-400">
                        Tidak ada data kasbon pada filter ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
