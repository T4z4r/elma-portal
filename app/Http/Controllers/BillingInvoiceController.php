<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\InvoiceBrandingSetting;
use App\Services\AuditService;
use App\Services\GatewayApiService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BillingInvoiceController extends Controller
{
    public function generate(Request $request, GatewayApiService $gateway, AuditService $audit)
    {
        $data = $request->validate([
            'clientId' => ['required', 'string', 'max:100'],
            'period' => ['required', 'date_format:Y-m'],
            'billedToName' => ['nullable', 'string', 'max:150'],
            'billedToAddress' => ['nullable', 'string', 'max:1000'],
            'billedToEmail' => ['nullable', 'email', 'max:255'],
            'billedToPhone' => ['nullable', 'string', 'max:60'],
        ]);

        return $this->createInvoice($request, $gateway, $audit, $data['clientId'], $data['period'], [
            'name' => $data['billedToName'] ?? null,
            'address' => $data['billedToAddress'] ?? null,
            'email' => $data['billedToEmail'] ?? null,
            'phone' => $data['billedToPhone'] ?? null,
        ], $request->user()->id, false);
    }

    public function generateForClient(Request $request, GatewayApiService $gateway, AuditService $audit)
    {
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'billedToAddress' => ['nullable', 'string', 'max:1000'],
        ]);
        $clientUser = $request->user('client');
        $clientId = (string) $clientUser->client_id;
        $existing = BillingInvoice::query()->where('client_id', $clientId)->where('period', $data['period'])->first();
        if ($existing) {
            return redirect()->route('client.invoices.show', $existing)->with('info', 'An invoice already exists for this billing period.');
        }

        return $this->createInvoice($request, $gateway, $audit, $clientId, $data['period'], [
            'name' => $clientUser->name,
            'address' => $data['billedToAddress'] ?? null,
            'email' => $clientUser->email,
            'phone' => $clientUser->phone,
        ], null, true);
    }

    private function createInvoice(Request $request, GatewayApiService $gateway, AuditService $audit, string $clientId, string $period, array $billedToData, ?int $createdBy, bool $clientGenerated)
    {

        try {
            $statement = $gateway->billingForClient($clientId, $period);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['invoice' => 'The statement could not be refreshed. No invoice was generated.']);
        }

        abort_if((int) ($statement['successfulTransactions'] ?? 0) < 1 || (float) ($statement['netPayable'] ?? 0) <= 0, 422, 'An invoice requires successful transactions and a positive net payable.');

        try {
            [$transactionCounts, $transactionFees] = $this->transactionBreakdown($gateway, $clientId, $period);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['invoice' => 'Transaction counts could not be verified by service. No invoice was generated.']);
        }

        $baseAmount = (float) ($statement['clientCommission'] ?? 0);
        $weights = $transactionFees;
        if (array_sum($weights) <= 0) $weights = $transactionCounts;
        $servicesWithTransactions = array_values(array_filter(['GEPG', 'LUKU'], fn ($service) => $transactionCounts[$service] > 0));
        $commissionByService = ['GEPG' => 0.0, 'LUKU' => 0.0];
        $allocated = 0.0;
        foreach ($servicesWithTransactions as $index => $service) {
            $last = $index === count($servicesWithTransactions) - 1;
            $share = $last
                ? round($baseAmount - $allocated, 2)
                : round($baseAmount * ($weights[$service] / array_sum($weights)), 2);
            $commissionByService[$service] = $share;
            $allocated += $share;
        }
        $statement['invoiceTransactionCounts'] = $transactionCounts;
        $statement['invoiceCommissionByService'] = $commissionByService;
        $statement['billedTo'] = [
            'name' => trim((string) ($billedToData['name'] ?? '')) ?: 'Client '.$clientId,
            'address' => trim((string) ($billedToData['address'] ?? '')) ?: null,
            'email' => trim((string) ($billedToData['email'] ?? '')) ?: null,
            'phone' => trim((string) ($billedToData['phone'] ?? '')) ?: null,
        ];

        $invoice = BillingInvoice::updateOrCreate(
            ['client_id' => $clientId, 'period' => $period],
            [
                'invoice_number' => 'INV-'.$period.'-'.Str::upper(Str::random(8)),
                'statement' => $statement,
                'created_by' => $createdBy,
                'share_token_hash' => null,
                'share_expires_at' => null,
            ],
        );

        if (!$clientGenerated) {
            $audit->record($request, 'billing.invoice.generate', true, 'billing_invoice', (string) $invoice->id, 'Generated invoice '.$invoice->invoice_number.'.');
            return redirect()->route('billing.invoices.show', $invoice)->with('success', 'Invoice generated.');
        }

        return redirect()->route('client.invoices.show', $invoice)->with('success', 'Invoice generated.');
    }

    public function show(BillingInvoice $invoice)
    {
        $branding = InvoiceBrandingSetting::query()->first();
        return view('billing.invoice', compact('invoice', 'branding'));
    }

    public function showForClient(Request $request, BillingInvoice $invoice)
    {
        abort_unless((string) $invoice->client_id === (string) $request->user('client')->client_id, 404);
        $branding = InvoiceBrandingSetting::query()->first();
        return view('billing.invoice', compact('invoice', 'branding'))->with('clientViewer', true);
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

    private function transactionBreakdown(GatewayApiService $gateway, string $clientId, string $period): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();
        $end = $start->endOfMonth()->min(CarbonImmutable::now());
        $filters = [
            'clientId' => $clientId,
            'service' => 'ALL',
            'status' => 'SUCCESS',
            'fromDate' => $start->toDateString(),
            'toDate' => $end->toDateString(),
            'pageSize' => 200,
        ];
        $first = $gateway->payments($filters + ['page' => 1]);
        $totalRecords = max(0, (int) ($first['totalRecords'] ?? count($first['payments'] ?? [])));
        $lastPage = max(1, (int) ceil($totalRecords / 200));
        $counts = ['GEPG' => 0, 'LUKU' => 0];
        $fees = ['GEPG' => 0.0, 'LUKU' => 0.0];

        for ($page = 1; $page <= $lastPage; $page++) {
            $result = $page === 1 ? $first : $gateway->payments($filters + ['page' => $page]);
            foreach (($result['payments'] ?? []) as $payment) {
                $service = strtoupper((string) ($payment['service'] ?? ''));
                if (!array_key_exists($service, $counts)) continue;
                $counts[$service]++;
                $fees[$service] += (float) ($payment['transactionFee'] ?? 0);
            }
        }

        if (array_sum($counts) !== $totalRecords) {
            throw new \RuntimeException('The transaction pages did not match the total returned by the gateway.');
        }
        if (array_sum($counts) < 1) {
            throw new \RuntimeException('No billable GEPG or LUKU transactions were returned.');
        }

        return [$counts, $fees];
    }
}
