<?php

namespace App\Http\Controllers;

use App\Models\CostEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CostEntryController extends Controller
{
    public function index(Request $request): Response
    {
        $nature = (string) $request->input('nature', '');
        $category = (string) $request->input('category', '');

        $entries = CostEntry::with('user')
            ->when(in_array($nature, array_keys(CostEntry::NATURES), true), fn ($q) => $q->where('nature', $nature))
            ->when(in_array($category, array_keys(CostEntry::CATEGORIES), true), fn ($q) => $q->where('category', $category))
            ->orderByDesc('incurred_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $actualTotal = (float) CostEntry::where('nature', 'actual_expense')->sum('amount');
        $estimatedLossTotal = (float) CostEntry::where('nature', 'estimated_loss')->sum('amount');

        return Inertia::render('Costs/Index', [
            'entries' => $entries,
            'categories' => CostEntry::CATEGORIES,
            'natures' => CostEntry::NATURES,
            'summary' => [
                'actual_expenses' => round($actualTotal, 2),
                'estimated_losses' => round($estimatedLossTotal, 2),
            ],
            'filters' => [
                'nature' => $nature,
                'category' => $category,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Costs/Create', [
            'categories' => CostEntry::CATEGORIES,
            'natures' => CostEntry::NATURES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(CostEntry::CATEGORIES))],
            'nature' => ['required', Rule::in(array_keys(CostEntry::NATURES))],
            'amount' => ['required', 'numeric', 'gt:0'],
            'incurred_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        CostEntry::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('costs.index')
            ->with('success', 'Coût / charge enregistré(e).');
    }

    public function destroy(CostEntry $cost): RedirectResponse
    {
        $cost->delete();

        return back()->with('success', 'Entrée supprimée.');
    }
}
