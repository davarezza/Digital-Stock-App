<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('user')
            ->latest()
            ->paginate(10);

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['orderItems.product', 'orderItems.productUnit', 'user']);

        return view('admin.orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        $order->load(['orderItems.product', 'orderItems.productUnit']);

        return view('admin.orders.edit', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'customer_name'      => 'required|string|max:255',
            'customer_phone'     => 'required|string|max:20',
            'order_type'         => 'required|string',
            'status'             => 'required|in:pending,processed,completed,cancelled',
            'items'              => 'nullable|array',
            'items.*.quantity'   => 'required|integer|min:0',
        ]);

        $oldStatus = $order->status;
        $newStatus = $validated['status'];

        $allowedTransitions = [
            'pending'   => ['pending', 'processed', 'cancelled'],
            'processed' => ['processed', 'completed', 'cancelled'],
            'completed' => ['completed', 'cancelled'],
            'cancelled' => ['cancelled'],
        ];

        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [])) {
            return back()->withInput()
                ->withErrors(['status' => "Status pesanan tidak dapat diubah dari {$oldStatus} kembali ke {$newStatus}."]);
        }

        try {
            DB::transaction(function () use ($validated, $order, $oldStatus, $newStatus) {
                $order->load(['orderItems.product', 'orderItems.productUnit']);

                if (in_array($oldStatus, ['processed', 'completed'])) {
                    $this->adjustOrderStock($order, 'restore');
                }

                $newTotalValue = 0;
                if (!empty($validated['items'])) {
                    foreach ($order->orderItems as $item) {
                        if (isset($validated['items'][$item->id])) {
                            $newQty = (int) $validated['items'][$item->id]['quantity'];
                            if ($newQty <= 0) {
                                $item->delete();
                            } else {
                                $item->update(['quantity' => $newQty]);
                                $newTotalValue += ($item->price_at_purchase * $newQty);
                            }
                        } else {
                            $newTotalValue += ($item->price_at_purchase * $item->quantity);
                        }
                    }
                } else {
                    foreach ($order->orderItems as $item) {
                        $newTotalValue += ($item->price_at_purchase * $item->quantity);
                    }
                }

                $order->update([
                    'customer_name'  => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'order_type'     => $validated['order_type'],
                    'total_value'    => $newTotalValue,
                    'status'         => $newStatus,
                ]);

                $order->load(['orderItems.product', 'orderItems.productUnit']);
                if (in_array($newStatus, ['processed', 'completed'])) {
                    $this->adjustOrderStock($order, 'deduct');
                }
            });

            return redirect()->route('admin.orders.show', $order->id)
                ->with('success', 'Pesanan berhasil diperbarui dan stok telah disesuaikan.');

        } catch (\Exception $e) {
            return back()->withInput()
                ->withErrors(['error' => 'Gagal memperbarui pesanan: ' . $e->getMessage()]);
        }
    }

    public function destroy(Order $order)
    {
        DB::transaction(function () use ($order) {
            if (in_array($order->status, ['processed', 'completed'])) {
                $order->load(['orderItems.product', 'orderItems.productUnit']);
                $this->adjustOrderStock($order, 'restore');
            }
            $order->delete();
        });

        return redirect()->route('admin.orders.index')
            ->with('success', 'Pesanan berhasil dihapus.');
    }

    private function adjustOrderStock(Order $order, string $action): void
    {
        foreach ($order->orderItems as $item) {
            $product = $item->product;
            if (!$product) continue;

            $conversionFactor = $item->productUnit ? ($item->productUnit->conversion_factor ?? 1) : 1;
            $totalPcs = $item->quantity * $conversionFactor;

            if ($action === 'deduct') {
                $product->decrement('stock', $totalPcs);
            } else {
                $product->increment('stock', $totalPcs);
            }

            $inventory = Inventory::where('product_id', $product->id)
                ->orderByDesc('stock_pcs')
                ->first();

            if ($inventory) {
                if ($action === 'deduct') {
                    $inventory->decrement('stock_pcs', $totalPcs);
                } else {
                    $inventory->increment('stock_pcs', $totalPcs);
                }
            }
        }
    }
}
