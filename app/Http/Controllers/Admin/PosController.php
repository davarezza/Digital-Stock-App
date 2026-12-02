<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function index()
    {
        $products = Product::with(['productUnits.productPrices', 'inventories'])
            ->where('is_visible', true)
            ->orderBy('name')
            ->get();

        $locations = Location::all();

        $recentWalkInOrders = Order::with(['orderItems.product', 'orderItems.productUnit'])
            ->where('order_type', 'walk_in')
            ->latest()
            ->limit(10)
            ->get();

        // Siapkan data JSON ringan untuk kalkulasi otomatis harga & stok di antarmuka kasir
        $productsJson = $products->map(function ($p) {
            return [
                'id'           => $p->id,
                'name'         => $p->name,
                'defaultPrice' => (float) $p->price,
                'totalStock'   => (int) $p->stock,
                'inventories'  => $p->inventories->pluck('stock_pcs', 'location_id'),
                'units'        => $p->productUnits->map(function ($u) {
                    return [
                        'id'                => $u->id,
                        'unit_name'         => $u->unit_name,
                        'conversion_factor' => (int) $u->conversion_factor,
                        'prices'            => $u->productPrices->sortByDesc('min_quantity')->values()->map(function ($pr) {
                            return [
                                'price_type'   => $pr->price_type,
                                'price'        => (float) $pr->price,
                                'min_quantity' => (int) $pr->min_quantity,
                            ];
                        }),
                    ];
                }),
            ];
        });

        return view('dashboard.pos', compact(
            'products',
            'locations',
            'recentWalkInOrders',
            'productsJson'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name'          => 'nullable|string|max:255',
            'customer_phone'         => 'nullable|string|max:30',
            'location_id'            => 'required|exists:locations,id',
            'items'                  => 'required|array|min:1',
            'items.*.product_id'     => 'required|exists:products,id',
            'items.*.product_unit_id'=> 'required|exists:product_units,id',
            'items.*.quantity'       => 'required|integer|min:1',
        ]);

        try {
            $order = DB::transaction(function () use ($validated) {
                $totalValue = 0;
                $preparedItems = [];

                foreach ($validated['items'] as $row) {
                    $product = Product::with('productUnits.productPrices')->findOrFail($row['product_id']);
                    $unit = $product->productUnits->where('id', $row['product_unit_id'])->first();

                    if (!$unit) {
                        throw new \Exception("Satuan tidak valid untuk produk {$product->name}.");
                    }

                    $qty = (int) $row['quantity'];
                    $requiredPcs = $qty * $unit->conversion_factor;

                    // Cek dan kunci saldo stok di lokasi gudang transaksi (ACID Transaction)
                    $inventory = Inventory::where('product_id', $product->id)
                        ->where('location_id', $validated['location_id'])
                        ->lockForUpdate()
                        ->first();

                    $availablePcs = $inventory ? $inventory->stock_pcs : 0;

                    if ($availablePcs < $requiredPcs) {
                        throw new \Exception("Stok '{$product->name}' di lokasi gudang tersebut tidak mencukupi (Tersedia: {$availablePcs} Pcs, Dibutuhkan: {$requiredPcs} Pcs).");
                    }

                    // Tentukan harga tier (reguler vs grosir) berdasarkan min_quantity
                    $applicablePrice = $unit->productPrices
                        ->where('min_quantity', '<=', $qty)
                        ->sortByDesc('min_quantity')
                        ->first();

                    $unitPrice = $applicablePrice ? (float) $applicablePrice->price : (float) $product->price;
                    $subtotal  = $unitPrice * $qty;
                    $totalValue += $subtotal;

                    $preparedItems[] = [
                        'product'         => $product,
                        'inventory'       => $inventory,
                        'product_unit_id' => $unit->id,
                        'quantity'        => $qty,
                        'required_pcs'    => $requiredPcs,
                        'unit_price'      => $unitPrice,
                    ];
                }

                // Buat Order Walk-In dengan status langsung selesai (completed)
                $orderNumber = 'POS-' . date('Ymd') . '-' . strtoupper(Str::random(4));
                $newOrder = Order::create([
                    'order_number'   => $orderNumber,
                    'user_id'        => Auth::id(),
                    'customer_name'  => !empty($validated['customer_name']) ? $validated['customer_name'] : 'Pelanggan Walk-In',
                    'customer_phone' => !empty($validated['customer_phone']) ? $validated['customer_phone'] : '-',
                    'order_type'     => 'walk_in',
                    'total_value'    => $totalValue,
                    'status'         => 'completed',
                ]);

                // Simpan rincian & potong stok fisik gudang + master produk
                foreach ($preparedItems as $item) {
                    OrderItem::create([
                        'order_id'          => $newOrder->id,
                        'product_id'        => $item['product']->id,
                        'product_unit_id'   => $item['product_unit_id'],
                        'quantity'          => $item['quantity'],
                        'price_at_purchase' => $item['unit_price'],
                    ]);

                    $item['inventory']->decrement('stock_pcs', $item['required_pcs']);
                    $item['product']->decrement('stock', $item['required_pcs']);
                }

                return $newOrder;
            });

            return back()->with('success', "Transaksi POS #{$order->order_number} sebesar Rp " . number_format($order->total_value, 0, ',', '.') . " berhasil dicatat dan stok telah dipotong.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
