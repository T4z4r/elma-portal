<?php

namespace App\Http\Controllers;

use App\Models\InvoiceBrandingSetting;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoiceBrandingController extends Controller
{
    public function edit()
    {
        $settings = InvoiceBrandingSetting::query()->first() ?? new InvoiceBrandingSetting([
            'company_name' => 'Elma Bank',
            'primary_color' => '#175b8c',
            'accent_color' => '#e89125',
            'recipient_name' => 'NMB Bank Plc',
            'recipient_address' => "Ohio Street\nP.O. Box 9213\nDar es Salaam, Tanzania",
        ]);

        return view('settings.invoice-branding', compact('settings'));
    }

    public function update(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:1000'],
            'tax_identification_number' => ['nullable', 'string', 'max:80'],
            'vat_registration_number' => ['nullable', 'string', 'max:80'],
            'recipient_name' => ['nullable', 'string', 'max:150'],
            'recipient_address' => ['nullable', 'string', 'max:1000'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_number' => ['nullable', 'string', 'max:80'],
            'bank_swift' => ['nullable', 'string', 'max:30'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'footer_note' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $settings = InvoiceBrandingSetting::query()->first() ?? new InvoiceBrandingSetting();
        $settings->fill(collect($data)->except(['logo', 'remove_logo'])->all());
        foreach ([
            'tagline', 'email', 'phone', 'address', 'footer_note',
            'tax_identification_number', 'vat_registration_number', 'recipient_name', 'recipient_address',
            'bank_account_name', 'bank_name', 'bank_account_number', 'bank_swift',
        ] as $field) {
            if (!array_key_exists($field, $data)) $settings->{$field} = null;
        }
        if ($request->boolean('remove_logo') && $settings->logo_path) {
            Storage::disk('public')->delete($settings->logo_path);
            $settings->logo_path = null;
        }
        if ($request->hasFile('logo')) {
            if ($settings->logo_path) Storage::disk('public')->delete($settings->logo_path);
            $settings->logo_path = $request->file('logo')->store('invoice-branding', 'public');
        }
        $settings->save();

        $audit->record($request, 'settings.invoice_branding.update', true, 'invoice_branding', (string) $settings->id, 'Updated invoice branding settings.');

        return back()->with('success', 'Invoice branding saved.');
    }
}
