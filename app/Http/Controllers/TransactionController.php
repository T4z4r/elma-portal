<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use App\Services\AuditService;
use App\Services\ReferenceFeeBreakdownService;
use App\Models\TestTransaction;
use App\Support\PaymentStatus;
use App\Support\TransactionReference;
use Illuminate\Http\Request;
use Throwable;

class TransactionController extends Controller
{
    public function index(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'clientId' => ['nullable', 'string', 'max:100'],
            'service' => ['nullable', 'in:ALL,GEPG,LUKU'],
            'status' => ['nullable', 'in:ALL,SUCCESS,FAILED,PENDING,ACCEPTED,REVERSED'],
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'transactionId' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'in:gateway,test'],
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);
        $filters = array_merge(['service' => 'ALL', 'status' => 'ALL', 'page' => 1, 'pageSize' => 50], $filters);

        if (($filters['source'] ?? 'gateway') === 'test') {
            return $this->testTransactions($filters, $feeBreakdown);
        }

        $result = [];
        $error = null;
        try { $result = $gateway->payments($filters); }
        catch (Throwable $e) { report($e); $error = 'Transactions could not be loaded. Check gateway connectivity and filter values.'; }

        $totalRecords = (int) ($result['totalRecords'] ?? 0);
        $page = (int) ($filters['page'] ?? 1);
        $pageSize = (int) ($filters['pageSize'] ?? 50);
        $lastPage = max(1, (int) ceil($totalRecords / max(1, $pageSize)));
        $page = min($page, $lastPage);
        $previousUrl = $page > 1 ? route('transactions.index', array_merge($filters, ['page' => $page - 1])) : null;
        $nextUrl = $page < $lastPage ? route('transactions.index', array_merge($filters, ['page' => $page + 1])) : null;

        $payments = $result['payments'] ?? [];
        if (!is_array($payments)) $payments = [];
        $referenceBreakdowns = $feeBreakdown->forPayments($payments);
        $statistics = ['totalAmount' => 0.0, 'nmbAmount' => 0.0, 'clientAmount' => 0.0, 'craftAmount' => 0.0, 'recordsRead' => 0, 'totalRecords' => 0, 'successfulRecords' => 0, 'matchedRecords' => 0, 'partial' => false];
        $statisticsError = null;
        if (!$error) {
            try {
                $summaryFilters = array_diff_key($filters, ['page' => true, 'pageSize' => true]);
                // The summary describes successful payment volume regardless of the table's status filter.
                $summaryFilters['status'] = 'ALL';
                $summaryPageSize = 200;
                $summaryFilters['pageSize'] = $summaryPageSize;
                $firstSummaryPage = $gateway->payments($summaryFilters + ['page' => 1]);
                $statistics['totalRecords'] = max(0, (int) ($firstSummaryPage['totalRecords'] ?? count($firstSummaryPage['payments'] ?? [])));
                $totalPages = max(1, (int) ceil($statistics['totalRecords'] / $summaryPageSize));
                $pagesToRead = min($totalPages, 50);
                for ($summaryPage = 1; $summaryPage <= $pagesToRead; $summaryPage++) {
                    $summaryResult = $summaryPage === 1 ? $firstSummaryPage : $gateway->payments(array_merge($summaryFilters, ['page' => $summaryPage]));
                    $summaryPayments = $summaryResult['payments'] ?? [];
                    if (!is_array($summaryPayments) || $summaryPayments === []) break;
                    $statistics['recordsRead'] += count($summaryPayments);
                    $summaryBreakdowns = $feeBreakdown->forPayments($summaryPayments);
                    foreach ($summaryPayments as $index => $payment) {
                        if (!PaymentStatus::isSuccessful($payment['status'] ?? '')) continue;
                        $statistics['successfulRecords']++;
                        $statistics['totalAmount'] += (float) ($payment['amount'] ?? 0);
                        $band = $summaryBreakdowns[$index] ?? null;
                        if (!is_array($band)) {
                            $statistics['unmatchedRecords']++;
                            continue;
                        }
                        $statistics['matchedRecords']++;
                        $statistics['nmbAmount'] += (float) $band['nmb_share'];
                        $statistics['clientAmount'] += (float) $band['client_share'];
                        $statistics['craftAmount'] += (float) $band['craft_share'];
                    }
                }
                $statistics['partial'] = $statistics['totalRecords'] > $statistics['recordsRead'] || $totalPages > 50;
            } catch (Throwable $e) {
                report($e);
                $statisticsError = 'Transaction statistics could not be calculated for all matching records.';
            }
        }

        return view('transactions.index', [
            'payments' => $payments,
            'referenceBreakdowns' => $referenceBreakdowns,
            'totalRecords' => $totalRecords,
            'filters' => $filters,
            'error' => $error,
            'previousUrl' => $previousUrl,
            'nextUrl' => $nextUrl,
            'statistics' => $statistics,
            'statisticsError' => $statisticsError,
        ]);
    }

    public function export(Request $request, GatewayApiService $gateway, AuditService $audit, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'clientId' => ['nullable', 'string', 'max:100'],
            'service' => ['nullable', 'in:ALL,GEPG,LUKU'],
            'status' => ['nullable', 'in:ALL,SUCCESS,FAILED,PENDING,ACCEPTED,REVERSED'],
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'transactionId' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'in:gateway,test'],
        ]);
        $filters = array_merge(['service' => 'ALL', 'status' => 'ALL'], $filters);
        $pageSize = 200;
        $maxRows = 2000;

        if (($filters['source'] ?? 'gateway') === 'test') {
            $payments = $this->testPaymentRows($filters);
            $payments = array_slice($payments, 0, $maxRows);
            $referenceBreakdowns = $feeBreakdown->forPayments($payments);
            $audit->record($request, 'transactions.export', true, 'transaction_report', null, 'Exported '.count($payments).' local test transaction rows.');
            $filename = 'test-transactions-'.now()->format('Ymd-His').'.csv';

            return response()->streamDownload(function () use ($payments, $referenceBreakdowns): void {
                $output = fopen('php://output', 'w');
                if ($output === false) return;
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, ['Transaction ID', 'Client ID', 'Service', 'Principal (TZS)', 'Gateway transaction fee (TZS)', 'Total paid (TZS)', 'Status', 'Payment date (EAT)', 'Reference band', 'Reference band fee (TZS)', 'Reference NMB share (TZS)', 'Reference client share (TZS)', 'Data source']);
                foreach ($payments as $index => $payment) {
                    $band = $referenceBreakdowns[$index] ?? null;
                    fputcsv($output, array_map(fn ($value) => $this->spreadsheetSafeCell($value), [
                        $payment['transactionId'], $payment['clientId'], $payment['service'], $payment['amount'],
                        $payment['transactionFee'], $payment['totalPaid'], PaymentStatus::label($payment['status']),
                        $payment['paymentDate'], $band['range'] ?? '', $band['fee'] ?? '',
                        $band['nmb_share'] ?? '', $band['client_share'] ?? '', 'SEEDED TEST DATA',
                    ]));
                }
                fclose($output);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }

        try {
            $firstPage = $gateway->payments($filters + ['page' => 1, 'pageSize' => $pageSize]);
            $payments = is_array($firstPage['payments'] ?? null) ? $firstPage['payments'] : [];
            $totalRecords = max(0, (int) ($firstPage['totalRecords'] ?? count($payments)));
            $pages = min((int) ceil($maxRows / $pageSize), (int) ceil($totalRecords / $pageSize));

            for ($page = 2; $page <= $pages; $page++) {
                $nextPage = $gateway->payments($filters + ['page' => $page, 'pageSize' => $pageSize]);
                $pagePayments = $nextPage['payments'] ?? [];
                if (!is_array($pagePayments) || $pagePayments === []) break;
                $payments = array_merge($payments, $pagePayments);
            }
            $payments = array_slice($payments, 0, $maxRows);
        } catch (Throwable $e) {
            report($e);
            $audit->record($request, 'transactions.export', false, 'transaction_report', null, 'Transaction report export failed.');
            return back()->withErrors(['gateway' => 'The transaction report could not be downloaded. Check the filters and gateway availability.']);
        }

        $exported = count($payments);
        $referenceBreakdowns = $feeBreakdown->forPayments($payments);
        $truncated = $totalRecords > $maxRows;
        $audit->record($request, 'transactions.export', true, 'transaction_report', null, "Exported {$exported} rows; matching records reported by gateway: {$totalRecords}; truncated: ".($truncated ? 'yes' : 'no').'.');
        $filename = 'gepg-luku-transactions-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($payments, $referenceBreakdowns): void {
            $output = fopen('php://output', 'w');
            if ($output === false) return;
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Transaction ID', 'Client ID', 'Service', 'Principal (TZS)', 'Gateway transaction fee (TZS)', 'Total paid (TZS)', 'Status', 'Payment date (EAT)', 'Reference band', 'Reference band fee (TZS)', 'Reference NMB share (TZS)', 'Reference client share (TZS)']);

            foreach ($payments as $index => $payment) {
                $breakdown = $referenceBreakdowns[$index] ?? null;
                $row = [
                    TransactionReference::display($payment['transactionId'] ?? null, (string) ($payment['service'] ?? '')),
                    $payment['clientId'] ?? '',
                    $payment['service'] ?? '',
                    $payment['amount'] ?? '',
                    $payment['transactionFee'] ?? '',
                    $payment['totalPaid'] ?? '',
                    PaymentStatus::label($payment['status'] ?? ''),
                    $payment['paymentDate'] ?? '',
                    $breakdown['range'] ?? '',
                    $breakdown['fee'] ?? '',
                    $breakdown['nmb_share'] ?? '',
                    $breakdown['client_share'] ?? '',
                ];
                fputcsv($output, array_map(fn ($value) => $this->spreadsheetSafeCell($value), $row));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function spreadsheetSafeCell(mixed $value): string
    {
        $cell = is_scalar($value) ? (string) $value : '';
        if (is_numeric($cell)) return $cell;
        if (preg_match('/^[\s\x00-\x1F]*[=+@-]/u', $cell)) {
            return "'".$cell;
        }
        return $cell;
    }

    private function testTransactions(array $filters, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $allPayments = $this->testPaymentRows($filters);
        $totalRecords = count($allPayments);
        $pageSize = (int) ($filters['pageSize'] ?? 50);
        $lastPage = max(1, (int) ceil($totalRecords / $pageSize));
        $page = min((int) ($filters['page'] ?? 1), $lastPage);
        $payments = array_slice($allPayments, ($page - 1) * $pageSize, $pageSize);
        $referenceBreakdowns = $feeBreakdown->forPayments($payments);
        $statistics = ['totalAmount' => 0.0, 'nmbAmount' => 0.0, 'clientAmount' => 0.0, 'craftAmount' => 0.0, 'recordsRead' => $totalRecords, 'totalRecords' => $totalRecords, 'successfulRecords' => 0, 'matchedRecords' => 0, 'partial' => false];
        $allBreakdowns = $feeBreakdown->forPayments($allPayments);
        foreach ($allPayments as $index => $payment) {
            if (!PaymentStatus::isSuccessful($payment['status'])) continue;
            $statistics['successfulRecords']++;
            $statistics['totalAmount'] += (float) $payment['amount'];
            $band = $allBreakdowns[$index] ?? null;
            if (!is_array($band)) continue;
            $statistics['matchedRecords']++;
            $statistics['nmbAmount'] += (float) $band['nmb_share'];
            $statistics['clientAmount'] += (float) $band['client_share'];
            $statistics['craftAmount'] += (float) $band['craft_share'];
        }

        return view('transactions.index', [
            'payments' => $payments,
            'referenceBreakdowns' => $referenceBreakdowns,
            'totalRecords' => $totalRecords,
            'filters' => $filters,
            'error' => null,
            'previousUrl' => $page > 1 ? route('transactions.index', array_merge($filters, ['page' => $page - 1])) : null,
            'nextUrl' => $page < $lastPage ? route('transactions.index', array_merge($filters, ['page' => $page + 1])) : null,
            'statistics' => $statistics,
            'statisticsError' => null,
        ]);
    }

    private function testPaymentRows(array $filters): array
    {
        $query = TestTransaction::query();
        if (($filters['clientId'] ?? '') !== '') $query->where('client_id', 'like', '%'.$filters['clientId'].'%');
        if (($filters['service'] ?? 'ALL') !== 'ALL') $query->where('service', $filters['service']);
        if (($filters['status'] ?? 'ALL') !== 'ALL') $query->where('status', $filters['status']);
        if (($filters['fromDate'] ?? '') !== '') $query->whereDate('payment_date', '>=', $filters['fromDate']);
        if (($filters['toDate'] ?? '') !== '') $query->whereDate('payment_date', '<=', $filters['toDate']);
        if (($filters['transactionId'] ?? '') !== '') $query->where('transaction_id', 'like', '%'.$filters['transactionId'].'%');

        return $query->orderByDesc('payment_date')->get()->map(fn (TestTransaction $transaction): array => [
            'transactionId' => $transaction->transaction_id,
            'clientId' => $transaction->client_id,
            'service' => $transaction->service,
            'amount' => (float) $transaction->amount,
            'transactionFee' => (float) $transaction->transaction_fee,
            'totalPaid' => (float) $transaction->total_paid,
            'status' => $transaction->status,
            'paymentDate' => $transaction->payment_date?->toIso8601String(),
            'testData' => true,
        ])->all();
    }
}
