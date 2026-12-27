@extends('layouts.erp')

@section('title', 'Add Category')
@section('page-heading', 'Add New Category')

@section('content')

<div class="max-w-4xl mx-auto space-y-6">

    {{-- Header --}}
    <div>
        <a href="{{ route('categories.index') }}"
           class="inline-flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400 hover:text-indigo-600 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
            </svg>
            Back to Categories
        </a>

        <h2 class="text-2xl font-bold text-slate-800 dark:text-white mt-3">
            Create Category
        </h2>

        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Add a new category to organize your products.
        </p>
    </div>

    {{-- Form --}}
    <form method="POST" action="{{ route('categories.store') }}"
          class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">

        @csrf

        <div class="p-6 sm:p-8 space-y-6">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                {{-- Category Name --}}
                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                        Category Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="255"
                           placeholder="e.g. Electronics"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">

                    @error('name')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Category Code --}}
                <div>
                    <label for="code" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                        Category Code
                    </label>

                    <input type="text"
                           id="code"
                           name="code"
                           value="{{ old('code') }}"
                           maxlength="50"
                           placeholder="e.g. CAT-001"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition">

                    @error('code')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Parent Category --}}
                <div>
                    <label for="parent_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                        Parent Category
                    </label>

                    <select id="parent_id"
                            name="parent_id"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition">

                        <option value="">None (Main Category)</option>

                        @foreach($parentCategories as $parent)
                            <option value="{{ $parent->id }}"
                                {{ old('parent_id') == $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }}
                            </option>
                        @endforeach
                    </select>

                    <p class="text-xs text-slate-400 mt-2">
                        Select a parent only if this is a subcategory.
                    </p>

                    @error('parent_id')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Status --}}
                <div>
                    <label for="is_active" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>

                    <select id="is_active"
                            name="is_active"
                            required
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition">

                        <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>
                            Active
                        </option>

                        <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>
                            Inactive
                        </option>
                    </select>

                    @error('is_active')
                        <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Description --}}
            <div>
                <label for="description" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">
                    Description
                </label>

                <textarea id="description"
                          name="description"
                          rows="4"
                          placeholder="Write a short description about this category..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition resize-y">{{ old('description') }}</textarea>

                @error('description')
                    <p class="text-xs text-red-500 mt-2">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- Footer Actions --}}
        <div class="px-6 sm:px-8 py-5 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-200 dark:border-slate-700 flex flex-col-reverse sm:flex-row justify-end gap-3">

            <a href="{{ route('categories.index') }}"
               class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 text-sm font-semibold hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-lg shadow-indigo-600/20 hover:bg-indigo-700 hover:-translate-y-0.5 transition-all duration-200">

                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>

                Save Category
            </button>

        </div>

    </form>

</div>

@endsection
