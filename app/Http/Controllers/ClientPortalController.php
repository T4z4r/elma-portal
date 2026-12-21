<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use App\Services\ReferenceFeeBreakdownService;
use App\Support\PaymentStatus;
use App\Models\InvoiceBrandingSetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Dompdf\Dompdf;
use Dompdf\Options;
use Throwable;

class ClientPortalController extends Controller
{
    public function dashboard(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $clientId = $request->user('client')->client_id;
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $payments = [];
        $totalRecords = 0;
        $error = null;

        try {
            $result = $gateway->payments([
                'clientId' => $clientId,
                'fromDate' => $from,
                'toDate' => $to,
                'page' => 1,
                'pageSize' => 10,
            ]);
            $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $totalRecords = max(0, (int) ($result['totalRecords'] ?? count($payments)));
        } catch (Throwable $exception) {
            report($exception);
            $error = 'Your recent transactions could not be loaded. Please try again later or contact your client administrator.';
        }

        $successful = collect($payments)->filter(fn ($payment) => PaymentStatus::isSuccessful($payment['status'] ?? ''));
        $summary = [
            'transactions' => $totalRecords,
            'successful' => $successful->count(),
            'amount' => (float) $successful->sum(fn ($payment) => (float) ($payment['amount'] ?? 0)),
            'fees' => (float) $successful->sum(fn ($payment) => (float) ($payment['transactionFee'] ?? 0)),
        ];
        $breakdowns = $feeBreakdown->forPayments($payments);

        return view('client.dashboard', compact('payments', 'breakdowns', 'summary', 'error', 'from', 'to'));
    }

    public function transactions(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'service' => ['nullable', 'in:ALL,GEPG,LUKU'],
            'status' => ['nullable', 'in:ALL,SUCCESS,FAILED,PENDING,ACCEPTED,REVERSED'],
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $clientUser = $request->user('client');
        $filters = array_merge(['service' => 'ALL', 'status' => 'ALL', 'page' => 1, 'pageSize' => 50], $filters, ['clientId' => $clientUser->client_id]);
        $payments = [];
        $totalRecords = 0;
        $error = null;
        $previousUrl = $nextUrl = null;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $lastPage = 1;

        try {
            $gatewayFilters = $filters;
            $result = $gateway->payments($gatewayFilters);
            $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $totalRecords = max(0, (int) ($result['totalRecords'] ?? count($payments)));
            $lastPage = max(1, (int) ceil($totalRecords / $filters['pageSize']));
            $page = min($page, $lastPage);
            $filters['page'] = $page;
            if ($page !== (int) ($request->input('page', 1))) {
                $gatewayFilters['page'] = $page;
                $result = $gateway->payments($gatewayFilters);
                $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            }
            $previousUrl = $page > 1 ? route('client.transactions', array_merge($filters, ['page' => $page - 1])) : null;
            $nextUrl = $page < $lastPage ? route('client.transactions', array_merge($filters, ['page' => $page + 1])) : null;
        } catch (Throwable $exception) {
            report($exception);
            $error = 'Your transactions could not be loaded. Please try again later or contact your client administrator.';
            $page = 1;
            $lastPage = 1;
        }

        $breakdowns = $feeBreakdown->forPayments($payments);
        $successfulPayments = collect($payments)->filter(fn ($payment) => PaymentStatus::isSuccessful($payment['status'] ?? ''));
        $stats = [
            'successful' => $successfulPayments->count(),
            'successful_amount' => (float) $successfulPayments->sum(fn ($payment) => (float) ($payment['amount'] ?? 0)),
            'transaction_fees' => (float) $successfulPayments->sum(fn ($payment) => (float) ($payment['transactionFee'] ?? 0)),
        ];
        $paginationPages = range(max(1, $page - 2), min($lastPage, $page + 2));
        return view('client.transactions', compact('payments', 'breakdowns', 'filters', 'totalRecords', 'error', 'previousUrl', 'nextUrl', 'page', 'lastPage', 'paginationPages', 'stats'));
    }

