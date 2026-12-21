<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('brands.view'), 403);

        $search = $request->input('search');

        $brands = Brand::withCount('products')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('brands.index', compact('brands', 'search'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('brands.create'), 403);

        return view('brands.create');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('brands.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:brands,name'],
            'code' => ['nullable', 'string', 'max:50', 'unique:brands,code'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $validated['slug'] = $this->generateUniqueSlug($validated['name']);

        Brand::create($validated);

        return redirect()->route('brands.index')
            ->with('success', 'Brand created successfully.');
    }

    public function show(Brand $brand)
    {
        abort_unless(auth()->user()->can('brands.view'), 403);

        return redirect()->route('brands.edit', $brand);
    }

    public function edit(Brand $brand)
    {
        abort_unless(auth()->user()->can('brands.edit'), 403);

        return view('brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        abort_unless(auth()->user()->can('brands.edit'), 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('brands', 'name')->ignore($brand->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('brands', 'code')->ignore($brand->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($brand->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug(
                $validated['name'],
                $brand->id
            );
        }

        $brand->update($validated);

        return redirect()->route('brands.index')
            ->with('success', 'Brand updated successfully.');
    }

    public function destroy(Brand $brand)
    {
        abort_unless(auth()->user()->can('brands.delete'), 403);

        if ($brand->products()->exists()) {
            return back()->with(
                'error',
                'This brand is assigned to products and cannot be deleted.'
            );
        }

        $brand->delete();

        return redirect()->route('brands.index')
            ->with('success', 'Brand deleted successfully.');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $originalSlug = Str::slug($name);
        $slug = $originalSlug;
        $counter = 1;

        while (Brand::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        return $slug;
    }
}
