@extends('layouts.erp')

@section('title', 'Edit Unit')
@section('page-heading', 'Edit Unit')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div>
        <a href="{{ route('units.index') }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
            <i class="fa-solid fa-arrow-left"></i>
            Back to Units
        </a>

        <h2 class="mt-3 text-xl font-bold text-slate-900 dark:text-white">Edit Unit</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            Update measurement unit information and settings.
        </p>
    </div>

    <form method="POST" action="{{ route('units.update', $unit) }}"
          class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        @csrf
        @method('PUT')

        <div class="space-y-6 p-6 sm:p-8">

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Unit Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name', $unit->name) }}" required
                           placeholder="e.g. Kilogram"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="short_name" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Short Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="short_name" name="short_name"
                           value="{{ old('short_name', $unit->short_name) }}" required
                           placeholder="e.g. kg"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('short_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="code" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Unit Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="code" name="code"
                           value="{{ old('code', $unit->code) }}" required
                           placeholder="e.g. KG"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('code')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="precision" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Decimal Precision <span class="text-red-500">*</span>
                    </label>
                    <select id="precision" name="precision" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @for($i = 0; $i <= 10; $i++)
                            <option value="{{ $i }}" {{ (string) old('precision', $unit->precision) === (string) $i ? 'selected' : '' }}>
                                {{ $i }} {{ $i === 1 ? 'Decimal Place' : 'Decimal Places' }}
                            </option>
                        @endfor
                    </select>
                    @error('precision')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="is_active" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select id="is_active" name="is_active" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="1" {{ (string) old('is_active', (int) $unit->is_active) === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ (string) old('is_active', (int) $unit->is_active) === '0' ? 'selected' : '' }}>Inactive</option>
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
                          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('description', $unit->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
            </div>

        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-950">
            <a href="{{ route('units.index') }}"
               class="rounded-xl border border-slate-300 px-5 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                <i class="fa-solid fa-save mr-2"></i>
                Update Unit
            </button>
        </div>
    </form>
</div>
@endsection
