<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    // Display all categories
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('categories.view'), 403);

        $search = $request->input('search');

        $categories = Category::with('parent')
            ->withCount(['children', 'products'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('categories.index', compact('categories', 'search'));
    }

    // Show category creation form
    public function create()
    {
        abort_unless(auth()->user()->can('categories.create'), 403);

        $parentCategories = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('categories.create', compact('parentCategories'));
    }

    // Store a new category
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('categories.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'code' => ['nullable', 'string', 'max:50', 'unique:categories,code'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (!empty($validated['parent_id'])) {
            $parent = Category::findOrFail($validated['parent_id']);

            if ($parent->parent_id !== null) {
                return back()->withInput()->withErrors([
                    'parent_id' => 'Only a main category can be selected as parent.',
                ]);
            }
        }

        $validated['slug'] = $this->generateUniqueSlug($validated['name']);

        Category::create($validated);

        return redirect()->route('categories.index')
            ->with('success', 'Category created successfully.');
    }

    // Display a single category
    public function show(Category $category)
    {
        abort_unless(auth()->user()->can('categories.view'), 403);

        return redirect()->route('categories.edit', $category);
    }

    // Show category edit form
    public function edit(Category $category)
    {
        abort_unless(auth()->user()->can('categories.edit'), 403);

        $parentCategories = Category::whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('categories.edit', compact('category', 'parentCategories'));
    }

    // Update an existing category
    public function update(Request $request, Category $category)
    {
        abort_unless(auth()->user()->can('categories.edit'), 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
                Rule::notIn([$category->id]),
            ],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('categories', 'code')->ignore($category->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (!empty($validated['parent_id'])) {
            $parent = Category::findOrFail($validated['parent_id']);

            if ($parent->parent_id !== null || $this->isDescendant($parent, $category)) {
                return back()->withInput()->withErrors([
                    'parent_id' => 'Invalid parent category selected.',
                ]);
            }
        }

        if ($category->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug(
                $validated['name'],
                $category->id
            );
        }

        $category->update($validated);

        return redirect()->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    // Delete a category safely
    public function destroy(Category $category)
    {
        abort_unless(auth()->user()->can('categories.delete'), 403);

        if ($category->children()->exists()) {
            return back()->with('error', 'This category has subcategories. Remove or move them first.');
        }

        if ($category->products()->exists()) {
            return back()->with('error', 'This category is assigned to products and cannot be deleted.');
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    // Generate a unique slug
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while (
            Category::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $originalSlug . '-' . $counter++;
        }

        return $slug;
    }

    // Check whether a category is a descendant of another category
    private function isDescendant(Category $candidate, Category $category): bool
    {
        $parentId = $candidate->parent_id;

        while ($parentId !== null) {
            if ($parentId === $category->id) {
                return true;
            }

            $parentId = Category::whereKey($parentId)->value('parent_id');
        }

        return false;
    }
}
