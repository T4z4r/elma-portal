<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\InvoiceBrandingSetting;
use App\Services\AuditService;
use App\Services\GatewayApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BillingInvoiceController extends Controller
{
    public function generate(Request $request, GatewayApiService $gateway, AuditService $audit)
    {
        $data = $request->validate([
            'clientId' => ['required', 'string', 'max:100'],
            'period' => ['required', 'date_format:Y-m'],
        ]);

        try {
            $statement = $gateway->billingForClient($data['clientId'], $data['period']);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['invoice' => 'The statement could not be refreshed. No invoice was generated.']);
        }

        abort_if((int) ($statement['successfulTransactions'] ?? 0) < 1 || (float) ($statement['netPayable'] ?? 0) <= 0, 422, 'An invoice requires successful transactions and a positive net payable.');

        $invoice = BillingInvoice::updateOrCreate(
            ['client_id' => $data['clientId'], 'period' => $data['period']],
            [
                'invoice_number' => 'INV-'.$data['period'].'-'.Str::upper(Str::random(8)),
                'statement' => $statement,
                'created_by' => $request->user()->id,
                'share_token_hash' => null,
                'share_expires_at' => null,
            ],
        );

        $audit->record($request, 'billing.invoice.generate', true, 'billing_invoice', (string) $invoice->id, 'Generated invoice '.$invoice->invoice_number.'.');

        return redirect()->route('billing.invoices.show', $invoice)->with('success', 'Invoice generated.');
    }

    public function show(BillingInvoice $invoice)
    {
        $branding = InvoiceBrandingSetting::query()->first();
        return view('billing.invoice', compact('invoice', 'branding'));
    }

    public function share(Request $request, BillingInvoice $invoice, AuditService $audit)
    {
        $data = $request->validate(['expires_in' => ['required', 'integer', 'in:1,7,30']]);
        $token = Str::random(64);
        $invoice->forceFill([
            'share_token_hash' => hash('sha256', $token),
            'share_expires_at' => now()->addDays((int) $data['expires_in']),
        ])->save();

        $audit->record($request, 'billing.invoice.share', true, 'billing_invoice', (string) $invoice->id, 'Created an invoice share link expiring in '.$data['expires_in'].' days.');

        return back()->with('invoice_share_url', route('billing.invoices.shared', ['token' => $token]));
    }

    public function shared(string $token)
    {
        $invoice = BillingInvoice::query()->where('share_token_hash', hash('sha256', $token))->firstOrFail();
        abort_if(!$invoice->share_expires_at || $invoice->share_expires_at->isPast(), 404);

        $branding = InvoiceBrandingSetting::query()->first();
        return view('billing.invoice', compact('invoice', 'branding'))->with('shared', true);
    }
}
