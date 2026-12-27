<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display all products.
     */
    public function index()
    {
        $products = Product::with(['category', 'brand', 'unit'])
            ->latest()
            ->paginate(15);

        return view('products.index', compact('products'));
    }

    /**
     * Show the form for creating a new product.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created product.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified product.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified product.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Delete a product.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Display the Barcode Sticker Print Page.
     *
     * এই Function নির্দিষ্ট Product-এর Barcode
     * Sticker Print Page দেখাবে।
     */
    public function barcode(Product $product)
    {
        return view('products.barcode', compact('product'));
    }
}
