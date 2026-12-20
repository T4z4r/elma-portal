<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\CraftNmbInvoice;
use App\Models\InvoiceBrandingSetting;
use App\Services\AuditService;
use App\Services\InvoicePdfService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InvoiceManagementController extends Controller
{
    private const PAGE_SIZE = 20;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:all,client,craft-nmb'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $type = $filters['type'] ?? 'all';
        $search = trim((string) ($filters['search'] ?? ''));
        $records = new Collection();

        if (in_array($type, ['all', 'client'], true)) {
            foreach (BillingInvoice::query()->get() as $invoice) {
                $records->push([
                    'type' => 'client', 'typeLabel' => 'Client invoice', 'id' => $invoice->id,
                    'number' => $invoice->invoice_number, 'recipient' => $invoice->statement['billedTo']['name'] ?? 'Client '.$invoice->client_id,
                    'clientId' => $invoice->client_id, 'period' => $invoice->period,
                    'issuedAt' => $invoice->created_at, 'transactions' => (int) ($invoice->statement['successfulTransactions'] ?? 0),
                    'amount' => (float) ($invoice->statement['netPayable'] ?? 0), 'model' => $invoice,
                ]);
            }
        }
        if (in_array($type, ['all', 'craft-nmb'], true)) {
            foreach (CraftNmbInvoice::query()->get() as $invoice) {
                $records->push([
                    'type' => 'craft-nmb', 'typeLabel' => 'Craft to NMB', 'id' => $invoice->id,
                    'number' => $invoice->invoice_number, 'recipient' => 'NMB Bank Plc',
                    'clientId' => null, 'period' => $invoice->period_label,
                    'issuedAt' => $invoice->created_at, 'transactions' => (int) ($invoice->statement['successfulTransactions'] ?? 0),
                    'amount' => (float) ($invoice->statement['netPayable'] ?? 0), 'model' => $invoice,
                ]);
            }
        }

        $stats = [
            'count' => $records->count(),
            'amount' => (float) $records->sum('amount'),
            'client_count' => $records->where('type', 'client')->count(),
            'client_amount' => (float) $records->where('type', 'client')->sum('amount'),
            'craft_count' => $records->where('type', 'craft-nmb')->count(),
            'craft_amount' => (float) $records->where('type', 'craft-nmb')->sum('amount'),
        ];

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $records = $records->filter(fn (array $row) => str_contains(mb_strtolower(implode(' ', [
                $row['number'], $row['recipient'], (string) $row['clientId'], $row['period'],
            ])), $needle));
        }

        $records = $records->sortByDesc(fn (array $row) => $row['issuedAt']?->timestamp ?? 0)->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $invoices = new LengthAwarePaginator(
            $records->forPage($page, self::PAGE_SIZE)->values(),
            $records->count(),
            self::PAGE_SIZE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('invoice-register.index', compact('invoices', 'type', 'search', 'stats'));
    }

    public function edit(string $type, int $invoice)
    {
        $record = $this->findInvoice($type, $invoice);
        return view('invoice-register.edit', ['type' => $type, 'invoice' => $record]);
    }

    public function update(Request $request, string $type, int $invoice, AuditService $audit)
    {
        $record = $this->findInvoice($type, $invoice);
        if ($type === 'client') {
            $data = $request->validate([
                'billedToName' => ['required', 'string', 'max:150'],
                'billedToAddress' => ['nullable', 'string', 'max:1000'],
                'billedToEmail' => ['nullable', 'email', 'max:255'],
                'billedToPhone' => ['nullable', 'string', 'max:60'],
            ]);
            $statement = $record->statement ?? [];
            $statement['billedTo'] = [
                'name' => trim($data['billedToName']),
                'address' => trim((string) ($data['billedToAddress'] ?? '')) ?: null,
                'email' => trim((string) ($data['billedToEmail'] ?? '')) ?: null,
                'phone' => trim((string) ($data['billedToPhone'] ?? '')) ?: null,
            ];
            $record->statement = $statement;
            $record->save();
        } else {
            $data = $request->validate(['taxRate' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2']]);
            $statement = $record->statement ?? [];
            $taxRate = (float) $data['taxRate'];
            $subtotal = (float) ($statement['subtotal'] ?? 0);
            $taxAmount = round($subtotal * $taxRate / 100, 2);
            $statement['taxRate'] = $taxRate;
            $statement['taxAmount'] = $taxAmount;
            $statement['taxStatus'] = $taxRate > 0 ? 'APPLIED' : 'NOT APPLIED';
            $statement['netPayable'] = round($subtotal + $taxAmount, 2);
            $record->statement = $statement;
            $record->save();
        }

        $audit->record($request, 'invoice.update', true, $type === 'client' ? 'billing_invoice' : 'craft_nmb_invoice', (string) $record->id, 'Updated invoice '.$record->invoice_number.'.');

        return redirect()->route('invoice-register.index')->with('success', 'Invoice updated.');
    }

    public function destroy(Request $request, string $type, int $invoice, AuditService $audit)
    {
        $record = $this->findInvoice($type, $invoice);
        $number = $record->invoice_number;
        $targetType = $type === 'client' ? 'billing_invoice' : 'craft_nmb_invoice';
        $record->delete();
        $audit->record($request, 'invoice.delete', true, $targetType, (string) $invoice, 'Deleted invoice '.$number.'.');

        return redirect()->route('invoice-register.index')->with('success', 'Invoice deleted.');
    }

    public function download(string $type, int $invoice, InvoicePdfService $pdf)
    {
        $record = $this->findInvoice($type, $invoice);
        $branding = InvoiceBrandingSetting::query()->first();
        $content = $pdf->render($type, $record, $branding);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $record->invoice_number).'.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($content),
        ]);
    }

    private function findInvoice(string $type, int $id): BillingInvoice|CraftNmbInvoice
    {
        return match ($type) {
            'client' => BillingInvoice::query()->findOrFail($id),
            'craft-nmb' => CraftNmbInvoice::query()->findOrFail($id),
            default => abort(404),
        };
    }
}
