@extends('layouts.erp')

@section('title', 'Units')
@section('page-heading', 'Unit Management')

@section('content')
    <div class="space-y-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">All Units</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Manage product measurement units.
                </p>
            </div>

            @can('units.create')
                <a href="{{ route('units.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    <i class="fa-solid fa-plus"></i>
                    Add Unit
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div
                class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-900 dark:bg-green-950/40 dark:text-green-400">
                <i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div
                class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-400">
                <i class="fa-solid fa-circle-exclamation mr-2"></i>{{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm text-slate-500 dark:text-slate-400">Total Units</p>
                <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $units->total() }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm text-slate-500 dark:text-slate-400">Active Units</p>
                <p class="mt-2 text-2xl font-bold text-green-600">{{ \App\Models\Unit::where('is_active', true)->count() }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm text-slate-500 dark:text-slate-400">Inactive Units</p>
                <p class="mt-2 text-2xl font-bold text-slate-500">{{ \App\Models\Unit::where('is_active', false)->count() }}
                </p>
            </div>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">

            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('units.index') }}" class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="search" value="{{ $search }}"
                            placeholder="Search by unit name, short name or code..."
                            class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    </div>

                    <button type="submit"
                        class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">
                        Search
                    </button>

                    @if ($search)
                        <a href="{{ route('units.index') }}"
                            class="rounded-xl border border-slate-300 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead
                        class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-4 font-semibold">Unit Name</th>
                            <th class="px-6 py-4 font-semibold">Short Name</th>
                            <th class="px-6 py-4 font-semibold">Code</th>
                            <th class="px-6 py-4 font-semibold">Precision</th>
                            <th class="px-6 py-4 font-semibold">Products</th>
                            <th class="px-6 py-4 font-semibold">Status</th>
                            <th class="px-6 py-4 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($units as $unit)
                            <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white">
                                    {{ $unit->name }}
                                </td>

                                <td class="px-6 py-4 text-slate-600 dark:text-slate-300">
                                    {{ $unit->short_name }}
                                </td>

                                <td class="px-6 py-4 text-slate-600 dark:text-slate-300">
                                    {{ $unit->code }}
                                </td>

                                <td class="px-6 py-4 text-slate-600 dark:text-slate-300">
                                    {{ $unit->precision }}
                                </td>

                                <td class="px-6 py-4 text-slate-600 dark:text-slate-300">
                                    {{ $unit->products_count }}
                                </td>

                                <td class="px-6 py-4">
                                    @if ($unit->is_active)
                                        <span
                                            class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-400">Active</span>
                                    @else
                                        <span
                                            class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">Inactive</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4">

                                    <div class="flex items-center justify-end gap-2">
                                        @can('units.edit')
                                            <a href="{{ route('units.edit', $unit) }}" title="Edit Unit"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg text-blue-600 transition hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-900/20">

                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                    stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M12 20h9" />
                                                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" />
                                                </svg>
                                            </a>
                                        @endcan

                                        @can('units.delete')
                                            <form method="POST" action="{{ route('units.destroy', $unit) }}"
                                                onsubmit="return confirm('Are you sure you want to delete this unit?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" title="Delete Unit"
                                                    class="flex h-9 w-9 items-center justify-center rounded-lg text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20">

                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M3 6h18" />
                                                        <path d="M8 6V4h8v2" />
                                                        <path d="M19 6l-1 14H6L5 6" />
                                                        <path d="M10 11v5" />
                                                        <path d="M14 11v5" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>

                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div
                                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-solid fa-ruler-combined text-2xl"></i>
                                    </div>
                                    <p class="mt-4 font-semibold text-slate-900 dark:text-white">No units found</p>
                                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                        Add a new unit or try another search.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($units->hasPages())
                <div class="border-t border-slate-200 px-6 py-4 dark:border-slate-800">
                    {{ $units->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
