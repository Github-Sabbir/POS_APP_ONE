@extends('layouts.erp')

@section('title', 'Dashboard')

@section('page-heading', 'Dashboard')

@section('content')

    <!-- Welcome Section -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-slate-800 dark:text-white">
            Welcome back, {{ Auth::user()->name }}!
        </h2>

        <p class="text-slate-500 dark:text-slate-400 mt-1">
            Here is what's happening with your business today.
        </p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">

        <!-- Total Products -->
        <div class="bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-slate-200 dark:border-slate-800">
            <p class="text-sm text-slate-500 dark:text-slate-400">Total Products</p>
            <h3 class="text-3xl font-bold mt-2">{{ $totalProducts }}</h3>
            <p class="text-sm text-blue-500 mt-2">Product Catalog</p>
        </div>

        <!-- Total Companies -->
        <div class="bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-slate-200 dark:border-slate-800">
            <p class="text-sm text-slate-500 dark:text-slate-400">Total Companies</p>
            <h3 class="text-3xl font-bold mt-2">{{ $totalCompanies }}</h3>
            <p class="text-sm text-green-500 mt-2">Registered Companies</p>
        </div>

        <!-- Total Branches -->
        <div class="bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-slate-200 dark:border-slate-800">
            <p class="text-sm text-slate-500 dark:text-slate-400">Total Branches</p>
            <h3 class="text-3xl font-bold mt-2">{{ $totalBranches }}</h3>
            <p class="text-sm text-purple-500 mt-2">Business Locations</p>
        </div>

        <!-- Total Warehouses -->
        <div class="bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-slate-200 dark:border-slate-800">
            <p class="text-sm text-slate-500 dark:text-slate-400">Total Warehouses</p>
            <h3 class="text-3xl font-bold mt-2">{{ $totalWarehouses }}</h3>
            <p class="text-sm text-orange-500 mt-2">Storage Locations</p>
        </div>

    </div>

    <!-- Dashboard Content -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mt-8">

        <div class="bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-slate-200 dark:border-slate-800">
            <h3 class="text-lg font-semibold mb-4">Inventory Overview</h3>

            <p class="text-slate-500 dark:text-slate-400 text-sm">
                Inventory statistics will appear here.
            </p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-xl p-6 shadow-sm border border-slate-200 dark:border-slate-800">
            <h3 class="text-lg font-semibold mb-4">Recent Activities</h3>

            <p class="text-slate-500 dark:text-slate-400 text-sm">
                Recent business activities will appear here.
            </p>
        </div>

    </div>

@endsection
