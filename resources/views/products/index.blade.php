@extends('layouts.erp')
@section('title', 'Products')
@section('page-heading', 'Product Management')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white">
                Products
            </h2>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Manage your product catalog and inventory information.
            </p>
        </div>

        <a href="{{ route('products.create') }}"
           class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-lg shadow-indigo-600/20 hover:bg-indigo-700 hover:-translate-y-0.5 transition-all duration-200">

            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>

            Add Product
        </a>
    </div>

    {{-- Product Statistics --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
            <p class="text-sm text-slate-500 dark:text-slate-400">Total Products</p>
            <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                {{ $products->total() }}
            </h3>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
            <p class="text-sm text-slate-500 dark:text-slate-400">Current Page</p>
            <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                {{ $products->currentPage() }}
            </h3>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
            <p class="text-sm text-slate-500 dark:text-slate-400">Products Per Page</p>
            <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                {{ $products->perPage() }}
            </h3>
        </div>

    </div>

    {{-- Product Table --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">

        {{-- Table Header --}}
        <div class="p-5 border-b border-slate-200 dark:border-slate-700">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                <div>
                    <h3 class="font-bold text-slate-800 dark:text-white">All Products</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Browse your registered products.
                    </p>
                </div>

                <div class="relative w-full sm:w-72">

                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" stroke-width="2"/>
                        <path d="m20 20-4-4" stroke-width="2" stroke-linecap="round"/>
                    </svg>

                    <input type="text"
                           placeholder="Search products..."
                           class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">

                </div>
            </div>
        </div>

        {{-- Responsive Table --}}
        <div class="overflow-x-auto">

            <table class="w-full text-left whitespace-nowrap">

                <thead class="bg-slate-50 dark:bg-slate-900/60">
                    <tr class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="px-6 py-4 font-semibold">Product</th>
                        <th class="px-6 py-4 font-semibold">SKU / Barcode</th>
                        <th class="px-6 py-4 font-semibold">Category</th>
                        <th class="px-6 py-4 font-semibold">Brand</th>
                        <th class="px-6 py-4 font-semibold">Purchase</th>
                        <th class="px-6 py-4 font-semibold">Selling</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 font-semibold text-center">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">

                    @forelse($products as $product)

                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors duration-200">

                            {{-- Product Name --}}
                            <td class="px-6 py-4">
                                <div class="font-semibold text-sm text-slate-800 dark:text-white">
                                    {{ $product->name }}
                                </div>
                            </td>

                            {{-- SKU / Barcode --}}
                            <td class="px-6 py-4">
                                <div class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                                    {{ $product->sku }}
                                </div>
                            </td>

                            {{-- Category --}}
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                {{ $product->category?->name ?? 'Uncategorized' }}
                            </td>

                            {{-- Brand --}}
                            <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                {{ $product->brand?->name ?? 'No Brand' }}
                            </td>

                            {{-- Purchase Price --}}
                            <td class="px-6 py-4 text-sm font-medium text-slate-700 dark:text-slate-300">
                                ৳{{ number_format($product->purchase_price, 2) }}
                            </td>

                            {{-- Selling Price --}}
                            <td class="px-6 py-4 text-sm font-semibold text-slate-800 dark:text-white">
                                ৳{{ number_format($product->selling_price, 2) }}
                            </td>

                            {{-- Status --}}
                            <td class="px-6 py-4">

                                @if($product->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-400">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Inactive
                                    </span>
                                @endif

                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 text-right">

                                <div class="inline-flex items-center gap-2">

                                    {{-- View Product --}}
                                    <a href="{{ route('products.show', $product->id) }}"
                                       class="p-2 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-slate-700 transition"
                                       title="View Product">

                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/>
                                        </svg>

                                    </a>

                                    {{-- Barcode Sticker Print --}}
                                    <a href="{{ route('products.barcode', $product->id) }}"
                                       class="p-2 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-slate-700 transition"
                                       title="Print Barcode Sticker">

                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                  d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                  d="M7 8h10v8H7zM9 5v2m3-2v2m3-2v2M9 17v2m3-2v2m3-2v2"/>
                                        </svg>

                                    </a>

                                    {{-- Edit Product --}}
                                    <a href="{{ route('products.edit', $product->id) }}"
                                       class="p-2 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-slate-700 transition"
                                       title="Edit Product">

                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m18.5 2.5 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>

                                    </a>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">

                                <div class="flex flex-col items-center">

                                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 mb-4">
                                        <svg class="w-8 h-8 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                    </div>

                                    <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                        No Products Found
                                    </h3>

                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                                        Start building your product catalog by adding your first product.
                                    </p>

                                    <a href="{{ route('products.create') }}"
                                       class="mt-5 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                                        Add Your First Product
                                    </a>

                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($products->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 dark:border-slate-700">
                {{ $products->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
