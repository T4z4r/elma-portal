<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use App\Services\AuditService;
use App\Services\ReferenceFeeBreakdownService;
use App\Models\BillingRun;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class BillingController extends Controller
{
    public function create(Request $request)
    {
        $input = $request->validate([
            'clientId' => ['nullable', 'string', 'max:100'],
            'periodType' => ['nullable', 'in:daily,weekly,monthly,quarterly,annually'],
            'period' => ['nullable', 'string', 'max:10'],
        ]);

        return view('billing.create', [
            'clientId' => $input['clientId'] ?? '',
            'periodType' => $input['periodType'] ?? 'monthly',
            'period' => $input['period'] ?? now()->format('Y-m'),
        ]);
    }

    public function createRun(Request $request, GatewayApiService $gateway)
    {
        $data = $request->validate([
            'clientId' => ['required', 'string', 'max:100'],
            'periodType' => ['required', 'in:daily,weekly,monthly,quarterly,annually'],
            'period' => ['required', 'string', 'max:10'],
        ]);

        try {
            [$rangeStart, $rangeEnd, $periodLabel] = $this->periodRange($data['periodType'], $data['period']);
            $toDate = $rangeEnd->min(now())->toDateString();
            $statement = null;

            if ($data['periodType'] === 'monthly') {
                $statement = $gateway->billingForClient($data['clientId'], $data['period']);
            }

            $paymentsResult = $gateway->payments([
                'clientId' => $data['clientId'],
                'service' => 'ALL',
                'status' => 'SUCCESS',
                'fromDate' => $rangeStart->toDateString(),
                'toDate' => $toDate,
                'page' => 1,
                'pageSize' => 200,
            ]);
            $transactionCount = max(0, (int) ($paymentsResult['totalRecords'] ?? count($paymentsResult['payments'] ?? [])));

            if ($data['periodType'] !== 'monthly') {
                $statement = [
                    'period' => $periodLabel,
                    'successfulTransactions' => $transactionCount,
                    'totalTransactionFees' => null,
                    'clientCommission' => null,
                    'adjustments' => null,
                    'taxAmount' => null,
                    'netPayable' => null,
                    'billingStatus' => 'TRANSACTION SUMMARY',
                    'paymentStatus' => '—',
                    'summaryNote' => 'Non-monthly billing runs summarize successful transactions. Commission and payable breakdowns are available for monthly statements only.',
                ];
            }

            $periodKey = $data['period'];
            BillingRun::query()->updateOrCreate(
                ['client_id' => $data['clientId'], 'period_type' => $data['periodType'], 'period_key' => $periodKey],
                [
                    'period_label' => $periodLabel,
                    'statement' => $statement,
                    'transaction_count' => $transactionCount,
                    'created_by' => $request->user()->id,
                ]
            );

            return redirect()->route('billing.index', [
                'clientId' => $data['clientId'],
                'periodType' => $data['periodType'],
                'period' => $data['period'],
                'step' => 2,
            ])->with('success', 'Billing run created and saved to billing history.');
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['period' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors(['gateway' => 'The billing run could not be created. Check the client, selected period, and gateway configuration.']);
        }
    }

    public function index(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $input = $request->validate([
            'clientId' => ['nullable', 'string', 'max:100'],
            'periodType' => ['nullable', 'in:daily,weekly,monthly,quarterly,annually'],
            'period' => ['nullable', 'string', 'max:10'],
            'transactionPage' => ['nullable', 'integer', 'min:1'],
            'step' => ['nullable', 'integer', 'between:1,4'],
        ]);
        $statement = null; $error = null; $transactionsError = null;
        $transactions = []; $transactionBreakdowns = []; $transactionTotal = 0; $billableTransactionCount = 0;
        $previousTransactionsUrl = null; $nextTransactionsUrl = null;
        $clientId = trim((string) ($input['clientId'] ?? ''));
        $periodType = $input['periodType'] ?? 'monthly';
        $period = $input['period'] ?? now()->format('Y-m');
        try {
            [$rangeStart, $rangeEnd, $periodLabel] = $this->periodRange($periodType, $period);
        } catch (\InvalidArgumentException $exception) {
            abort(422, $exception->getMessage());
        }
        $step = !empty($input['clientId']) && !empty($input['period']) ? (int) ($input['step'] ?? 2) : 1;
        $workflowError = null;
        $billingHistory = BillingRun::query()->latest('updated_at')->paginate(15)->withQueryString();
        $hasPayableActivity = false;
        $canCloseNow = false;
        $canProceedToClose = false;
        $canProceedToDecision = false;
        if (!empty($input['clientId']) && !empty($input['period']) && $step > 1) {
            if ($periodType === 'monthly') {
                try { $statement = $gateway->billingForClient($input['clientId'], $period); }
                catch (Throwable $e) { report($e); $error = 'Billing data could not be loaded. Check the client, period, and gateway configuration.'; }
            } else {
                $statement = [
                    'period' => $periodLabel,
                    'successfulTransactions' => 0,
                    'totalTransactionFees' => 0,
                    'clientCommission' => null,
                    'adjustments' => null,
                    'taxAmount' => null,
                    'netPayable' => null,
                    'billingStatus' => 'TRANSACTION SUMMARY',
                    'paymentStatus' => '—',
                    'summaryNote' => 'Gateway commission and payable breakdowns are available for monthly statements only.',
                ];
            }

            try {
                $fromDate = $rangeStart->toDateString();
                $toDate = $rangeEnd->min(now())->toDateString();
                $page = max(1, (int) ($input['transactionPage'] ?? 1));
                $pageSize = 20;
                $filters = ['clientId' => $clientId, 'service' => 'ALL', 'status' => 'SUCCESS', 'fromDate' => $fromDate, 'toDate' => $toDate, 'pageSize' => $pageSize];
                $result = $gateway->payments($filters + ['page' => $page]);
                $transactionTotal = max(0, (int) ($result['totalRecords'] ?? count($result['payments'] ?? [])));
                $lastPage = max(1, (int) ceil($transactionTotal / $pageSize));
                if ($page > $lastPage) {
                    $page = $lastPage;
                    $result = $gateway->payments($filters + ['page' => $page]);
                }
                $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
                if ($periodType !== 'monthly' && is_array($statement)) {
                    $statement['period'] = $periodLabel;
                    $statement['successfulTransactions'] = $transactionTotal;
                    $statement['clientCommission'] = null;
                    $statement['adjustments'] = null;
                    $statement['taxAmount'] = null;
                    $statement['netPayable'] = null;
                    $statement['billingStatus'] = 'TRANSACTION SUMMARY';
                    $statement['summaryNote'] = 'Commission and payable breakdowns are available for monthly statements only.';
                }
                $transactions = array_values(array_filter($payments, fn (array $payment): bool => (float) ($payment['transactionFee'] ?? 0) > 0));
                $billableTransactionCount = count($transactions);
                $transactionBreakdowns = $feeBreakdown->forPayments($transactions);
                $previousTransactionsUrl = $page > 1 ? route('billing.index', ['clientId' => $clientId, 'periodType' => $periodType, 'period' => $period, 'transactionPage' => $page - 1]) . '#billing-transactions' : null;
                $nextTransactionsUrl = $page < $lastPage ? route('billing.index', ['clientId' => $clientId, 'periodType' => $periodType, 'period' => $period, 'transactionPage' => $page + 1]) . '#billing-transactions' : null;
            } catch (Throwable $e) { report($e); $transactionsError = 'Billable transactions could not be loaded for this client and period.'; }

            if (is_array($statement)) {
                $billingStatus = strtoupper((string) ($statement['billingStatus'] ?? ''));
                $hasSuccessfulTransactions = (int) ($statement['successfulTransactions'] ?? 0) > 0;
                $hasPositivePayable = (float) ($statement['netPayable'] ?? 0) > 0;
                $hasPayableActivity = $periodType === 'monthly' && $hasSuccessfulTransactions && $hasPositivePayable;
                $periodFinished = $rangeEnd->lt(now()->startOfDay()) && $periodType === 'monthly';
                $statementClosed = $billingStatus === 'CLOSED';
                $canCloseNow = $hasPayableActivity && $periodFinished && $billingStatus === 'OPEN';
                $canProceedToClose = $hasPayableActivity && ($statementClosed || $canCloseNow);
                $canProceedToDecision = $hasPayableActivity && $statementClosed;

                if ($step >= 3 && !$canProceedToClose) {
                    $step = 2;
                    $workflowError = !$hasPayableActivity
                        ? 'This statement has no successful transactions with a positive payable amount, so billing actions are unavailable.'
                        : (!$periodFinished && !$statementClosed
                            ? 'The selected billing period must be finished before it can be closed.'
                            : 'This statement is not eligible to proceed to billing actions.');
                } elseif ($step === 4 && !$canProceedToDecision) {
                    $step = $canProceedToClose ? 3 : 2;
                    $workflowError = !$hasPayableActivity
                        ? 'This statement has no successful transactions with a positive payable amount, so a decision cannot be submitted.'
                        : 'Close the billing period before approving or rejecting the statement.';
                }
            }
        }
        return view('billing.index', [
            'statement' => $statement,
            'clientId' => $clientId,
            'period' => $period,
            'periodType' => $periodType,
            'periodLabel' => $periodLabel,
            'step' => $step,
            'workflowError' => $workflowError,
            'billingHistory' => $billingHistory,
            'hasPayableActivity' => $hasPayableActivity,
            'canCloseNow' => $canCloseNow,
            'canProceedToClose' => $canProceedToClose,
            'canProceedToDecision' => $canProceedToDecision,
            'error' => $error,
            'transactions' => $transactions,
            'transactionBreakdowns' => $transactionBreakdowns,
            'transactionTotal' => $transactionTotal,
            'billableTransactionCount' => $billableTransactionCount,
            'transactionsError' => $transactionsError,
            'previousTransactionsUrl' => $previousTransactionsUrl,
            'nextTransactionsUrl' => $nextTransactionsUrl,
        ]);
    }

    public function close(Request $request, GatewayApiService $gateway, AuditService $audit)
    {
        abort_unless($request->user()->can('billing.close') || $request->user()->is_admin && in_array($request->user()->role, ['super_admin', 'operations_admin'], true), 403, 'Your account cannot close billing periods.');
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'clientId' => ['nullable', 'string', 'max:100'],
        ]);
        abort_if($data['period'] >= now()->format('Y-m'), 422, 'Only a finished month can be closed.');
        $operator = $this->operatorId($request);
        if (!empty($data['clientId'])) {
            try { $current = $gateway->billingForClient($data['clientId'], $data['period'], $operator); }
            catch (Throwable $e) { report($e); return back()->withErrors(['gateway' => 'The billing statement could not be refreshed. No close request was sent.']); }
            if (strtoupper((string)($current['billingStatus'] ?? '')) !== 'OPEN') {
                return back()->withErrors(['gateway' => 'Only an open billing statement can be closed.']);
            }
            if ((int)($current['successfulTransactions'] ?? 0) < 1 || (float)($current['netPayable'] ?? 0) <= 0) {
                return back()->withErrors(['gateway' => 'This statement has no successful transactions with a positive payable amount and is not eligible to close.']);
            }
        }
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
        abort_unless($request->user()->can('billing.decide') || $request->user()->is_admin && in_array($request->user()->role, ['super_admin', 'operations_admin', 'finance_admin'], true), 403, 'Your account cannot make billing decisions.');
        $data = $request->validate([
            'clientId' => ['required', 'string', 'max:100'],
            'period' => ['required', 'date_format:Y-m'],
            'decision' => ['required', 'in:APPROVE,REJECT'],
        ]);
        $operator = $this->operatorId($request);
        $current = null;
        try { $current = $gateway->billingForClient($data['clientId'], $data['period'], $operator); }
        catch (Throwable $e) { report($e); return back()->withErrors(['gateway' => 'The billing statement could not be refreshed. No decision was sent.']); }
        if (strtoupper((string)($current['billingStatus'] ?? '')) !== 'CLOSED') {
            return back()->withErrors(['gateway' => 'Only a closed billing statement can be approved or rejected.']);
        }
        if ((int)($current['successfulTransactions'] ?? 0) < 1 || (float)($current['netPayable'] ?? 0) <= 0) {
            return back()->withErrors(['gateway' => 'This statement has no successful transactions with a positive payable amount and is not eligible for a decision.']);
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

    private function periodRange(string $type, string $value): array
    {
        try {
            $start = match ($type) {
                'daily' => CarbonImmutable::createFromFormat('!Y-m-d', $value),
                'weekly' => CarbonImmutable::createFromFormat('!o-\\WW', $value)->startOfWeek(),
                'monthly' => CarbonImmutable::createFromFormat('!Y-m', $value),
                'quarterly' => $this->quarterStart($value),
                'annually' => CarbonImmutable::createFromFormat('!Y', $value),
                default => throw new \InvalidArgumentException('Choose a supported billing period.'),
            };
        } catch (\Throwable) {
            throw new \InvalidArgumentException('Enter a valid date for the selected billing period.');
        }

        if (!$start || $start->isFuture()) {
            throw new \InvalidArgumentException('Statements are available only through today.');
        }

        $end = match ($type) {
            'daily' => $start,
            'weekly' => $start->endOfWeek(),
            'monthly' => $start->endOfMonth(),
            'quarterly' => $start->addMonths(2)->endOfMonth(),
            'annually' => $start->endOfYear(),
        };
        if ($end->gt(CarbonImmutable::now())) $end = CarbonImmutable::now();

        return [$start, $end, $this->periodLabel($type, $start, $end)];
    }

    private function quarterStart(string $value): CarbonImmutable
    {
        if (!preg_match('/^(\\d{4})-Q([1-4])$/', $value, $matches)) {
            throw new \InvalidArgumentException('Enter a valid quarter, such as 2026-Q1.');
        }

        return CarbonImmutable::create((int) $matches[1], (((int) $matches[2] - 1) * 3) + 1, 1)->startOfDay();
    }

    private function periodLabel(string $type, CarbonImmutable $start, CarbonImmutable $end): string
    {
        return match ($type) {
            'daily' => $start->format('d M Y'),
            'weekly' => $start->format('d M Y').' – '.$end->format('d M Y'),
            'monthly' => $start->format('F Y'),
            'quarterly' => 'Q'.$start->quarter.' '.$start->year,
            'annually' => $start->format('Y'),
        };
    }

}
