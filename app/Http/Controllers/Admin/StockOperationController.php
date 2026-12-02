<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockOperationController extends Controller
{
    public function index()
    {
        $products  = Product::with('productUnits')->orderBy('name')->get();
        $locations = Location::all();

        $transfers = DB::table('stock_transfers')
            ->join('products', 'stock_transfers.product_id', '=', 'products.id')
            ->join('locations as from_loc', 'stock_transfers.from_location_id', '=', 'from_loc.id')
            ->join('locations as to_loc', 'stock_transfers.to_location_id', '=', 'to_loc.id')
            ->join('users', 'stock_transfers.user_id', '=', 'users.id')
            ->select(
                'stock_transfers.*',
                'products.name as product_name',
                'from_loc.unit_name as from_location_name',
                'to_loc.unit_name as to_location_name',
                'users.name as operator_name'
            )
            ->orderByDesc('stock_transfers.created_at')
            ->limit(10)
            ->get();

        $adjustments = DB::table('stock_adjustments')
            ->join('products', 'stock_adjustments.product_id', '=', 'products.id')
            ->join('locations', 'stock_adjustments.location_id', '=', 'locations.id')
            ->join('users', 'stock_adjustments.user_id', '=', 'users.id')
            ->select(
                'stock_adjustments.*',
                'products.name as product_name',
                'locations.unit_name as location_name',
                'users.name as operator_name'
            )
            ->orderByDesc('stock_adjustments.created_at')
            ->limit(10)
            ->get();

        return view('dashboard.stock-operations', compact(
            'products',
            'locations',
            'transfers',
            'adjustments'
        ));
    }

    /**
     * UC-07: Mutasi Stok Antar-Gudang
     */
    public function storeTransfer(Request $request)
    {
        $validated = $request->validate([
            'product_id'       => 'required|exists:products,id',
            'product_unit_id'  => 'nullable|exists:product_units,id',
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id'   => 'required|exists:locations,id|different:from_location_id',
            'quantity'         => 'required|integer|min:1',
        ], [
            'to_location_id.different' => 'Gudang tujuan harus berbeda dengan gudang asal.',
        ]);

        $factor = 1;
        if (!empty($validated['product_unit_id'])) {
            $unit = ProductUnit::find($validated['product_unit_id']);
            if ($unit && $unit->product_id == $validated['product_id']) {
                $factor = $unit->conversion_factor;
            }
        }

        $qtyPcs = $validated['quantity'] * $factor;

        try {
            DB::transaction(function () use ($validated, $qtyPcs) {
                $fromInventory = Inventory::where('product_id', $validated['product_id'])
                    ->where('location_id', $validated['from_location_id'])
                    ->lockForUpdate()
                    ->first();

                $availablePcs = $fromInventory ? $fromInventory->stock_pcs : 0;

                if ($availablePcs < $qtyPcs) {
                    throw new \Exception("Gagal: Jumlah stok di gudang asal tidak mencukupi (Tersedia: {$availablePcs} Pcs, Dibutuhkan: {$qtyPcs} Pcs).");
                }

                $fromInventory->decrement('stock_pcs', $qtyPcs);

                $toInventory = Inventory::firstOrCreate(
                    [
                        'product_id'  => $validated['product_id'],
                        'location_id' => $validated['to_location_id'],
                    ],
                    ['stock_pcs' => 0]
                );
                $toInventory->increment('stock_pcs', $qtyPcs);

                DB::table('stock_transfers')->insert([
                    'transfer_code'    => 'TRF-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                    'product_id'       => $validated['product_id'],
                    'from_location_id' => $validated['from_location_id'],
                    'to_location_id'   => $validated['to_location_id'],
                    'user_id'          => Auth::id(),
                    'qty_pcs'          => $qtyPcs,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            });

            return back()->with('success', "Mutasi stok sebesar {$qtyPcs} Pcs berhasil dicatat.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * UC-08: Pencatatan Barang Rusak / Expired (Damage Log)
     */
    public function storeAdjustment(Request $request)
    {
        $validated = $request->validate([
            'product_id'  => 'required|exists:products,id',
            'location_id' => 'required|exists:locations,id',
            'qty_pcs'     => 'required|integer|min:1',
            'reason'      => 'required|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $inventory = Inventory::where('product_id', $validated['product_id'])
                    ->where('location_id', $validated['location_id'])
                    ->lockForUpdate()
                    ->first();

                $availablePcs = $inventory ? $inventory->stock_pcs : 0;

                if ($availablePcs < $validated['qty_pcs']) {
                    throw new \Exception("Gagal: Saldo stok di lokasi terpilih hanya {$availablePcs} Pcs, tidak dapat dikurangi {$validated['qty_pcs']} Pcs.");
                }

                $inventory->decrement('stock_pcs', $validated['qty_pcs']);
                Product::where('id', $validated['product_id'])->decrement('stock', $validated['qty_pcs']);

                DB::table('stock_adjustments')->insert([
                    'product_id'  => $validated['product_id'],
                    'location_id' => $validated['location_id'],
                    'user_id'     => Auth::id(),
                    'qty_pcs'     => $validated['qty_pcs'],
                    'reason'      => $validated['reason'],
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            });

            return back()->with('success', 'Laporan barang rusak / penyesuaian stok berhasil dicatat.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
