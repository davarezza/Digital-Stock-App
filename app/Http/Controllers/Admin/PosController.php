<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\User;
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

        $customers = User::where('role', 'user')
            ->orderBy('name')
            ->get();

        $recentWalkInOrders = Order::with(['orderItems.product', 'orderItems.productUnit'])
            ->where('order_type', 'walk_in')
            ->latest()
            ->limit(10)
            ->get();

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
            'customers',
            'recentWalkInOrders',
            'productsJson'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id'             => 'nullable|exists:users,id',
            'customer_name'           => 'nullable|string|max:255',
            'customer_phone'          => 'nullable|string|max:30',
            'location_id'             => 'required|exists:locations,id',
            'payment_method'          => 'required|in:cash,kasbon',
            'due_date'                => 'required_if:payment_method,kasbon|nullable|date|after_or_equal:today',
            'down_payment'            => 'nullable|numeric|min:0',
            'items'                   => 'required|array|min:1',
            'items.*.product_id'      => 'required|exists:products,id',
            'items.*.product_unit_id' => 'required|exists:product_units,id',
            'items.*.quantity'        => 'required|integer|min:1',
        ], [
            'due_date.required_if' => 'Tanggal jatuh tempo wajib diisi untuk transaksi Kasbon / Tempo.',
        ]);

        try {
            $result = DB::transaction(function () use ($validated) {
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

                    $inventory = Inventory::where('product_id', $product->id)
                        ->where('location_id', $validated['location_id'])
                        ->lockForUpdate()
                        ->first();

                    $availablePcs = $inventory ? $inventory->stock_pcs : 0;

                    if ($availablePcs < $requiredPcs) {
                        throw new \Exception("Stok '{$product->name}' di gudang tersebut tidak mencukupi (Tersedia: {$availablePcs} Pcs, Dibutuhkan: {$requiredPcs} Pcs).");
                    }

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

                // Tentukan identitas pelanggan
                $customerUser  = !empty($validated['customer_id']) ? User::find($validated['customer_id']) : null;
                $customerName  = $customerUser ? $customerUser->name : (!empty($validated['customer_name']) ? $validated['customer_name'] : 'Pelanggan Walk-In');
                $customerPhone = $customerUser && $customerUser->phone_number ? $customerUser->phone_number : (!empty($validated['customer_phone']) ? $validated['customer_phone'] : '-');

                if ($validated['payment_method'] === 'kasbon' && $customerName === 'Pelanggan Walk-In') {
                    throw new \Exception('Pilih akun toko langganan atau isi nama pembeli untuk transaksi Kasbon / Tempo.');
                }

                // Cek batas kredit (credit_limit) jika menggunakan akun pelanggan terdaftar
                if ($validated['payment_method'] === 'kasbon' && $customerUser && $customerUser->credit_limit > 0) {
                    $activeDebt = Receivable::where('user_id', $customerUser->id)
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->get()
                        ->sum(fn ($r) => $r->remaining_amount);

                    $dp = (float) ($validated['down_payment'] ?? 0);
                    $newDebt = max(0, $totalValue - $dp);

                    if (($activeDebt + $newDebt) > (float) $customerUser->credit_limit) {
                        throw new \Exception("Transaksi ditolak: Total piutang melebihi batas kredit pelanggan (Limit: Rp " . number_format($customerUser->credit_limit, 0, ',', '.') . ").");
                    }
                }

                $orderNumber = 'POS-' . date('Ymd') . '-' . strtoupper(Str::random(4));
                $newOrder = Order::create([
                    'order_number'   => $orderNumber,
                    'user_id'        => $customerUser ? $customerUser->id : Auth::id(),
                    'customer_name'  => $customerName,
                    'customer_phone' => $customerPhone,
                    'order_type'     => 'walk_in',
                    'total_value'    => $totalValue,
                    'status'         => 'completed',
                ]);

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

                // Jika metode pembayaran Kasbon / Tempo, catat ke tabel receivables
                if ($validated['payment_method'] === 'kasbon') {
                    $dp = min($totalValue, (float) ($validated['down_payment'] ?? 0));
                    $status = $dp >= $totalValue ? 'paid' : ($dp > 0 ? 'partial' : 'unpaid');

                    Receivable::create([
                        'invoice_code'   => 'KBN-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                        'order_id'       => $newOrder->id,
                        'user_id'        => $customerUser?->id,
                        'customer_name'  => $customerName,
                        'customer_phone' => $customerPhone,
                        'total_amount'   => $totalValue,
                        'paid_amount'    => $dp,
                        'due_date'       => $validated['due_date'],
                        'status'         => $status,
                        'notes'          => 'Kasbon dari transaksi Kasir POS #' . $orderNumber,
                    ]);
                }

                return $newOrder;
            });

            $label = $validated['payment_method'] === 'kasbon' ? 'Kasbon / Tempo' : 'Tunai';
            return back()->with('success', "Transaksi POS ({$label}) #{$result->order_number} sebesar Rp " . number_format($result->total_value, 0, ',', '.') . " berhasil dicatat.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
