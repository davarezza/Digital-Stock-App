<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['user', 'orderItems.product.productUnits', 'orderItems.productUnit'])
            ->latest()
            ->paginate(10);

        return view('admin.orders.index', compact('orders'));
    }

    public function edit(Order $order)
    {
        $order->load(['user', 'orderItems.product.productUnits', 'orderItems.productUnit']);

        return view('admin.orders.edit', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,processed,completed,cancelled',
        ]);

        $newStatus = $request->status;
        $oldStatus = $order->status;

        if ($newStatus === $oldStatus) {
            return redirect()->back()->with('info', 'Tidak ada perubahan status pesanan.');
        }

        $order->load(['orderItems.product.productUnits', 'orderItems.productUnit']);

        try {
            DB::transaction(function () use ($order, $oldStatus, $newStatus) {
                // KASUS A: Owner Menyetujui / Memproses Pesanan (pending -> processed / completed)
                if ($oldStatus === 'pending' && in_array($newStatus, ['processed', 'completed'])) {
                    // 1. Validasi kecukupan stok seluruh item terlebih dahulu
                    foreach ($order->orderItems as $item) {
                        $product = Product::lockForUpdate()->find($item->product_id);
                        $unit = $item->productUnit ?? $product->productUnits->sortByDesc('conversion_factor')->first();
                        $factor = $unit ? $unit->conversion_factor : 1;
                        $neededPcs = $item->quantity * $factor;

                        if (!$product || $product->stock < $neededPcs) {
                            $unitName = $unit->unit_name ?? 'Unit';
                            $availUnit = $factor > 0 ? floor(($product->stock ?? 0) / $factor) : 0;
                            throw new \Exception(
                                "Stok '{$product->name}' belum mencukupi! Dibutuhkan {$item->quantity} {$unitName} ({$neededPcs} Pcs), tersedia {$availUnit} {$unitName} ({$product->stock} Pcs). Silakan tambah stok barang terlebih dahulu."
                            );
                        }
                    }

                    // 2. Potong stok di tabel products & inventories
                    foreach ($order->orderItems as $item) {
                        $product = Product::lockForUpdate()->find($item->product_id);
                        $unit = $item->productUnit ?? $product->productUnits->sortByDesc('conversion_factor')->first();
                        $factor = $unit ? $unit->conversion_factor : 1;
                        $deductPcs = $item->quantity * $factor;

                        $product->decrement('stock', $deductPcs);

                        // Potong stok pada lokasi gudang yang tersedia
                        $remainingToDeduct = $deductPcs;
                        $inventories = Inventory::where('product_id', $product->id)
                            ->where('stock_pcs', '>', 0)
                            ->orderByDesc('stock_pcs')
                            ->get();

                        foreach ($inventories as $inv) {
                            if ($remainingToDeduct <= 0) break;
                            $take = min($inv->stock_pcs, $remainingToDeduct);
                            $inv->decrement('stock_pcs', $take);
                            $remainingToDeduct -= $take;
                        }
                    }
                }

                // KASUS B: Owner Menolak / Membatalkan Pesanan yang Sudah Terlanjur Diproses (processed -> cancelled)
                if (in_array($oldStatus, ['processed', 'completed']) && $newStatus === 'cancelled') {
                    foreach ($order->orderItems as $item) {
                        $product = Product::lockForUpdate()->find($item->product_id);
                        if (!$product) continue;

                        $unit = $item->productUnit ?? $product->productUnits->sortByDesc('conversion_factor')->first();
                        $factor = $unit ? $unit->conversion_factor : 1;
                        $returnPcs = $item->quantity * $factor;

                        $product->increment('stock', $returnPcs);

                        $mainInv = Inventory::where('product_id', $product->id)->orderBy('location_id')->first();
                        if ($mainInv) {
                            $mainInv->increment('stock_pcs', $returnPcs);
                        }
                    }
                }

                $order->status = $newStatus;
                $order->save();
            });
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $messages = [
            'processed' => 'Pesanan disetujui dan stok gudang otomatis terpotong.',
            'completed' => 'Pesanan ditandai selesai.',
            'cancelled' => 'Pesanan ditolak / dibatalkan.',
            'pending'   => 'Status dikembalikan ke menunggu persetujuan.',
        ];

        return redirect()->route('admin.orders.index')->with('success', $messages[$newStatus] ?? 'Status pesanan diperbarui.');
    }
}
