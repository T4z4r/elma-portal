<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClientSubmittedInvoice;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClientInvoiceReviewController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:all,submitted,paid,unpaid'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $status = $filters['status'] ?? 'submitted';
        $search = trim((string) ($filters['search'] ?? ''));
        $invoices = ClientSubmittedInvoice::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('client_id', 'like', '%'.$search.'%')
                ->orWhere('invoice_number', 'like', '%'.$search.'%')
                ->orWhere('supplier_name', 'like', '%'.$search.'%')))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('client-invoice-review.index', compact('invoices', 'status', 'search'));
    }

    public function show(ClientSubmittedInvoice $invoice)
    {
        return view('client-invoice-review.show', compact('invoice'));
    }

    public function updateStatus(Request $request, ClientSubmittedInvoice $invoice, AuditService $audit)
    {
        $user = $request->user();
        abort_unless($user->can('billing.decide') || $user->is_admin && in_array($user->role, ['super_admin', 'finance_admin'], true), 403, 'Only finance-authorized internal users can confirm invoice payment.');
        $data = $request->validate([
            'status' => ['required', Rule::in(['paid', 'unpaid'])],
            'paid_at' => ['nullable', 'date', 'required_if:status,paid'],
            'payment_reference' => ['nullable', 'string', 'max:150', 'required_if:status,paid'],
            'payment_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['status'] === 'paid' && empty($data['payment_reference'])) {
            throw ValidationException::withMessages(['payment_reference' => 'Enter the payment reference used to confirm payment.']);
        }

        $previousStatus = $invoice->status;
        $invoice->forceFill([
            'status' => $data['status'],
            'paid_at' => $data['status'] === 'paid' ? ($data['paid_at'] ?? now()) : null,
            'payment_reference' => $data['status'] === 'paid' ? trim($data['payment_reference']) : null,
            'payment_notes' => trim((string) ($data['payment_notes'] ?? '')) ?: null,
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
        ])->save();

        $audit->record($request, 'client_invoice.payment_confirmed', true, 'client_submitted_invoice', (string) $invoice->id,
            'Updated invoice '.$invoice->invoice_number.' from '.$previousStatus.' to '.$invoice->status.'.');

        return redirect()->route('client-invoice-review.show', $invoice)->with('success', $invoice->status === 'paid' ? 'Invoice marked as paid.' : 'Invoice marked as unpaid.');
    }
}