    public function downloadTransactionsPdf(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'service' => ['nullable', 'in:ALL,GEPG,LUKU'],
            'status' => ['nullable', 'in:ALL,SUCCESS,FAILED,PENDING,ACCEPTED,REVERSED'],
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
        ]);
        $clientUser = $request->user('client');
        $query = array_merge(['service' => 'ALL', 'status' => 'ALL'], $filters, ['clientId' => $clientUser->client_id, 'pageSize' => 200]);
        $payments = [];
        $totalRecords = 0;
        $limit = 10000;

        $result = $gateway->payments($query + ['page' => 1]);
        $totalRecords = max(0, (int) ($result['totalRecords'] ?? count($result['payments'] ?? [])));
        $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
        $lastPage = min((int) ceil($totalRecords / 200), (int) ceil($limit / 200));
        for ($page = 2; $page <= $lastPage && count($payments) < $limit; $page++) {
            $pageResult = $gateway->payments($query + ['page' => $page]);
            $batch = is_array($pageResult['payments'] ?? null) ? $pageResult['payments'] : [];
            if ($batch === []) break;
            $payments = array_merge($payments, $batch);
        }
        $payments = array_slice($payments, 0, $limit);
        $partial = $totalRecords > count($payments);
        $breakdowns = $feeBreakdown->forPayments($payments);
        $branding = InvoiceBrandingSetting::query()->first();
        $logoDataUri = null;
        if ($branding?->logo_path && Storage::disk('public')->exists($branding->logo_path)) {
            $mime = Storage::disk('public')->mimeType($branding->logo_path);
            if (in_array($mime, ['image/png', 'image/jpeg'], true)) {
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($branding->logo_path));
            }
        }
        $primaryColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding?->primary_color ?? '')) ? $branding->primary_color : '#175b8c';
        $accentColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding?->accent_color ?? '')) ? $branding->accent_color : '#e89125';

        $html = view('client.transactions-pdf', compact('payments', 'breakdowns', 'totalRecords', 'partial', 'filters', 'clientUser', 'branding', 'logoDataUri', 'primaryColor', 'accentColor'))->render();
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $filename = 'elma-transactions-'.preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $clientUser->client_id).'-'.now()->format('Ymd').'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function billing(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $data = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'transactionPage' => ['nullable', 'integer', 'min:1'],
        ]);
        $period = $data['period'] ?? now()->format('Y-m');
        $clientId = (string) $request->user('client')->client_id;
        $statement = null;
        $error = null;
        $transactions = [];
        $breakdowns = [];
        $successfulTransactionTotal = 0;
        $billableTransactionCount = 0;
        $transactionsError = null;
        $previousTransactionsUrl = $nextTransactionsUrl = null;
        $page = max(1, (int) ($data['transactionPage'] ?? 1));
        $lastPage = 1;
        $start = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();
        $end = $start->endOfMonth()->min(CarbonImmutable::now());

        try {
            $statement = $gateway->billingForClient($clientId, $period);
        } catch (Throwable $exception) {
            report($exception);
            $error = 'Your billing statement could not be loaded. Please try again later or contact your client administrator.';
        }

        try {
            $filters = [
                'clientId' => $clientId,
                'service' => 'ALL',
                'status' => 'SUCCESS',
                'fromDate' => $start->toDateString(),
                'toDate' => $end->toDateString(),
                'pageSize' => 25,
            ];
            $result = $gateway->payments($filters + ['page' => $page]);
            $successfulTransactionTotal = max(0, (int) ($result['totalRecords'] ?? count($result['payments'] ?? [])));
            $lastPage = max(1, (int) ceil($successfulTransactionTotal / 25));
            if ($page > $lastPage) {
                $page = $lastPage;
                $result = $gateway->payments($filters + ['page' => $page]);
            }
            $payments = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $transactions = array_values(array_filter($payments, fn (array $payment): bool => (float) ($payment['transactionFee'] ?? 0) > 0));
            $billableTransactionCount = count($transactions);
            $breakdowns = $feeBreakdown->forPayments($transactions);
            $baseQuery = ['period' => $period];
            $previousTransactionsUrl = $page > 1 ? route('client.billing', $baseQuery + ['transactionPage' => $page - 1]).'#billable-transactions' : null;
            $nextTransactionsUrl = $page < $lastPage ? route('client.billing', $baseQuery + ['transactionPage' => $page + 1]).'#billable-transactions' : null;
        } catch (Throwable $exception) {
            report($exception);
            $transactionsError = 'Billable transactions could not be loaded for this period.';
        }

        $statementDistribution = is_array($statement['distribution'] ?? null) ? $statement['distribution'] : [];
        $craftFeeReceived = $this->numericValue($statement, ['craftShare', 'craft_share', 'craftFeeReceived', 'craft_fee_received', 'craftReceived'])
            ?? $this->numericValue($statementDistribution, ['craftShare', 'craft_share', 'craftSiliconShare', 'craft_silicon_share', 'craft']);
        if ($craftFeeReceived === null) {
            $craftSettlement = $this->numericValue($statement, ['craftSettlement', 'craft_settlement'])
                ?? $this->numericValue($statementDistribution, ['craftSettlement', 'craft_settlement']);
            $clientShare = $this->numericValue($statement, ['clientShare', 'client_share', 'clientCommission', 'client_commission'])
                ?? $this->numericValue($statementDistribution, ['clientShare', 'client_share']);
            if ($craftSettlement !== null && $clientShare !== null) $craftFeeReceived = max(0, $craftSettlement - $clientShare);
        }
        $clientFeeReceived = $this->numericValue($statement, ['clientCommission', 'client_commission', 'clientShare', 'client_share', 'clientFeeReceived', 'client_fee_received'])
            ?? $this->numericValue($statementDistribution, ['clientShare', 'client_share']);
        $craftSettlement = $this->numericValue($statement, ['craftSettlement', 'craft_settlement'])
            ?? $this->numericValue($statementDistribution, ['craftSettlement', 'craft_settlement']);
        if ($craftSettlement === null && $craftFeeReceived !== null && $clientFeeReceived !== null) {
            $craftSettlement = $craftFeeReceived + $clientFeeReceived;
        }
        $billingBreakdown = [
            'successfulTransactions' => $statement['successfulTransactions'] ?? null,
            'transactionCharges' => $statement['totalTransactionFees'] ?? null,
            'craftSettlement' => $craftSettlement,
            'craftFeeReceived' => $craftFeeReceived,
            'clientFeeReceived' => $clientFeeReceived,
            'adjustments' => $statement['adjustments'] ?? null,
            'taxAmount' => $statement['taxAmount'] ?? null,
            'netPayable' => $statement['netPayable'] ?? null,
            'taxStatus' => $statement['taxStatus'] ?? null,
            'billingStatus' => $statement['billingStatus'] ?? null,
            'paymentStatus' => $statement['paymentStatus'] ?? null,
        ];

        return view('client.billing', compact(
            'statement', 'billingBreakdown', 'period', 'error', 'transactions',
            'breakdowns', 'successfulTransactionTotal', 'billableTransactionCount', 'transactionsError',
            'previousTransactionsUrl', 'nextTransactionsUrl', 'page', 'lastPage'
        ));
    }

    private function numericValue(array|null $data, array $keys): ?float
    {
        if (!is_array($data)) return null;
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) return (float) $data[$key];
        }
        return null;
    }
}
