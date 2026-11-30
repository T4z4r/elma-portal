<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use App\Services\AuditService;
use App\Services\ReferenceFeeBreakdownService;
use App\Support\PaymentStatus;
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
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);
        $filters = array_merge(['service' => 'ALL', 'status' => 'ALL', 'page' => 1, 'pageSize' => 50], $filters);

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

        return view('transactions.index', [
            'payments' => $payments,
            'referenceBreakdowns' => $referenceBreakdowns,
            'totalRecords' => $totalRecords,
            'filters' => $filters,
            'error' => $error,
            'previousUrl' => $previousUrl,
            'nextUrl' => $nextUrl,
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
        ]);
        $filters = array_merge(['service' => 'ALL', 'status' => 'ALL'], $filters);
        $pageSize = 200;
        $maxRows = 2000;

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
                    $payment['transactionId'] ?? '',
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
}
