@extends('layouts.erp')

@section('title', 'Categories')
@section('page-heading', 'Category Management')

@section('content')

    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-slate-800 dark:text-white">
                    Categories
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Organize your products with categories and subcategories.
                </p>
            </div>

            @can('categories.create')
                <a href="{{ route('categories.create') }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-lg shadow-indigo-600/20 hover:bg-indigo-700 hover:-translate-y-0.5 transition-all duration-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Category
                </a>
            @endcan
        </div>

        {{-- Statistics --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Total Categories</p>
                <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                    {{ $categories->total() }}
                </h3>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Main Categories</p>
                <h3 class="mt-2 text-3xl font-bold text-slate-800 dark:text-white">
                    {{ \App\Models\Category::whereNull('parent_id')->count() }}
                </h3>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Active Categories</p>
                <h3 class="mt-2 text-3xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ \App\Models\Category::where('is_active', true)->count() }}
                </h3>
            </div>

        </div>

        {{-- Category Table --}}
        <div
            class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">

            {{-- Search --}}
            <div class="p-5 border-b border-slate-200 dark:border-slate-700">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                    <div>
                        <h3 class="font-bold text-slate-800 dark:text-white">
                            All Categories
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Browse and manage your categories.
                        </p>
                    </div>

                    <form method="GET" action="{{ route('categories.index') }}"
                        class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">

                        <input type="text" name="search" value="{{ $search }}" placeholder="Search categories..."
                            class="w-full sm:w-64 px-4 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-white focus:ring-2 focus:ring-indigo-500 outline-none">

                        <button type="submit"
                            class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                            Search
                        </button>

                        @if ($search)
                            <a href="{{ route('categories.index') }}"
                                class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-200 text-sm font-semibold text-center hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                                Reset
                            </a>
                        @endif
                    </form>

                </div>
            </div>

            {{-- Responsive Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left whitespace-nowrap">

                    <thead class="bg-slate-50 dark:bg-slate-900/60">
                        <tr class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-6 py-4 font-semibold">Category</th>
                            <th class="px-6 py-4 font-semibold">Code</th>
                            <th class="px-6 py-4 font-semibold">Parent Category</th>
                            <th class="px-6 py-4 font-semibold">Subcategories</th>
                            <th class="px-6 py-4 font-semibold">Products</th>
                            <th class="px-6 py-4 font-semibold">Status</th>
                            <th class="px-6 py-4 font-semibold text-center">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">

                        @forelse($categories as $category)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors">

                                <td class="px-6 py-4">
                                    <div class="font-semibold text-sm text-slate-800 dark:text-white">
                                        {{ $category->name }}
                                    </div>
                                    <div class="text-xs text-slate-400 mt-1">
                                        {{ $category->slug }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $category->code ?: '—' }}
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $category->parent?->name ?? 'Main Category' }}
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $category->children_count }}
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ $category->products_count }}
                                </td>

                                <td class="px-6 py-4">
                                    @if ($category->is_active)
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

                                <td class="px-6 py-4">
                                    <div class="inline-flex items-center gap-2">

                                        @can('categories.edit')
                                            <a href="{{ route('categories.edit', $category) }}"
                                                class="p-2 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-slate-700 transition"
                                                title="Edit Category">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="m18.5 2.5 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                                </svg>
                                            </a>
                                        @endcan

                                        @can('categories.delete')
                                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                                onsubmit="return confirm('Are you sure you want to delete this category?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                    class="p-2 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-slate-700 transition"
                                                    title="Delete Category">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M6 7h12m-10 0V5a1 1 0 011-1h4a1 1 0 011 1v2m2 0-1 13H9L8 7m3 4v5m2-5v5" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan

                                        @cannot('categories.edit')
                                            @cannot('categories.delete')
                                                <span class="text-xs text-slate-400">No actions</span>
                                            @endcannot
                                        @endcannot

                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div
                                            class="w-16 h-16 flex items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 mb-4">
                                            <svg class="w-8 h-8 text-indigo-500" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                    d="M4 6h16M4 12h16M4 18h16" />
                                            </svg>
                                        </div>

                                        <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                            No Categories Found
                                        </h3>

                                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                                            Add your first category to organize your products.
                                        </p>

                                        @can('categories.create')
                                            <a href="{{ route('categories.create') }}"
                                                class="mt-5 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                                                Add Your First Category
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($categories->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 dark:border-slate-700">
                    {{ $categories->links() }}
                </div>
            @endif

        </div>
    </div>

@endsection
