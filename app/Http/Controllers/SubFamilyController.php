<?php
namespace App\Http\Controllers;

use App\Models\Family;
use App\Models\SubFamily;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SubFamilyController extends Controller
{
    public function index()
    {
        $subFamilies = SubFamily::with('family')
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('SubFamilies/Index', [
            'subFamilies' => $subFamilies,
        ]);
    }

    public function create()
    {
        return Inertia::render('SubFamilies/Create', [
            'families' => Family::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'family_id' => ['required', 'exists:families,id'],
        ]);

        SubFamily::create($validated);

        return redirect()
            ->route('sub-families.index')
            ->with('success', 'Subfamily created successfully.');
    }

    public function show(SubFamily $subFamily)
    {
        return Inertia::render('SubFamilies/Show', [
            'subFamily' => $subFamily->load('family'),
        ]);
    }

    public function edit(SubFamily $subFamily)
    {
        return Inertia::render('SubFamilies/Edit', [
            'subFamily' => $subFamily,
            'families' => Family::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, SubFamily $subFamily)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'family_id' => ['required', 'exists:families,id'],
        ]);

        $subFamily->update($validated);

        return redirect()
            ->route('sub-families.index')
            ->with('success', 'Subfamily updated successfully.');
    }

    public function destroy(SubFamily $subFamily)
    {
        $subFamily->delete();

        return redirect()
            ->route('sub-families.index')
            ->with('success', 'Subfamily deleted successfully.');
    }
}
