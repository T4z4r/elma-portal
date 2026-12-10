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
        $invoices = ClientSubmittedInvoice::query()
            ->where('client_id', $clientUser->client_id)
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('client.submitted-invoices.index', compact('invoices'));
    }

    public function store(Request $request)
    {
        $clientUser = $request->user('client');
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:100', Rule::unique('client_submitted_invoices', 'invoice_number')->where('client_id', $clientUser->client_id)],
            'supplier_name' => ['required', 'string', 'max:200'],
            'issued_at' => ['required', 'date', 'before_or_equal:today'],
            'due_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'invoice_file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ]);

        $file = $request->file('invoice_file');
        $directory = 'client-invoices/'.hash('sha256', (string) $clientUser->client_id);
        $path = $file->store($directory, 'local');
        if (!$path) throw ValidationException::withMessages(['invoice_file' => 'The invoice file could not be saved. Please try again.']);

        $invoice = ClientSubmittedInvoice::create([
            'client_id' => $clientUser->client_id,
            'invoice_number' => trim($data['invoice_number']),
            'supplier_name' => trim($data['supplier_name']),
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

    public function attachmentForClient(Request $request, ClientSubmittedInvoice $invoice)
    {
        abort_unless((string) $invoice->client_id === (string) $request->user('client')->client_id, 404);
        return $this->download($invoice);
    }

    public function attachmentForInternal(ClientSubmittedInvoice $invoice)
    {
        return $this->download($invoice);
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
