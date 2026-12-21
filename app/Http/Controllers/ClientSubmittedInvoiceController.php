<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClientSubmittedInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClientSubmittedInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $clientUser = $request->user('client');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:all,submitted,paid,unpaid'],
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? 'all';
        $statusTotals = ClientSubmittedInvoice::query()->where('client_id', $clientUser->client_id)
            ->selectRaw('status, COUNT(*) as invoice_count, SUM(amount) as amount_total')
            ->groupBy('status')->get()->keyBy('status');
        $stats = [
            'total' => (int) $statusTotals->sum('invoice_count'),
            'submitted' => (int) ($statusTotals->get('submitted')->invoice_count ?? 0),
            'submitted_amount' => (float) ($statusTotals->get('submitted')->amount_total ?? 0),
            'paid' => (int) ($statusTotals->get('paid')->invoice_count ?? 0),
            'paid_amount' => (float) ($statusTotals->get('paid')->amount_total ?? 0),
            'unpaid' => (int) ($statusTotals->get('unpaid')->invoice_count ?? 0),
            'unpaid_amount' => (float) ($statusTotals->get('unpaid')->amount_total ?? 0),
        ];
        $invoices = ClientSubmittedInvoice::query()
            ->where('client_id', $clientUser->client_id)
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('invoice_number', 'like', '%'.$search.'%')
                ->orWhere('supplier_name', 'like', '%'.$search.'%')))
            ->when(!empty($filters['fromDate']), fn ($query) => $query->whereDate('issued_at', '>=', $filters['fromDate']))
            ->when(!empty($filters['toDate']), fn ($query) => $query->whereDate('issued_at', '<=', $filters['toDate']))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('client.submitted-invoices.index', compact('invoices', 'filters', 'search', 'status', 'stats'));
    }

    public function store(Request $request)
    {
        $clientUser = $request->user('client');
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:100', Rule::unique('client_submitted_invoices', 'invoice_number')->where('client_id', $clientUser->client_id)],
            'issued_at' => ['required', 'date', 'before_or_equal:today'],
            'due_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'invoice_file' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ]);

        $file = $request->file('invoice_file');
        $directory = 'client-invoices/'.hash('sha256', (string) $clientUser->client_id);
        $path = $file->store($directory, 'local');
        if (!$path) throw ValidationException::withMessages(['invoice_file' => 'The invoice file could not be saved. Please try again.']);

        $invoice = ClientSubmittedInvoice::create([
            'client_id' => $clientUser->client_id,
            'invoice_number' => trim($data['invoice_number']),
            'supplier_name' => trim((string) $clientUser->name),
            'issued_at' => $data['issued_at'],
            'due_at' => $data['due_at'] ?? null,
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'attachment_path' => $path,
            'attachment_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
            'attachment_mime' => $file->getMimeType() ?: 'application/octet-stream',
            'status' => 'submitted',
            'submitted_by' => $clientUser->id,
        ]);

        $this->auditClient($request, $invoice, 'client_invoice.submitted', 'Client submitted invoice '.$invoice->invoice_number.'.');

        return redirect()->route('client.submitted-invoices.index')->with('success', 'Invoice submitted to Craft for payment review.');
    }

    public function update(Request $request, ClientSubmittedInvoice $invoice)
    {
        $clientUser = $request->user('client');
        $this->ensureClientCanManage($invoice, $clientUser->client_id);
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:100', Rule::unique('client_submitted_invoices', 'invoice_number')->where('client_id', $clientUser->client_id)->ignore($invoice->id)],
            'issued_at' => ['required', 'date', 'before_or_equal:today'],
            'due_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'invoice_file' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ]);

        $oldPath = $invoice->attachment_path;
        $file = $request->file('invoice_file');
        $newPath = $file?->store('client-invoices/'.hash('sha256', (string) $clientUser->client_id), 'local');
        if ($file && !$newPath) {
            throw ValidationException::withMessages(['invoice_file' => 'The invoice file could not be saved. Please try again.']);
        }

        $invoice->forceFill([
            'invoice_number' => trim($data['invoice_number']),
            'supplier_name' => trim((string) $clientUser->name),
            'issued_at' => $data['issued_at'],
            'due_at' => $data['due_at'] ?? null,
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            ...($file ? [
                'attachment_path' => $newPath,
                'attachment_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'attachment_mime' => $file->getMimeType() ?: 'application/octet-stream',
            ] : []),
        ])->save();

        if ($file) Storage::disk('local')->delete($oldPath);
        $this->auditClient($request, $invoice, 'client_invoice.updated', 'Client updated pending invoice '.$invoice->invoice_number.'.');
        return redirect()->route('client.submitted-invoices.index')->with('success', 'Invoice updated.');
    }

    public function destroy(Request $request, ClientSubmittedInvoice $invoice)
    {
        $this->ensureClientCanManage($invoice, $request->user('client')->client_id);
        Storage::disk('local')->delete($invoice->attachment_path);
        $number = $invoice->invoice_number;
        $this->auditClient($request, $invoice, 'client_invoice.deleted', 'Client deleted pending invoice '.$number.'.');
        $invoice->delete();
        return redirect()->route('client.submitted-invoices.index')->with('success', 'Invoice deleted.');
    }

    public function show(Request $request, ClientSubmittedInvoice $invoice)
    {
        abort_unless((string) $invoice->client_id === (string) $request->user('client')->client_id, 404);
        return view('client.submitted-invoices.show', compact('invoice'));
    }

    public function attachmentForClient(Request $request, ClientSubmittedInvoice $invoice)
    {
        abort_unless((string) $invoice->client_id === (string) $request->user('client')->client_id, 404);
        return $this->download($invoice);
    }

    public function attachmentForInternal(ClientSubmittedInvoice $invoice)
    {
        return $this->download($invoice);
    }

    public function destroyInternal(Request $request, ClientSubmittedInvoice $invoice, AuditService $audit)
    {
        $number = $invoice->invoice_number;
        $id = (string) $invoice->id;
        Storage::disk('local')->delete($invoice->attachment_path);
        $invoice->delete();
        $audit->record($request, 'client_invoice.deleted_by_admin', true, 'client_submitted_invoice', $id, 'Internal administrator deleted client-submitted invoice '.$number.'.');

        return redirect()->route('client-invoice-review.index')->with('success', 'Client invoice deleted.');
    }

    private function ensureClientCanManage(ClientSubmittedInvoice $invoice, string $clientId): void
    {
        abort_unless((string) $invoice->client_id === (string) $clientId, 404);
        abort_unless($invoice->status === 'submitted' && $invoice->confirmed_at === null, 403, 'This invoice can no longer be changed because Craft has reviewed it.');
    }

    private function download(ClientSubmittedInvoice $invoice)
    {
        abort_unless(Storage::disk('local')->exists($invoice->attachment_path), 404);
        return Storage::disk('local')->download(
            $invoice->attachment_path,
            basename($invoice->attachment_name),
            ['Content-Type' => $invoice->attachment_mime, 'X-Content-Type-Options' => 'nosniff']
        );
    }

    private function auditClient(Request $request, ClientSubmittedInvoice $invoice, string $action, string $summary): void
    {
        $actor = $request->user('client');
        AuditLog::create([
            'user_id' => null,
            'operator_id' => null,
            'action' => $action,
            'target_type' => 'client_submitted_invoice',
            'target_id' => (string) $invoice->id,
            'success' => true,
            'summary' => $summary.' Client ID '.$actor->client_id.'; client user ID '.$actor->id.'.',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
