@extends('layouts.erp')

@section('title', 'Edit Category')
@section('page-heading', 'Edit Category')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div>
        <a href="{{ route('categories.index') }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
            <i class="fa-solid fa-arrow-left"></i>
            Back to Categories
        </a>

        <h2 class="mt-3 text-xl font-bold text-slate-900 dark:text-white">
            Edit Category
        </h2>

        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            Update category information and settings.
        </p>
    </div>

    <form method="POST" action="{{ route('categories.update', $category) }}"
          class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        @csrf
        @method('PUT')

        <div class="p-6 sm:p-8 space-y-6">

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Category Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name', $category->name) }}"
                           required
                           placeholder="Enter category name"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="code" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Category Code
                    </label>
                    <input type="text" id="code" name="code"
                           value="{{ old('code', $category->code) }}"
                           placeholder="e.g. CAT-001"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('code')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="parent_id" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Parent Category
                    </label>
                    <select id="parent_id" name="parent_id"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="">None (Main Category)</option>
                        @foreach($parentCategories as $parent)
                            <option value="{{ $parent->id }}"
                                {{ (string) old('parent_id', $category->parent_id) === (string) $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('parent_id')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="is_active" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select id="is_active" name="is_active" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="1" {{ (string) old('is_active', (int) $category->is_active) === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ (string) old('is_active', (int) $category->is_active) === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('is_active')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div>
                <label for="description" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                    Description
                </label>
                <textarea id="description" name="description" rows="4"
                          placeholder="Write a short description..."
                          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('description', $category->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-950">
            <a href="{{ route('categories.index') }}"
               class="rounded-xl border border-slate-300 px-5 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                <i class="fa-solid fa-save mr-2"></i>
                Update Category
            </button>
        </div>
    </form>
</div>
@endsection
