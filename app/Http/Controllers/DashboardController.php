<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use App\Services\ReferenceFeeBreakdownService;
use App\Support\PaymentStatus;
use Illuminate\Http\Request;
use Throwable;

class DashboardController extends Controller
{
    public function index(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'service' => ['nullable', 'in:ALL,GEPG,LUKU'],
        ]);
        $from = $filters['fromDate'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['toDate'] ?? now()->toDateString();
        $service = $filters['service'] ?? 'ALL';

        $data = [];
        $error = null;
        try {
            $data = $gateway->payments([
                'service' => $service,
                'fromDate' => $from,
                'toDate' => $to,
                'page' => 1,
                'pageSize' => 200,
            ]);
        } catch (Throwable $e) {
            report($e);
            $error = 'Dashboard data could not be loaded. Check gateway connectivity and configuration.';
        }

        $payments = $data['payments'] ?? [];
        if (!is_array($payments)) $payments = [];
        $referenceBreakdowns = $feeBreakdown->forPayments($payments);
        $totalRecords = (int) ($data['totalRecords'] ?? count($payments));
        $success = collect($payments)->filter(fn ($payment) => PaymentStatus::isSuccessful($payment['status'] ?? ''));
        $pending = collect($payments)->filter(fn ($payment) => PaymentStatus::normalize($payment['status'] ?? '') === 'PENDING');
        $failed = collect($payments)->filter(fn ($payment) => in_array(PaymentStatus::normalize($payment['status'] ?? ''), ['FAILED', 'REVERSED'], true));
        $totalValue = (float) $success->sum(fn ($p) => (float) ($p['amount'] ?? 0));
        $fees = (float) $success->sum(fn ($p) => (float) ($p['transactionFee'] ?? 0));

        $summary = [
            'returned' => count($payments),
            'totalRecords' => (int) ($data['totalRecords'] ?? count($payments)),
            'success' => $success->count(),
            'pending' => $pending->count(),
            'failed' => $failed->count(),
            'value' => $totalValue,
            'fees' => $fees,
            'successRate' => count($payments) ? round($success->count() / count($payments) * 100, 1) : 0,
        ];

        $byService = collect($payments)->groupBy('service')->map(fn ($items) => [
            'count' => $items->count(),
            'success' => $items->filter(fn ($payment) => PaymentStatus::isSuccessful($payment['status'] ?? ''))->count(),
            'value' => (float) $items->filter(fn ($payment) => PaymentStatus::isSuccessful($payment['status'] ?? ''))->sum(fn ($p) => (float) ($p['amount'] ?? 0)),
        ]);

        $scope = count($payments).' returned on page 1 of '.$totalRecords.' matching payments; maximum page size 200.';
        $scopePages = (int) ceil($totalRecords / 200);
        $refreshedAt = now()->setTimezone(config('app.timezone', 'Africa/Dar_es_Salaam'));
        return view('dashboard.index', compact('summary', 'payments', 'referenceBreakdowns', 'byService', 'from', 'to', 'service', 'error', 'scope', 'scopePages', 'refreshedAt'));
    }
}
