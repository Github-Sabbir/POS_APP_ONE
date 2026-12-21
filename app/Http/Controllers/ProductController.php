<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class ProductController extends Controller
{
    /**
     * Display all products with search, sorting and pagination.
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()?->can('products.view'), 403);

        $perPage = $request->input('per_page', '10');

        if (!in_array($perPage, ['10', '50', '100', 'all'], true)) {
            $perPage = '10';
        }

        $allowedSorts = [
            'name', 'sku', 'barcode',
            'purchase_price', 'selling_price',
            'category', 'brand', 'is_active',
        ];

        $sort = $request->input('sort', 'created_at');

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $direction = strtolower($request->input('direction', 'desc'));

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $search = trim($request->input('search', ''));

        $query = Product::with(['category', 'brand', 'unit']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('sku', 'LIKE', "%{$search}%")
                    ->orWhere('barcode', 'LIKE', "%{$search}%")
                    ->orWhereHas('category', function ($category) use ($search) {
                        $category->where('name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('brand', function ($brand) use ($search) {
                        $brand->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        if ($sort === 'category') {
            $query->orderBy(
                Category::select('name')
                    ->whereColumn('categories.id', 'products.category_id'),
                $direction
            );
        } elseif ($sort === 'brand') {
            $query->orderBy(
                Brand::select('name')
                    ->whereColumn('brands.id', 'products.brand_id'),
                $direction
            );
        } elseif ($sort === 'created_at') {
            $query->latest();
        } else {
            $query->orderBy($sort, $direction);
        }

        $rowsPerPage = $perPage;

        $paginationLimit = $rowsPerPage === 'all'
            ? max((clone $query)->count(), 1)
            : (int) $rowsPerPage;

        $products = $query->paginate($paginationLimit)->withQueryString();

        return view('products.index', compact(
            'products',
            'search',
            'sort',
            'direction',
            'rowsPerPage'
        ));
    }

    /**
     * Show the product creation form.
     */
    public function create()
    {
        abort_unless(auth()->user()?->can('products.create'), 403);

        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('products.create', compact(
            'categories',
            'brands',
            'units'
        ));
    }

    /**
     * Store a new product.
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()?->can('products.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);

        try {
            // SKU and Barcode are generated automatically by Product Model.
            Product::create($validated);

            return redirect()->route('products.index')
                ->with('success', 'Product created successfully.');

        } catch (QueryException $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'Product could not be created. Please try again.');
        }
    }

    /**
     * Display product details.
     */
    public function show(string $id)
    {
        abort_unless(auth()->user()?->can('products.view'), 403);

        $product = Product::with([
            'category', 'brand', 'unit'
        ])->findOrFail($id);

        return view('products.show', compact('product'));
    }

    /**
     * Show the product editing form.
     */
    public function edit(string $id)
    {
        abort_unless(auth()->user()?->can('products.edit'), 403);

        $product = Product::findOrFail($id);

        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('products.edit', compact(
            'product',
            'categories',
            'brands',
            'units'
        ));
    }

    /**
     * Update an existing product.
     */
    public function update(Request $request, string $id)
    {
        abort_unless(auth()->user()?->can('products.edit'), 403);

        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);

        try {
            // SKU and Barcode remain unchanged during editing.
            $product->update($validated);

            return redirect()->route('products.index')
                ->with('success', 'Product updated successfully.');

        } catch (QueryException $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'Product could not be updated. Please try again.');
        }
    }

    /**
     * Delete a product.
     */
    public function destroy(string $id)
    {
        if (!auth()->user()?->can('products.delete')) {
            return redirect()->route('products.index')
                ->with('error', 'You do not have permission to delete products.');
        }

        $product = Product::findOrFail($id);

        if ($product->warehouseStocks()->exists()) {
            return redirect()->route('products.index')
                ->with('error', 'This product cannot be deleted because warehouse stock records exist.');
        }

        try {
            $product->delete();

            return redirect()->route('products.index')
                ->with('success', 'Product deleted successfully.');

        } catch (QueryException $e) {
            report($e);

            return redirect()->route('products.index')
                ->with('error', 'Product could not be deleted because related records exist.');
        }
    }

    /**
     * Display the Barcode Sticker Print Page.
     */
    public function barcode(Product $product)
    {
        abort_unless(auth()->user()?->can('products.view'), 403);

        return view('products.barcode', compact('product'));
    }
}
