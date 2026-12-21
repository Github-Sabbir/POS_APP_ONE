@extends('layouts.erp')

@section('title', 'Product Details')
@section('page-heading', 'Product Details')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    {{-- Back Navigation --}}
    <div>
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
            <span>←</span> Back to Products
        </a>

        <div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                    {{ $product->name }}
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    View complete product information.
                </p>
            </div>

            <div class="flex items-center gap-2">
                @can('products.edit')
                    <a href="{{ route('products.edit', $product->id) }}"
                       class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                        Edit Product
                    </a>
                @endcan
            </div>
        </div>
    </div>

    {{-- Product Information --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">

        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5 dark:border-slate-700">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                    Product Information
                </h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Basic product details and identification.
                </p>
            </div>

            @if($product->is_active)
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">
                    Active
                </span>
            @else
                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700 dark:bg-red-900 dark:text-red-300">
                    Inactive
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">

            <div class="sm:col-span-2">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Product Name</p>
                <p class="mt-1 text-base font-bold text-slate-900 dark:text-white">
                    {{ $product->name }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">SKU</p>
                <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    {{ $product->sku }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Barcode</p>
                <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    {{ $product->barcode }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Category</p>
                <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    {{ $product->category?->name ?? 'Uncategorized' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Brand</p>
                <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    {{ $product->brand?->name ?? 'No Brand' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Unit</p>
                <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    {{ $product->unit?->name ?? 'N/A' }}
                    @if($product->unit?->short_name)
                        ({{ $product->unit->short_name }})
                    @endif
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Created At</p>
                <p class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                    {{ $product->created_at?->format('d M Y, h:i A') ?? 'N/A' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Price Information --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">

        <div class="border-b border-slate-200 px-6 py-5 dark:border-slate-700">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                Price Information
            </h3>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Purchase price, selling price and profit/loss calculation.
            </p>
        </div>

        @php
            $difference = (float) $product->selling_price - (float) $product->purchase_price;
            $percentage = (float) $product->purchase_price > 0
                ? abs($difference) / (float) $product->purchase_price * 100
                : null;
            $margin = (float) $product->selling_price > 0
                ? $difference / (float) $product->selling_price * 100
                : null;
        @endphp

        <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 dark:border-slate-700 dark:bg-slate-800">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Purchase Price</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-800 dark:text-white">
                    ৳{{ number_format((float) $product->purchase_price, 2) }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 dark:border-slate-700 dark:bg-slate-800">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Selling Price</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-800 dark:text-white">
                    ৳{{ number_format((float) $product->selling_price, 2) }}
                </p>
            </div>

            <div class="rounded-xl border p-5 sm:col-span-2
                {{ $difference > 0
                    ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950'
                    : ($difference < 0
                        ? 'border-red-300 bg-red-50 dark:border-red-800 dark:bg-red-950'
                        : 'border-slate-300 bg-slate-50 dark:border-slate-700 dark:bg-slate-800') }}">

                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ $difference > 0 ? 'Profit Per Unit' : ($difference < 0 ? 'Loss Per Unit' : 'Break Even') }}
                </p>

                <p class="mt-2 text-3xl font-extrabold
                    {{ $difference > 0
                        ? 'text-emerald-600 dark:text-emerald-400'
                        : ($difference < 0
                            ? 'text-red-600 dark:text-red-400'
                            : 'text-slate-700 dark:text-slate-200') }}">
                    {{ $difference > 0 ? '+' : ($difference < 0 ? '−' : '') }}৳{{ number_format(abs($difference), 2) }}
                </p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $difference < 0 ? 'Loss Percentage' : 'Profit Percentage' }}
                        </p>
                        <p class="mt-1 text-sm font-bold text-slate-800 dark:text-white">
                            {{ $percentage !== null ? number_format($percentage, 2).'%' : 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Profit Margin</p>
                        <p class="mt-1 text-sm font-bold text-slate-800 dark:text-white">
                            {{ $margin !== null ? number_format($margin, 2).'%' : 'N/A' }}
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Description --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">

        <div class="border-b border-slate-200 px-6 py-5 dark:border-slate-700">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                Description
            </h3>
        </div>

        <div class="p-6">
            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                {{ $product->description ?: 'No description available.' }}
            </p>
        </div>
    </div>

    {{-- Footer --}}
    <div class="flex justify-end">
        <a href="{{ route('products.index') }}"
           class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
            Back to Products
        </a>
    </div>

</div>
@endsection
