<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'productUnits.productPrices'])->paginate(10);
        return view('admin.products.index', [
            'products' => $products,
        ]);
    }

    public function create()
    {
        $categories = Category::all();

        return view('admin.products.create', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'stock' => 'required|integer|min:0',
            'image' => 'required|image|max:2048',
            'bulk_unit_name' => 'required|string|max:100',
            'bulk_conversion' => 'required|integer|min:1',
            'bulk_regular_price' => 'required|numeric|min:0',
            'bulk_wholesale_min_qty' => 'nullable|integer|min:2',
            'bulk_wholesale_price' => 'nullable|numeric|min:0',
            'retail_unit_name' => 'nullable|string|max:100',
            'retail_regular_price' => 'nullable|numeric|min:0',
        ], [
            'name.required' => 'Nama barang wajib diisi.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'stock.required' => 'Stok awal wajib diisi.',
            'image.required' => 'Gambar barang wajib diunggah.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
            'bulk_unit_name.required' => 'Nama satuan kemasan besar wajib diisi.',
            'bulk_conversion.required' => 'Isi konversi kemasan wajib diisi.',
            'bulk_regular_price.required' => 'Harga normal kemasan besar wajib diisi.',
        ]);

        DB::transaction(function () use ($request) {
            $retailName = $request->retail_unit_name ?: 'Pcs';
            $autoDescription = $request->bulk_conversion > 1
                ? "1 {$request->bulk_unit_name} = {$request->bulk_conversion} {$retailName}"
                : "1 {$request->bulk_unit_name}";

            $data = new Product();
            $data->name = $request->name;
            $data->category_id = $request->category_id;
            $data->unit_description = $autoDescription;
            $data->price = $request->bulk_regular_price;
            $data->stock = $request->stock;
            $data->is_visible = $request->has('is_visible') ? 1 : 0;
            $data->is_best_seller = $request->has('is_best_seller') ? 1 : 0;

            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = time() . '.' . $image->getClientOriginalExtension();
                $image->move(public_path('img/products/'), $imageName);
                $data->image = $imageName;
            }
            $data->save();

            // 1. Simpan Kemasan Besar (Dus / Pack / Box)
            $bulkUnit = $data->productUnits()->create([
                'unit_name' => $request->bulk_unit_name,
                'conversion_factor' => $request->bulk_conversion,
            ]);

            $bulkUnit->productPrices()->create([
                'price_type' => 'regular',
                'min_quantity' => 1,
                'price' => $request->bulk_regular_price,
            ]);

            if (!empty($request->bulk_wholesale_price) && $request->bulk_wholesale_price > 0) {
                $bulkUnit->productPrices()->create([
                    'price_type' => 'grosir',
                    'min_quantity' => $request->bulk_wholesale_min_qty ?? 5,
                    'price' => $request->bulk_wholesale_price,
                ]);
            }

            // 2. Simpan Satuan Eceran (Opsional, jika harga ecer diisi dan konversi > 1)
            if ($request->bulk_conversion > 1 && !empty($request->retail_regular_price) && $request->retail_regular_price > 0) {
                $retailUnit = $data->productUnits()->create([
                    'unit_name' => $retailName,
                    'conversion_factor' => 1,
                ]);

                $retailUnit->productPrices()->create([
                    'price_type' => 'regular',
                    'min_quantity' => 1,
                    'price' => $request->retail_regular_price,
                ]);
            }
        });

        return redirect()->route('admin.products.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'productUnits.productPrices']);
        return view('admin.products.show', [
            'product' => $product,
        ]);
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $product->load('productUnits.productPrices');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|max:2048',
            'bulk_unit_name' => 'required|string|max:100',
            'bulk_conversion' => 'required|integer|min:1',
            'bulk_regular_price' => 'required|numeric|min:0',
            'bulk_wholesale_min_qty' => 'nullable|integer|min:2',
            'bulk_wholesale_price' => 'nullable|numeric|min:0',
            'retail_unit_name' => 'nullable|string|max:100',
            'retail_regular_price' => 'nullable|numeric|min:0',
        ], [
            'name.required' => 'Nama barang wajib diisi.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'stock.required' => 'Stok wajib diisi.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
            'bulk_unit_name.required' => 'Nama satuan kemasan besar wajib diisi.',
            'bulk_conversion.required' => 'Isi konversi kemasan wajib diisi.',
            'bulk_regular_price.required' => 'Harga normal kemasan besar wajib diisi.',
        ]);

        DB::transaction(function () use ($request, $product) {
            $retailName = $request->retail_unit_name ?: 'Pcs';
            $autoDescription = $request->bulk_conversion > 1
                ? "1 {$request->bulk_unit_name} = {$request->bulk_conversion} {$retailName}"
                : "1 {$request->bulk_unit_name}";

            $product->name = $request->name;
            $product->category_id = $request->category_id;
            $product->unit_description = $autoDescription;
            $product->price = $request->bulk_regular_price;
            $product->stock = $request->stock;
            $product->is_visible = $request->has('is_visible') ? 1 : 0;
            $product->is_best_seller = $request->has('is_best_seller') ? 1 : 0;

            if ($request->hasFile('image')) {
                if ($product->image) {
                    $oldImagePath = public_path('img/products/' . $product->image);
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                $image = $request->file('image');
                $imageName = time() . '.' . $image->getClientOriginalExtension();
                $image->move(public_path('img/products/'), $imageName);
                $product->image = $imageName;
            }
            $product->save();

            $keptUnitIds = [];

            // 1. Sinkronisasi Kemasan Besar
            $bulkUnit = $product->productUnits()->updateOrCreate(
                ['id' => $request->bulk_unit_id],
                [
                    'unit_name' => $request->bulk_unit_name,
                    'conversion_factor' => $request->bulk_conversion,
                ]
            );
            $keptUnitIds[] = $bulkUnit->id;

            $bulkUnit->productPrices()->updateOrCreate(
                ['price_type' => 'regular'],
                [
                    'min_quantity' => 1,
                    'price' => $request->bulk_regular_price,
                ]
            );

            if (!empty($request->bulk_wholesale_price) && $request->bulk_wholesale_price > 0) {
                $bulkUnit->productPrices()->updateOrCreate(
                    ['price_type' => 'grosir'],
                    [
                        'min_quantity' => $request->bulk_wholesale_min_qty ?? 5,
                        'price' => $request->bulk_wholesale_price,
                    ]
                );
            } else {
                $bulkUnit->productPrices()->where('price_type', 'grosir')->delete();
            }

            // 2. Sinkronisasi Satuan Eceran (Opsional)
            if ($request->bulk_conversion > 1 && !empty($request->retail_regular_price) && $request->retail_regular_price > 0) {
                $retailUnit = $product->productUnits()->updateOrCreate(
                    ['id' => $request->retail_unit_id],
                    [
                        'unit_name' => $retailName,
                        'conversion_factor' => 1,
                    ]
                );
                $keptUnitIds[] = $retailUnit->id;

                $retailUnit->productPrices()->updateOrCreate(
                    ['price_type' => 'regular'],
                    [
                        'min_quantity' => 1,
                        'price' => $request->retail_regular_price,
                    ]
                );
            }

            $product->productUnits()->whereNotIn('id', $keptUnitIds)->delete();
        });

        return redirect()->route('admin.products.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->image) {
            $imagePath = public_path('img/products/' . $product->image);
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Barang berhasil dihapus.');
    }
}
