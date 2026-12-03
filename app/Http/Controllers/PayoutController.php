<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use App\Services\AuditService;
use App\Services\ClientPortfolioReportService;
use App\Services\ReferenceFeeBreakdownService;
use App\Models\PayoutBatchReference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PayoutController extends Controller
{
    public function index(Request $request, GatewayApiService $gateway, ClientPortfolioReportService $portfolio, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'batchId' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', 'date_format:Y-m'],
            'check' => ['nullable', 'boolean'],
        ]);
        $batchId = $filters['batchId'] ?? '';
        $period = $filters['period'] ?? now()->subMonth()->format('Y-m');
        $batch = null; $error = null;
        if ($batchId) {
            $request->validate(['batchId' => ['required', 'string', 'max:100']]);
            try { $batch = $gateway->payout($batchId); }
            catch (Throwable $e) { report($e); $error = 'Payout batch could not be loaded. Check the batch ID and gateway configuration.'; }
            if ($batch) {
                PayoutBatchReference::where('batch_id', $batchId)->update(['last_status' => $batch['status'] ?? data_get($batch, 'batch.status'), 'last_refreshed_at' => now()]);
            }
        }
        $eligibleClients = [];
        $eligibilityError = null;
        $eligibilityChecked = $request->boolean('check');
        $statementErrors = 0;
        $scannedClients = 0;
        $partial = false;
        if ($eligibilityChecked) {
            try {
                $activity = $portfolio->forPeriod($period, $gateway, $feeBreakdown);
                $partial = (bool) $activity['partial'];
                $clientRows = $activity['clients'];
                $clientIds = array_column($clientRows, 'clientId');
                $scannedClients = count($clientIds);
                $statements = $clientIds !== [] ? $gateway->billingForClients($clientIds, $period) : [];
                foreach ($clientRows as $client) {
                    $statement = $statements[$client['clientId']] ?? null;
                    if (!is_array($statement) || isset($statement['_error'])) {
                        $statementErrors++;
                        continue;
                    }
                    $billingStatus = strtoupper((string) ($statement['billingStatus'] ?? ''));
                    $paymentStatus = strtoupper((string) ($statement['paymentStatus'] ?? ''));
                    $netPayable = (float) ($statement['netPayable'] ?? 0);
                    if ($billingStatus !== 'APPROVED' || $netPayable <= 0 || in_array($paymentStatus, ['PAID', 'IN_PAYOUT', 'BANK_CONFIRMED', 'NOT_PAYABLE'], true)) {
                        continue;
                    }
                    $eligibleClients[] = [
                        'clientId' => $client['clientId'],
                        'successfulTransactions' => $statement['successfulTransactions'] ?? $client['billingEligibleTransactions'] ?? 0,
                        'clientCommission' => $statement['clientCommission'] ?? 0,
                        'netPayable' => $netPayable,
                        'billingStatus' => $billingStatus,
                        'paymentStatus' => $paymentStatus !== '' ? $paymentStatus : 'PENDING',
                    ];
                }
            } catch (Throwable $e) {
                report($e);
                $eligibilityError = 'Eligible clients could not be loaded. Check gateway connectivity and try again.';
            }
        }
        $knownBatches = PayoutBatchReference::latest()->limit(50)->get();
        return view('payouts.index', compact('batchId', 'batch', 'error', 'knownBatches', 'period', 'eligibleClients', 'eligibilityError', 'eligibilityChecked', 'statementErrors', 'scannedClients', 'partial'));
    }

    public function create(Request $request, GatewayApiService $gateway, AuditService $audit)
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);
        $request->validate(['confirmation' => ['accepted']]);
        $this->authorizeFinance($request);
        $operator = $this->operatorId($request);
        $audit->record($request, 'payout.create', false, 'billing_period', $data['period'], 'Payout batch creation attempted.');
        try {
            $result = $gateway->createPayout($data['period'], $operator);
            $batchId = (string) ($result['batchId'] ?? data_get($result, 'batch.batchId', ''));
            $correlationId = (string) ($result['correlationId'] ?? data_get($result, 'correlationId', ''));
            if ($batchId !== '') {
                PayoutBatchReference::updateOrCreate(['batch_id' => $batchId], ['period' => $data['period'], 'created_by' => $request->user()->id, 'last_status' => $result['status'] ?? data_get($result, 'batch.status'), 'correlation_id' => $correlationId ?: null]);
            }
            $audit->record($request, 'payout.create', true, 'payout_batch', $batchId ?: $data['period'], 'Gateway returned a payout creation response.', $correlationId ?: null);
            Log::notice('Gateway payout batch creation completed', ['operator' => $operator, 'period' => $data['period'], 'batch_id' => $batchId ?: null]);
            return redirect()->route('payouts.index', ['batchId' => $batchId ?: null])
                ->with('success', 'Payout batch request submitted. Review the returned batch status.');
        } catch (Throwable $e) { report($e); $audit->record($request, 'payout.create', false, 'billing_period', $data['period'], 'Payout creation failed or its outcome is unknown. Do not resubmit until verified.'); return back()->withErrors(['gateway' => 'Payout creation did not return a confirmed result. Its status may be unknown; check gateway state before retrying.']); }
    }

    public function refresh(Request $request, string $batchId, GatewayApiService $gateway, AuditService $audit)
    {
        $this->authorizeFinance($request);
        $request->validate(['batchId' => ['nullable', 'string', 'max:100']]);
        $operator = $this->operatorId($request);
        try {
            $result = $gateway->refreshPayout($batchId, $operator);
            PayoutBatchReference::where('batch_id', $batchId)->update(['last_status' => $result['status'] ?? data_get($result, 'batch.status'), 'last_refreshed_at' => now()]);
            $audit->record($request, 'payout.refresh', true, 'payout_batch', $batchId, 'Payout batch refreshed.');
            Log::notice('Gateway payout refreshed', ['operator' => $operator, 'batchId' => $batchId]);
            return back()->with('success', 'Payout status refresh completed.')->with('api_result', $result);
        } catch (Throwable $e) { report($e); $audit->record($request, 'payout.refresh', false, 'payout_batch', $batchId, 'Payout refresh failed.'); return back()->withErrors(['gateway' => 'Payout status could not be refreshed.']); }
    }

    public function reconcile(Request $request, string $batchId, GatewayApiService $gateway, AuditService $audit)
    {
        $this->authorizeFinance($request);
        abort_unless(PayoutBatchReference::where('batch_id', $batchId)->exists(), 404, 'This portal has no local reference for that payout batch.');
        $request->validate(['settlement_checked' => ['accepted'], 'evidence_reference' => ['required', 'string', 'max:150']]);
        $operator = $this->operatorId($request);
        $audit->record($request, 'payout.reconcile', false, 'payout_batch', $batchId, 'Settlement debit evidence: '.$request->string('evidence_reference')->toString());
        try {
            $result = $gateway->reconcilePayout($batchId, $operator);
            $audit->record($request, 'payout.reconcile', true, 'payout_batch', $batchId, 'Reconciliation submitted after independent settlement debit verification; evidence '.$request->string('evidence_reference')->toString());
            Log::warning('Gateway payout reconciliation requested after operator confirmation', ['operator' => $operator, 'batchId' => $batchId]);
            return back()->with('success', 'Reconciliation request completed.')->with('api_result', $result);
        } catch (Throwable $e) { report($e); $audit->record($request, 'payout.reconcile', false, 'payout_batch', $batchId, 'Gateway reconciliation failed.'); return back()->withErrors(['gateway' => 'Payout reconciliation could not be completed. Verify the batch state before retrying.']); }
    }

    private function operatorId(Request $request): string
    {
        $id = (string) $request->user()->operator_id;
        abort_if($id === '', 403, 'Your account needs a unique gateway operator ID before this financial action.');
        abort_if(strlen($id) < 1 || strlen($id) > 50, 422, 'Operator ID must be between 1 and 50 characters.');
        return $id;
    }

    private function authorizeFinance(Request $request): void
    {
        abort_unless($request->user()->can('payouts.manage') || $request->user()->is_admin && in_array($request->user()->role, ['super_admin', 'finance_admin'], true), 403, 'Your account cannot manage payouts.');
    }
}
