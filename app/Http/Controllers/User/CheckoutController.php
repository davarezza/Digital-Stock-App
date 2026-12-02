<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function myOrders()
    {
        $orders = Order::with(['orderItems.product', 'orderItems.productUnit'])
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('user.orders', compact('orders'));
    }

    public function checkoutWhatsapp(Request $request)
    {
        $user = Auth::user();
        $wishlists = Wishlist::with(['product.productUnits.productPrices'])
            ->where('user_id', $user->id)
            ->get();

        if ($wishlists->isEmpty()) {
            return redirect()->route('wishlist.index')
                ->with('error', 'Daftar wishlist Anda masih kosong.');
        }

        $ownerPhone = env('OWNER_WA_PHONE', '6281234567890');

        // 1. Cegah klik iseng / order ganda dalam 5 menit terakhir
        $recentPendingOrder = Order::with(['orderItems.product', 'orderItems.productUnit'])
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->latest()
            ->first();

        if ($recentPendingOrder) {
            $waUrl = $this->generateWhatsAppUrl($recentPendingOrder, $ownerPhone);
            return redirect()->away($waUrl);
        }

        try {
            $order = DB::transaction(function () use ($user, $wishlists, $request) {
                $totalValue = 0;
                $itemsData = [];

                foreach ($wishlists as $item) {
                    $product = $item->product;
                    if (!$product) continue;

                    $qty = (int) ($request->input("quantities.{$item->id}") ?? 1);
                    $qty = max(1, $qty);

                    $unitId = $request->input("units.{$item->id}");
                    $unit = $unitId
                        ? $product->productUnits->where('id', $unitId)->first()
                        : $product->productUnits->sortByDesc('conversion_factor')->first();

                    $unitPrice = $product->price;
                    $resolvedUnitId = null;

                    if ($unit) {
                        $resolvedUnitId = $unit->id;
                        $applicablePrice = $unit->productPrices
                            ->where('min_quantity', '<=', $qty)
                            ->sortByDesc('min_quantity')
                            ->first();

                        if ($applicablePrice) {
                            $unitPrice = $applicablePrice->price;
                        }
                    }

                    $subtotal = $unitPrice * $qty;
                    $totalValue += $subtotal;

                    $itemsData[] = [
                        'product_id'        => $product->id,
                        'product_unit_id'   => $resolvedUnitId,
                        'quantity'          => $qty,
                        'price_at_purchase' => $unitPrice,
                    ];
                }

                // Buat Record Order Utama
                $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(4));
                $newOrder = Order::create([
                    'order_number'   => $orderNumber,
                    'user_id'        => $user->id,
                    'customer_name'  => $user->name,
                    'customer_phone' => $request->input('customer_phone') ?: ($user->phone_number ?? '-'),
                    'order_type'     => 'whatsapp',
                    'total_value'    => $totalValue,
                    'status'         => 'pending',
                ]);

                // Simpan Rincian ke Order Items
                foreach ($itemsData as $data) {
                    OrderItem::create([
                        'order_id'          => $newOrder->id,
                        'product_id'        => $data['product_id'],
                        'product_unit_id'   => $data['product_unit_id'],
                        'quantity'          => $data['quantity'],
                        'price_at_purchase' => $data['price_at_purchase'],
                    ]);
                }

                return $newOrder->load(['orderItems.product', 'orderItems.productUnit']);
            });

            $waUrl = $this->generateWhatsAppUrl($order, $ownerPhone);
            return redirect()->away($waUrl);

        } catch (\Exception $e) {
            return redirect()->route('wishlist.index')
                ->with('error', 'Terjadi kesalahan saat memproses pesanan: ' . $e->getMessage());
        }
    }

    private function generateWhatsAppUrl(Order $order, string $ownerPhone): string
    {
        $message  = "Halo Admin Digital Stock, saya ingin konfirmasi pesanan:\n\n";
        $message .= "*No. Pesanan:* #{$order->order_number}\n";
        $message .= "*Nama:* {$order->customer_name}\n";
        $message .= "*No. HP:* {$order->customer_phone}\n\n";
        $message .= "*Rincian Pesanan:*\n";

        foreach ($order->orderItems as $idx => $item) {
            $no = $idx + 1;
            $productName = $item->product->name ?? 'Produk';
            $unitName = $item->productUnit->unit_name ?? ($item->product->unit_description ?? 'Unit');
            $hargaFormat = number_format($item->price_at_purchase, 0, ',', '.');

            $message .= "{$no}. {$productName} ({$item->quantity} {$unitName}) - @Rp {$hargaFormat}\n";
        }

        $totalFormat = number_format($order->total_value, 0, ',', '.');
        $message .= "\n*Estimasi Total:* Rp {$totalFormat}\n";
        $message .= "\nMohon konfirmasi ketersediaan stoknya. Terima kasih!";

        return "https://wa.me/{$ownerPhone}?text=" . urlencode($message);
    }
}
