<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Settings/Edit', [
            'settings' => [
                'company_name' => AppSetting::getValue('company_name', 'StockDZ'),
                'currency' => AppSetting::getValue('currency', 'DZD'),
                'allow_negative_stock' => AppSetting::getValue('allow_negative_stock', '0') === '1',
                'default_tax_rate' => AppSetting::getValue('default_tax_rate', '19'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'allow_negative_stock' => ['required', 'boolean'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        AppSetting::setValue('company_name', $validated['company_name']);
        AppSetting::setValue('currency', strtoupper($validated['currency']));
        AppSetting::setValue('allow_negative_stock', $validated['allow_negative_stock'] ? '1' : '0');
        AppSetting::setValue('default_tax_rate', (string) $validated['default_tax_rate']);

        return back()->with('success', 'Paramètres enregistrés.');
    }
}
