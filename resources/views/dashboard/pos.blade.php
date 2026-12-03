@extends('layouts.master')

@section('title')
    <title>{{ config('app.name') }} | Kasir POS Walk-In</title>
@endsection

@section('container')
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-0.5">Point of Sale (P2.1)</p>
        <h1 class="text-xl font-extrabold text-gray-900">Kasir Penjualan Langsung (Walk-In)</h1>
    </div>
    <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-3 py-1.5 rounded-lg border border-gray-200">
        Kasir: {{ auth()->user()->name }}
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

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    {{-- Form Transaksi Kasir (2 Kolom) --}}
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <form action="{{ route('admin.pos.store') }}" method="POST" id="pos-form">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Gudang Stok</label>
                    <select name="location_id" id="location-select" required
                        class="w-full px-3 py-2 text-xs font-semibold text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('location_id', 1) == $loc->id ? 'selected' : '' }}>
                                {{ $loc->unit_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Toko Langganan (B2B)</label>
                    <select name="customer_id" id="customer-select" onchange="toggleCustomerManual()"
                        class="w-full px-3 py-2 text-xs font-semibold text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                        <option value="">-- Pembeli Umum / Walk-In --</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                                {{ $cust->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="manual-customer-box" class="{{ old('customer_id') ? 'opacity-50' : '' }}">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Nama Pembeli</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}"
                        placeholder="Default: Pelanggan Walk-In"
                        class="w-full px-3 py-2 text-xs font-medium text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Metode Pembayaran</label>
                    <select name="payment_method" id="payment-method-select" onchange="toggleKasbonFields()"
                        class="w-full px-3 py-2 text-xs font-bold text-gray-800 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:bg-white">
                        <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Tunai / Lunas</option>
                        <option value="kasbon" {{ old('payment_method') === 'kasbon' ? 'selected' : '' }}>Kasbon / Tempo</option>
                    </select>
                </div>
            </div>

            {{-- Panel Khusus Kasbon / Tempo --}}
            <div id="kasbon-fields" class="{{ old('payment_method') === 'kasbon' ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5 p-3.5 rounded-xl bg-amber-50/80 border border-amber-200">
                <div>
                    <label class="block text-[11px] font-bold text-amber-900 uppercase mb-1">Jatuh Tempo Pelunasan <span class="text-rose-500">*</span></label>
                    <input type="date" name="due_date" value="{{ old('due_date', now()->addDays(7)->format('Y-m-d')) }}"
                        class="w-full px-3 py-2 text-xs font-semibold text-gray-800 bg-white border border-amber-300 rounded-xl focus:outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-amber-900 uppercase mb-1">Uang Muka / DP (Opsional)</label>
                    <input type="number" name="down_payment" min="0" value="{{ old('down_payment', 0) }}"
                        class="w-full px-3 py-2 text-xs font-semibold text-gray-800 bg-white border border-amber-300 rounded-xl focus:outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-amber-900 uppercase mb-1">No. WhatsApp Penagihan</label>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="628xxx"
                        class="w-full px-3 py-2 text-xs font-medium text-gray-800 bg-white border border-amber-300 rounded-xl focus:outline-none">
                </div>
            </div>

            <div class="flex items-center justify-between mb-3 pt-2 border-t border-gray-100">
                <h2 class="text-xs font-extrabold text-gray-800 uppercase tracking-wider">Daftar Barang Dibeli</h2>
                <button type="button" onclick="addPosRow()"
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-3 py-1.5 rounded-xl transition">
                    <i class="fa-solid fa-plus text-[11px]"></i>
                    Tambah Barang
                </button>
            </div>

            <div id="pos-items-container" class="space-y-3 mb-5">
                {{-- Baris item dirender otomatis oleh JavaScript --}}
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <span class="block text-[11px] font-bold text-gray-400 uppercase">Total Pembayaran</span>
                    <span id="grand-total-display" class="text-2xl font-extrabold text-gray-900">Rp 0</span>
                </div>

                <button type="submit"
                    class="inline-flex items-center gap-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold px-6 py-3 rounded-xl transition shadow-sm">
                    <i class="fa-solid fa-check"></i>
                    Simpan & Selesaikan Transaksi
                </button>
            </div>
        </form>
    </div>

    {{-- Riwayat Transaksi Walk-In Terbaru (1 Kolom) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
        <div class="px-5 py-4 border-b border-gray-100 bg-gray-50/60">
            <h2 class="text-xs font-extrabold text-gray-800 uppercase tracking-wider">Riwayat Kasir Walk-In Terbaru</h2>
            <p class="text-[11px] text-gray-400 mt-0.5">Otomatis masuk ke Laporan Bulanan</p>
        </div>

        <div class="divide-y divide-gray-100 overflow-y-auto max-h-115">
            @forelse ($recentWalkInOrders as $ord)
                <div class="p-4 hover:bg-gray-50/60 transition">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-mono text-xs font-bold text-gray-800">#{{ $ord->order_number }}</span>
                        <span class="text-xs font-extrabold text-emerald-700">
                            Rp {{ number_format($ord->total_value, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-xs font-semibold text-gray-700">{{ $ord->customer_name }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">
                        {{ $ord->created_at ? $ord->created_at->format('d M Y, H:i') : '-' }}
                        &bull; {{ $ord->orderItems->count() }} item
                    </p>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-gray-400">
                    Belum ada transaksi POS walk-in tercatat.
                </div>
            @endforelse
        </div>
    </div>
</div>

<script>
    const posProducts = @json($productsJson);
    let rowIndex = 0;

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function toggleKasbonFields() {
        const method = document.getElementById('payment-method-select').value;
        const box = document.getElementById('kasbon-fields');
        method === 'kasbon' ? box.classList.remove('hidden') : box.classList.add('hidden');
    }

    function toggleCustomerManual() {
        const custId = document.getElementById('customer-select').value;
        const manualBox = document.getElementById('manual-customer-box');
        custId ? manualBox.classList.add('opacity-50') : manualBox.classList.remove('opacity-50');
    }

    function addPosRow() {
        const container = document.getElementById('pos-items-container');
        const idx = rowIndex++;

        const productOptions = posProducts.map(p =>
            `<option value="${p.id}">${p.name}</option>`
        ).join('');

        const rowHtml = `
            <div class="pos-row p-3.5 rounded-xl bg-gray-50/80 border border-gray-200/80 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end" data-row="${idx}">
                <div class="sm:col-span-4">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Produk</label>
                    <select name="items[${idx}][product_id]" onchange="onProductChange(${idx})" required
                        class="product-select w-full px-2.5 py-2 text-xs font-semibold text-gray-800 bg-white border border-gray-200 rounded-lg focus:outline-none">
                        <option value="">-- Pilih Barang --</option>
                        ${productOptions}
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Satuan</label>
                    <select name="items[${idx}][product_unit_id]" onchange="recalculateTotals()" required
                        class="unit-select w-full px-2.5 py-2 text-xs font-semibold text-gray-800 bg-white border border-gray-200 rounded-lg focus:outline-none">
                        <option value="">- Satuan -</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">Qty</label>
                    <input type="number" name="items[${idx}][quantity]" value="1" min="1" oninput="recalculateTotals()" required
                        class="qty-input w-full px-2.5 py-2 text-xs font-bold text-gray-800 bg-white border border-gray-200 rounded-lg focus:outline-none">
                </div>

                <div class="sm:col-span-2 text-right">
                    <span class="tier-badge hidden text-[10px] font-bold text-emerald-600 block">Harga Grosir</span>
                    <span class="stock-info text-[10px] text-gray-400 block">Stok: -</span>
                    <span class="subtotal-text text-xs font-extrabold text-gray-900">Rp 0</span>
                </div>

                <div class="sm:col-span-1 flex justify-end">
                    <button type="button" onclick="removePosRow(this)"
                        class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center transition"
                        title="Hapus Baris">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', rowHtml);
    }

    function removePosRow(btn) {
        const rows = document.querySelectorAll('.pos-row');
        if (rows.length <= 1) return;
        btn.closest('.pos-row').remove();
        recalculateTotals();
    }

    function onProductChange(idx) {
        const row = document.querySelector(`.pos-row[data-row="${idx}"]`);
        const productId = parseInt(row.querySelector('.product-select').value);
        const unitSelect = row.querySelector('.unit-select');

        unitSelect.innerHTML = '<option value="">- Satuan -</option>';

        const product = posProducts.find(p => p.id === productId);
        if (product && product.units) {
            product.units.forEach((u, i) => {
                const selected = i === 0 ? 'selected' : '';
                unitSelect.insertAdjacentHTML('beforeend',
                    `<option value="${u.id}" ${selected}>${u.unit_name} (${u.conversion_factor} Pcs)</option>`
                );
            });
        }

        recalculateTotals();
    }

    function recalculateTotals() {
        const locationId = document.getElementById('location-select').value;
        let grandTotal = 0;

        document.querySelectorAll('.pos-row').forEach(row => {
            const productId = parseInt(row.querySelector('.product-select').value);
            const unitId = parseInt(row.querySelector('.unit-select').value);
            const qty = Math.max(1, parseInt(row.querySelector('.qty-input').value) || 1);

            const stockInfoEl = row.querySelector('.stock-info');
            const tierBadgeEl = row.querySelector('.tier-badge');
            const subtotalEl = row.querySelector('.subtotal-text');

            const product = posProducts.find(p => p.id === productId);
            if (!product) {
                stockInfoEl.textContent = 'Stok: -';
                subtotalEl.textContent = 'Rp 0';
                tierBadgeEl.classList.add('hidden');
                return;
            }

            const locStock = product.inventories && product.inventories[locationId] !== undefined
                ? product.inventories[locationId]
                : 0;
            stockInfoEl.textContent = `Stok Gudang: ${locStock} Pcs`;

            let unitPrice = product.defaultPrice;
            let isGrosir = false;

            const unit = product.units.find(u => u.id === unitId);
            if (unit && unit.prices && unit.prices.length > 0) {
                const matchedPrice = unit.prices.find(pr => pr.min_quantity <= qty);
                if (matchedPrice) {
                    unitPrice = matchedPrice.price;
                    isGrosir = matchedPrice.price_type === 'grosir';
                }
            }

            if (isGrosir) {
                tierBadgeEl.classList.remove('hidden');
            } else {
                tierBadgeEl.classList.add('hidden');
            }

            const subtotal = unitPrice * qty;
            grandTotal += subtotal;
            subtotalEl.textContent = formatRupiah(subtotal);
        });

        document.getElementById('grand-total-display').textContent = formatRupiah(grandTotal);
    }

    document.getElementById('location-select').addEventListener('change', recalculateTotals);

    document.addEventListener('DOMContentLoaded', () => {
        addPosRow();
    });
</script>
@endsection
