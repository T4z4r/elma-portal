<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BillingController extends Controller
{
    public function index(Request $request, GatewayApiService $gateway)
    {
        $input = $request->validate([
            'clientId' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', 'date_format:Y-m'],
        ]);
        $statement = null; $error = null;
        if (!empty($input['clientId']) && !empty($input['period'])) {
            try { $statement = $gateway->billingForClient($input['clientId'], $input['period']); }
            catch (Throwable $e) { report($e); $error = 'Billing data could not be loaded. Check the client, period, and gateway configuration.'; }
        }
        return view('billing.index', [
            'statement' => $statement,
            'clientId' => $input['clientId'] ?? '',
            'period' => $input['period'] ?? now()->subMonth()->format('Y-m'),
            'error' => $error,
        ]);
    }

    public function close(Request $request, GatewayApiService $gateway, AuditService $audit)
    {
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'clientId' => ['nullable', 'string', 'max:100'],
        ]);
        abort_if($data['period'] >= now()->format('Y-m'), 422, 'Only a finished month can be closed.');
        $this->authorizeAction($request, ['super_admin', 'operations_admin']);
        $operator = $this->operatorId($request);
        $audit->record($request, 'billing.close', false, 'billing_period', $data['period'], empty($data['clientId']) ? 'Close all clients with activity.' : 'Close requested for the selected client.');
        try {
            $result = $gateway->closeBilling($data['period'], $data['clientId'] ?? null, $operator);
            $audit->record($request, 'billing.close', true, 'billing_period', $data['period'], 'Gateway accepted close request.');
            Log::notice('Gateway billing close completed', ['operator' => $operator, 'period' => $data['period'], 'clientId' => $data['clientId'] ?? null]);
            return back()->with('success', 'Billing close request completed.')->with('api_result', $result);
        } catch (Throwable $e) { report($e); $audit->record($request, 'billing.close', false, 'billing_period', $data['period'], 'Gateway close failed.'); return back()->withErrors(['gateway' => 'Billing could not be closed. Refresh the billing data and check the gateway response before retrying.']); }
    }

    public function decision(Request $request, GatewayApiService $gateway, AuditService $audit)
    {
        $data = $request->validate([
            'clientId' => ['required', 'string', 'max:100'],
            'period' => ['required', 'date_format:Y-m'],
            'decision' => ['required', 'in:APPROVE,REJECT'],
        ]);
        $this->authorizeAction($request, ['super_admin', 'operations_admin', 'finance_admin']);
        $operator = $this->operatorId($request);
        $current = null;
        try { $current = $gateway->billingForClient($data['clientId'], $data['period'], $operator); }
        catch (Throwable $e) { report($e); return back()->withErrors(['gateway' => 'The billing statement could not be refreshed. No decision was sent.']); }
        if ($data['decision'] === 'APPROVE' && ($current['billingStatus'] ?? null) !== 'CLOSED') {
            return back()->withErrors(['gateway' => 'Only a closed billing period can be approved.']);
        }
        $audit->record($request, 'billing.decision', false, 'billing_period', $data['clientId'].':'.$data['period'], 'Decision '.$data['decision'].' attempted.');
        try {
            $result = $gateway->billingDecision($data['clientId'], $data['period'], $data['decision'], $operator);
            $audit->record($request, 'billing.decision', true, 'billing_period', $data['clientId'].':'.$data['period'], 'Decision '.$data['decision'].' accepted by gateway.');
            Log::notice('Gateway billing decision submitted', ['operator' => $operator, 'clientId' => $data['clientId'], 'period' => $data['period'], 'decision' => $data['decision']]);
            return back()->with('success', 'Billing decision submitted.')->with('api_result', $result);
        } catch (Throwable $e) { report($e); $audit->record($request, 'billing.decision', false, 'billing_period', $data['clientId'].':'.$data['period'], 'Gateway decision failed.'); return back()->withErrors(['gateway' => 'The billing decision could not be completed. Refresh the statement and verify its status.']); }
    }

    private function operatorId(Request $request): string
    {
        $id = (string) $request->user()->operator_id;
        abort_if($id === '', 403, 'Your account needs a unique gateway operator ID before this financial action.');
        abort_if(strlen($id) < 1 || strlen($id) > 50, 422, 'Operator ID must be between 1 and 50 characters.');
        return $id;
    }

    private function authorizeAction(Request $request, array $roles): void
    {
        abort_unless(in_array($request->user()->role, $roles, true), 403, 'Your portal role cannot perform this billing action.');
    }
}
