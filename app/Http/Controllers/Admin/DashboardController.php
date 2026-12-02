<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishListView;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
public function index()
    {
        $stats = [
            [
                'label'   => 'Total Barang',
                'value'   => Product::count(),
                'icon'    => 'fa-solid fa-box',
                'color'   => 'bg-blue-50',
                'icolor'  => 'text-blue-500',
            ],
            [
                'label'   => 'Total Kategori',
                'value'   => Category::count(),
                'icon'    => 'fa-solid fa-tags',
                'color'   => 'bg-green-50',
                'icolor'  => 'text-green-500',
            ],
            [
                'label'   => 'Total Pengguna',
                'value'   => User::where('role', 'user')->count(),
                'icon'    => 'fa-solid fa-users',
                'color'   => 'bg-amber-50',
                'icolor'  => 'text-amber-500',
            ],
            [
                'label'   => 'Barang difavoritkan',
                'value'   => Wishlist::count(),
                'icon'    => 'fa-solid fa-heart',
                'color'   => 'bg-rose-50',
                'icolor'  => 'text-rose-500',
            ],
        ];

        $wishlistData = Wishlist::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as total'))
            ->where('created_at', '>=', now()->subDays(6))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        $chartLabels = [];
        $chartValues = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $chartLabels[] = now()->subDays($i)->format('D');
            $stat = $wishlistData->firstWhere('date', $date);
            $chartValues[] = $stat ? $stat->total : 0;
        }
        $topCategories = Category::withCount('products')
            ->orderBy('products_count', 'desc')
            ->take(3)
            ->get();

        $popularProducts = Product::withCount('wishlists')
            ->orderBy('wishlists_count', 'desc')
            ->take(5)
            ->get();

        return view('dashboard.index', [
            'stats' => $stats,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'topCategories' => $topCategories,
            'popularProducts' => $popularProducts,
        ]);
    }

    public function wishlistAdmin()
    {
        $wishlists = WishListView::all();
        return view('dashboard.wishlist', [
            'wishlists' => $wishlists,
        ]);
    }

    public function location()
    {
        $locations = Location::with(['inventories.product.category'])
            ->withCount('inventories')
            ->withSum('inventories as total_stock_pcs', 'stock_pcs')
            ->get();

        return view('dashboard.location', compact('locations'));
    }

    public function storeLocation(Request $request)
    {
        $request->validate([
            'unit_name' => 'required|string|max:255',
            'address'   => 'nullable|string|max:500',
        ], [
            'unit_name.required' => 'Nama lokasi gudang wajib diisi.',
        ]);

        Location::create([
            'unit_name' => $request->unit_name,
            'address'   => $request->address,
        ]);

        return redirect()->back()->with('success', 'Lokasi gudang baru berhasil ditambahkan.');
    }

    public function monthlyReport(Request $request)
    {
        $month = (int) ($request->input('month') ?: now()->month);
        $year  = (int) ($request->input('year') ?: now()->year);

        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd   = Carbon::create($year, $month, 1)->endOfMonth();

        // Pesanan yang disetujui (processed) atau selesai (completed) pada bulan terpilih
        $validOrders = Order::with(['orderItems.product', 'orderItems.productUnit', 'user'])
            ->whereIn('status', ['processed', 'completed'])
            ->whereBetween('updated_at', [$periodStart, $periodEnd])
            ->latest('updated_at')
            ->get();

        // Pesanan dibatalkan / ditolak pada bulan terpilih
        $cancelledCount = Order::where('status', 'cancelled')
            ->whereBetween('updated_at', [$periodStart, $periodEnd])
            ->count();

        // Pesanan masih pending yang masuk pada bulan terpilih
        $pendingCount = Order::where('status', 'pending')
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->count();

        $totalRevenue = $validOrders->sum('total_value');
        $totalOrders  = $validOrders->count();

        // Rekap barang terlaris berdasarkan transaksi valid bulan tersebut
        $validOrderIds = $validOrders->pluck('id');
        $topSellingItems = OrderItem::with(['product', 'productUnit'])
            ->whereIn('order_id', $validOrderIds)
            ->get()
            ->groupBy('product_id')
            ->map(function ($items) {
                $first = $items->first();
                $totalQtyPack = $items->sum('quantity');
                $totalPcs = $items->sum(function ($i) {
                    $factor = $i->productUnit ? ($i->productUnit->conversion_factor ?? 1) : 1;
                    return $i->quantity * $factor;
                });
                $totalSales = $items->sum(function ($i) {
                    return $i->quantity * $i->price_at_purchase;
                });

                return (object) [
                    'product_name'   => $first->product->name ?? 'Produk Dihapus',
                    'unit_name'      => $first->productUnit->unit_name ?? 'Kemasan',
                    'total_qty_pack' => $totalQtyPack,
                    'total_pcs'      => $totalPcs,
                    'total_sales'    => $totalSales,
                ];
            })
            ->sortByDesc('total_sales')
            ->values();

        $totalPackSold = $topSellingItems->sum('total_qty_pack');

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('dashboard.monthly-report', compact(
            'month',
            'year',
            'months',
            'validOrders',
            'cancelledCount',
            'pendingCount',
            'totalRevenue',
            'totalOrders',
            'totalPackSold',
            'topSellingItems'
        ));
    }
}
