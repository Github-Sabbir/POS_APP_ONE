@extends('layouts.erp')

@section('title', 'Products')
@section('page-heading', 'Product Management')

@section('content')

    <div class="space-y-6" x-data="{
        deleteModalOpen: false,
        deleteUrl: '',
        deleteProductName: '',
        deleting: false,

        columnsOpen: false,

        columns: {
            product: true,
            sku: true,
            barcode: true,
            category: true,
            brand: true,
            purchase: true,
            selling: true,
            status: true
        },

        storageKey: 'erp-products-columns-user-{{ auth()->id() }}',

        loadColumns() {
            try {
                const saved = localStorage.getItem(this.storageKey);

                if (saved) {
                    const parsed = JSON.parse(saved);

                    Object.keys(this.columns).forEach(key => {
                        if (typeof parsed[key] === 'boolean') {
                            this.columns[key] = parsed[key];
                        }
                    });
                }
            } catch (error) {
                console.warn('Column preferences could not be loaded.');
            }
        },

        saveColumns() {
            try {
                localStorage.setItem(
                    this.storageKey,
                    JSON.stringify(this.columns)
                );
            } catch (error) {
                console.warn('Column preferences could not be saved.');
            }
        },

        visibleColumnCount() {
            return Object.values(this.columns).filter(Boolean).length + 1;
        },

        openDeleteModal(url, name) {
            this.deleteUrl = url;
            this.deleteProductName = name;
            this.deleteModalOpen = true;
        }
    }" x-init="loadColumns()">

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

            @can('products.create')
                <a href="{{ route('products.create') }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-lg shadow-indigo-600/20 hover:bg-indigo-700 hover:-translate-y-0.5 transition-all duration-200">

                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>

                    Add Product
                </a>
            @endcan

        </div>


        {{-- Product Statistics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Total Products
                </p>

                <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                    {{ $products->total() }}
                </h3>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Current Page
                </p>

                <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                    {{ $products->currentPage() }}
                </h3>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Products Per Page
                </p>

                <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                    {{ $rowsPerPage === 'all' ? 'All' : $products->perPage() }}
                </h3>
            </div>

        </div>


        {{-- Product Table Container --}}
        <div
            class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">

            {{-- Table Header --}}
            <div class="p-5 border-b border-slate-200 dark:border-slate-700">

                <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">

                    <div>
                        <h3 class="font-bold text-slate-800 dark:text-white">
                            All Products
                        </h3>

                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Browse and manage your registered products.
                        </p>
                    </div>


                    {{-- Search and Controls --}}
                    <div class="flex flex-col sm:flex-row gap-3">

                        {{-- Search Form --}}
                        <form action="{{ route('products.index') }}" method="GET" class="flex flex-col sm:flex-row gap-2">

                            <input type="hidden" name="sort" value="{{ $sort }}">
                            <input type="hidden" name="direction" value="{{ $direction }}">

                            <div class="relative w-full sm:w-64">

                                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">

                                    <circle cx="11" cy="11" r="7" stroke-width="2" />
                                    <path d="m20 20-4-4" stroke-width="2" stroke-linecap="round" />

                                </svg>

                                <input type="text" name="search" value="{{ $search }}"
                                    placeholder="Search products..."
                                    class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">

                            </div>

                            <button type="submit"
                                class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition">

                                Search

                            </button>

                            {{-- Rows Per Page --}}
                            <select name="per_page" onchange="this.form.submit()"
                                class="px-10 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">

                                <option value="10" @selected($rowsPerPage === '10')>
                                    10 Rows
                                </option>

                                <option value="50" @selected($rowsPerPage === '50')>
                                    50 Rows
                                </option>

                                <option value="100" @selected($rowsPerPage === '100')>
                                    100 Rows
                                </option>

                                <option value="all" @selected($rowsPerPage === 'all')>
                                    All Rows
                                </option>

                            </select>

                        </form>

                        {{-- Column Visibility --}}
                        <div class="relative" @click.outside="columnsOpen = false">

                            <button type="button" @click="columnsOpen = !columnsOpen"
                                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition">

                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>

                                Columns

                                <svg class="w-4 h-4 transition-transform" :class="columnsOpen ? 'rotate-180' : ''"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">

                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="m6 9 6 6 6-6" />

                                </svg>

                            </button>


                            {{-- Column Dropdown --}}
                            <div x-cloak x-show="columnsOpen" x-transition.opacity
                                class="absolute right-0 top-full mt-2 w-64 z-40 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-xl p-4">

                                <div class="flex items-center justify-between mb-3">

                                    <h4 class="font-bold text-sm text-slate-800 dark:text-white">
                                        Customize Columns
                                    </h4>

                                    <span class="text-xs text-slate-400" x-text="visibleColumnCount() - 1 + '/8'">
                                    </span>

                                </div>

                                <div class="space-y-3">

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.product" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        Product Name
                                    </label>

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.sku" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        SKU
                                    </label>

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.barcode" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        Barcode
                                    </label>

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.category" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        Category
                                    </label>

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.brand" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        Brand
                                    </label>

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.purchase" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        Purchase Price
                                    </label>

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.selling" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        Selling Price
                                    </label>

                                    <label
                                        class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                        <input type="checkbox" x-model="columns.status" @change="saveColumns()"
                                            class="rounded text-indigo-600 focus:ring-indigo-500">
                                        Status
                                    </label>

                                </div>

                                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700">

                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Actions column is always visible.
                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- Search Information --}}
                @if ($search !== '')
                    <div class="mt-4 flex items-center justify-between gap-3">

                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            Search results for:
                            <strong class="text-indigo-600 dark:text-indigo-400">
                                {{ $search }}
                            </strong>
                        </p>

                        <a href="{{ route('products.index', ['per_page' => $rowsPerPage]) }}"
                            class="text-sm font-semibold text-red-500 hover:text-red-600">
                            Clear Search
                        </a>

                    </div>
                @endif

            </div>


            {{-- Responsive Table --}}
            <div class="overflow-x-auto">

                <table class="w-full text-left whitespace-nowrap">

                    <thead class="bg-slate-50 dark:bg-slate-900/60">

                        <tr class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">


                            {{-- Product --}}
                            <th x-show="columns.product" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'name', 'direction' => $sort === 'name' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    Product

                                    @if ($sort === 'name')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- SKU --}}
                            <th x-show="columns.sku" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'sku', 'direction' => $sort === 'sku' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    SKU

                                    @if ($sort === 'sku')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- Barcode --}}
                            <th x-show="columns.barcode" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'barcode', 'direction' => $sort === 'barcode' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    Barcode

                                    @if ($sort === 'barcode')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- Category --}}
                            <th x-show="columns.category" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'category', 'direction' => $sort === 'category' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    Category

                                    @if ($sort === 'category')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- Brand --}}
                            <th x-show="columns.brand" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'brand', 'direction' => $sort === 'brand' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    Brand

                                    @if ($sort === 'brand')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- Purchase --}}
                            <th x-show="columns.purchase" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'purchase_price', 'direction' => $sort === 'purchase_price' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    Purchase

                                    @if ($sort === 'purchase_price')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- Selling --}}
                            <th x-show="columns.selling" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'selling_price', 'direction' => $sort === 'selling_price' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    Selling

                                    @if ($sort === 'selling_price')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- Status --}}
                            <th x-show="columns.status" class="px-6 py-4 font-semibold">

                                <a href="{{ route('products.index', ['search' => $search, 'per_page' => $rowsPerPage, 'sort' => 'is_active', 'direction' => $sort === 'is_active' && $direction === 'asc' ? 'desc' : 'asc']) }}"
                                    class="inline-flex items-center gap-2 hover:text-indigo-600">

                                    Status

                                    @if ($sort === 'is_active')
                                        {{ $direction === 'asc' ? '↑' : '↓' }}
                                    @else
                                        ↕
                                    @endif

                                </a>

                            </th>


                            {{-- Actions: Always Visible --}}
                            <th class="px-6 py-4 font-semibold text-center">
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">

                        @forelse($products as $product)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors duration-200">


                                {{-- Product Name --}}
                                <td x-show="columns.product" class="px-6 py-4">

                                    <div class="font-semibold text-sm text-slate-800 dark:text-white">
                                        {{ $product->name }}
                                    </div>

                                </td>


                                {{-- SKU --}}
                                <td x-show="columns.sku" class="px-6 py-4">

                                    <div class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                                        {{ $product->sku }}
                                    </div>

                                </td>


                                {{-- Barcode --}}
                                <td x-show="columns.barcode" class="px-6 py-4">

                                    <div class="text-sm text-slate-600 dark:text-slate-300">
                                        {{ $product->barcode }}
                                    </div>

                                </td>


                                {{-- Category --}}
                                <td x-show="columns.category"
                                    class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $product->category?->name ?? 'Uncategorized' }}
                                </td>


                                {{-- Brand --}}
                                <td x-show="columns.brand" class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $product->brand?->name ?? 'No Brand' }}
                                </td>


                                {{-- Purchase Price --}}
                                <td x-show="columns.purchase"
                                    class="px-6 py-4 text-sm font-medium text-slate-700 dark:text-slate-300">
                                    ৳{{ number_format($product->purchase_price, 2) }}
                                </td>


                                {{-- Selling Price --}}
                                <td x-show="columns.selling"
                                    class="px-6 py-4 text-sm font-semibold text-slate-800 dark:text-white">
                                    ৳{{ number_format($product->selling_price, 2) }}
                                </td>


                                {{-- Status --}}
                                <td x-show="columns.status" class="px-6 py-4">

                                    @if ($product->is_active)
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">

                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>

                                            Active

                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-400">

                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>

                                            Inactive

                                        </span>
                                    @endif

                                </td>


                                {{-- Actions --}}
                                <td class="px-6 py-4 text-center">

                                    <div class="inline-flex items-center justify-center gap-1.5">


                                        {{-- View --}}
                                        @can('products.view')
                                            <a href="{{ route('products.show', $product->id) }}"
                                                class="h-9 w-9 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-slate-700 transition"
                                                title="View Product">

                                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round">

                                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z" />
                                                    <circle cx="12" cy="12" r="3" />

                                                </svg>

                                            </a>
                                        @endcan


                                        {{-- Barcode --}}
                                        @can('products.view')
                                            <a href="{{ route('products.barcode', $product->id) }}"
                                                class="h-9 w-9 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-slate-700 transition"
                                                title="Print Barcode">

                                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round">

                                                    <path d="M3 5v14M6 5v14M9 5v14M12 5v14M15 5v14M18 5v14M21 5v14" />

                                                </svg>

                                            </a>
                                        @endcan


                                        {{-- Edit --}}
                                        @can('products.edit')
                                            <a href="{{ route('products.edit', $product->id) }}"
                                                class="h-9 w-9 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-slate-700 transition"
                                                title="Edit Product">

                                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round">

                                                    <path d="M12 20h9" />
                                                    <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z" />

                                                </svg>

                                            </a>
                                        @endcan


                                        {{-- Delete --}}
                                        @can('products.delete')
                                            <button type="button"
                                                @click="openDeleteModal(
                                                    @js(route('products.destroy', $product->id)),
                                                    @js($product->name)
                                                )"
                                                class="h-9 w-9 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-slate-700 transition"
                                                title="Delete Product">

                                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round">

                                                    <path d="M3 6h18" />
                                                    <path d="M8 6V4h8v2" />
                                                    <path d="m19 6-1 14H6L5 6" />
                                                    <path d="M10 11v5M14 11v5" />

                                                </svg>

                                            </button>
                                        @endcan

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td :colspan="visibleColumnCount()" class="px-6 py-16 text-center">

                                    <div class="flex flex-col items-center">

                                        <div
                                            class="w-16 h-16 flex items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 mb-4">

                                            <svg class="w-8 h-8 text-indigo-500" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">

                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                    d="M20 7l-8-4-8 4m16 0-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />

                                            </svg>

                                        </div>

                                        <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                            No Products Found
                                        </h3>

                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                                            No products match your search.
                                        </p>

                                        @can('products.create')
                                            <a href="{{ route('products.create') }}"
                                                class="mt-5 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">

                                                Add Your First Product

                                            </a>
                                        @endcan

                                    </div>

                                </td>

                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>


            {{-- Pagination Footer --}}
            <div
                class="px-5 py-4 border-t border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                <p class="text-sm text-slate-500 dark:text-slate-400">

                    Showing

                    <strong class="text-slate-700 dark:text-slate-200">
                        {{ $products->firstItem() ?? 0 }}
                    </strong>

                    to

                    <strong class="text-slate-700 dark:text-slate-200">
                        {{ $products->lastItem() ?? 0 }}
                    </strong>

                    of

                    <strong class="text-slate-700 dark:text-slate-200">
                        {{ $products->total() }}
                    </strong>

                    products

                </p>


                @if ($products->hasPages())
                    <div>
                        {{ $products->links() }}
                    </div>
                @endif

            </div>

        </div>


        {{-- Delete Confirmation Modal --}}
        <div x-cloak x-show="deleteModalOpen" x-transition.opacity @keydown.escape.window="deleteModalOpen = false"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">

            <div x-show="deleteModalOpen" x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-90" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-90" @click.outside="if (!deleting) deleteModalOpen = false"
                class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-800 shadow-2xl border border-slate-200 dark:border-slate-700 p-6">

                <div
                    class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-100 dark:bg-red-500/10">

                    <svg class="h-7 w-7 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">

                        <path d="M3 6h18" />
                        <path d="M8 6V4h8v2" />
                        <path d="m19 6-1 14H6L5 6" />

                    </svg>

                </div>


                <h3 class="text-lg font-bold text-center text-slate-800 dark:text-white">
                    Delete Product?
                </h3>


                <p class="mt-2 text-sm text-center text-slate-500 dark:text-slate-400">

                    Are you sure you want to delete

                    <strong class="text-slate-800 dark:text-white" x-text="deleteProductName">
                    </strong>?

                    This action cannot be undone.

                </p>


                <div class="mt-6 flex justify-center gap-3">

                    <button type="button" @click="deleteModalOpen = false" :disabled="deleting"
                        class="px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-sm font-semibold hover:bg-slate-100 dark:hover:bg-slate-700 transition disabled:opacity-50">

                        Cancel

                    </button>


                    <form :action="deleteUrl" method="POST" @submit="deleting = true">

                        @csrf
                        @method('DELETE')

                        <button type="submit" :disabled="deleting"
                            class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold transition disabled:opacity-50">

                            <span x-show="!deleting">
                                Yes, Delete
                            </span>

                            <span x-show="deleting">
                                Deleting...
                            </span>

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

@endsection
