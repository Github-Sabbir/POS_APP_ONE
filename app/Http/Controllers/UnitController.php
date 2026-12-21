<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('units.view'), 403);

        $search = $request->input('search');

        $units = Unit::withCount('products')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('short_name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('units.index', compact('units', 'search'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('units.create'), 403);

        return view('units.create');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('units.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:units,name'],
            'short_name' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'max:30', 'unique:units,code'],
            'precision' => ['required', 'integer', 'min:0', 'max:10'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        Unit::create($validated);

        return redirect()->route('units.index')
            ->with('success', 'Unit created successfully.');
    }

    public function show(Unit $unit)
    {
        abort_unless(auth()->user()->can('units.view'), 403);

        return redirect()->route('units.edit', $unit);
    }

    public function edit(Unit $unit)
    {
        abort_unless(auth()->user()->can('units.edit'), 403);

        return view('units.edit', compact('unit'));
    }

    public function update(Request $request, Unit $unit)
    {
        abort_unless(auth()->user()->can('units.edit'), 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units', 'name')->ignore($unit->id),
            ],
            'short_name' => ['required', 'string', 'max:20'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('units', 'code')->ignore($unit->id),
            ],
            'precision' => ['required', 'integer', 'min:0', 'max:10'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $unit->update($validated);

        return redirect()->route('units.index')
            ->with('success', 'Unit updated successfully.');
    }

    public function destroy(Unit $unit)
    {
        abort_unless(auth()->user()->can('units.delete'), 403);

        if ($unit->products()->exists()) {
            return back()->with(
                'error',
                'This unit is assigned to products and cannot be deleted.'
            );
        }

        $unit->delete();

        return redirect()->route('units.index')
            ->with('success', 'Unit deleted successfully.');
    }
}
