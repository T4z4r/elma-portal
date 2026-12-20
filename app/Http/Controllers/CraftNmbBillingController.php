<?php

namespace App\Http\Controllers;

use App\Models\CraftNmbInvoice;
use App\Models\InvoiceBrandingSetting;
use App\Services\AuditService;
use App\Services\GatewayApiService;
use App\Services\ReferenceFeeBreakdownService;
use App\Support\TransactionReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Throwable;

class CraftNmbBillingController extends Controller
{
    private const PAGE_SIZE = 25;
    private const MAX_INVOICE_PAGES = 100;

    public function index(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown)
    {
        $filters = $request->validate([
            'periodType' => ['nullable', 'in:daily,weekly,monthly,quarterly,annually'],
            'period' => ['nullable', 'string', 'max:10'],
            'service' => ['nullable', 'in:ALL,GEPG,LUKU'],
            'status' => ['nullable', 'in:ALL,SUCCESS,FAILED,PENDING,ACCEPTED,REVERSED'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $periodType = $filters['periodType'] ?? 'monthly';
        $period = $filters['period'] ?? now()->format('Y-m');
        $service = $filters['service'] ?? 'ALL';
        $status = $filters['status'] ?? 'ALL';
        try {
            [$start, $end, $periodLabel] = $this->periodRange($periodType, $period);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['period' => $exception->getMessage()]);
        }

        $transactions = [];
        $breakdowns = [];
        $totalRecords = 0;
        $error = null;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $lastPage = 1;
        $previousUrl = $nextUrl = null;
        try {
            $gatewayFilters = [
                'service' => $service,
                'status' => $status,
                'fromDate' => $start->toDateString(),
                'toDate' => $end->toDateString(),
                'pageSize' => self::PAGE_SIZE,
            ];
            $result = $gateway->payments($gatewayFilters + ['page' => $page]);
            $totalRecords = max(0, (int) ($result['totalRecords'] ?? count($result['payments'] ?? [])));
            $lastPage = max(1, (int) ceil($totalRecords / self::PAGE_SIZE));
            if ($page > $lastPage) {
                $page = $lastPage;
                $result = $gateway->payments($gatewayFilters + ['page' => $page]);
            }
            $transactions = is_array($result['payments'] ?? null) ? $result['payments'] : [];
            $breakdowns = $feeBreakdown->forPayments($transactions);
            $query = ['periodType' => $periodType, 'period' => $period, 'service' => $service, 'status' => $status];
            $previousUrl = $page > 1 ? route('craft-nmb.index', $query + ['page' => $page - 1]).'#craft-nmb-transactions' : null;
            $nextUrl = $page < $lastPage ? route('craft-nmb.index', $query + ['page' => $page + 1]).'#craft-nmb-transactions' : null;
        } catch (Throwable $exception) {
            report($exception);
            $error = 'Transaction records could not be loaded. Check the selected period and gateway configuration.';
        }

        $currentInvoice = CraftNmbInvoice::query()->where('period_type', $periodType)->where('period_key', $period)->first();
        $invoices = CraftNmbInvoice::query()->latest()->paginate(15);
        $savedInvoices = CraftNmbInvoice::query()->get(['statement']);
        $invoiceStats = [
            'count' => $savedInvoices->count(),
            'settlement' => (float) $savedInvoices->sum(fn (CraftNmbInvoice $invoice) => (float) data_get($invoice->statement, 'subtotal', 0)),
            'tax' => (float) $savedInvoices->sum(fn (CraftNmbInvoice $invoice) => (float) data_get($invoice->statement, 'taxAmount', 0)),
            'payable' => (float) $savedInvoices->sum(fn (CraftNmbInvoice $invoice) => (float) data_get($invoice->statement, 'netPayable', 0)),
        ];

        return view('craft-nmb.index', compact(
            'periodType', 'period', 'periodLabel', 'start', 'end', 'service', 'status',
            'transactions', 'breakdowns', 'totalRecords', 'page', 'lastPage',
            'previousUrl', 'nextUrl', 'error', 'currentInvoice', 'invoices', 'invoiceStats'
        ));
    }

    public function create(Request $request)
    {
        $input = $request->validate([
            'periodType' => ['nullable', 'in:daily,weekly,monthly,quarterly,annually'],
            'period' => ['nullable', 'string', 'max:10'],
        ]);
        $periodType = $input['periodType'] ?? 'monthly';
        $period = $input['period'] ?? now()->format('Y-m');
        try {
            [$start, $end, $periodLabel] = $this->periodRange($periodType, $period);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['period' => $exception->getMessage()]);
        }

        $existingInvoice = CraftNmbInvoice::query()->where('period_type', $periodType)->where('period_key', $period)->first();

        return view('craft-nmb.create', compact('periodType', 'period', 'periodLabel', 'start', 'end', 'existingInvoice'));
    }

    public function store(Request $request, GatewayApiService $gateway, ReferenceFeeBreakdownService $feeBreakdown, AuditService $audit)
    {
        $data = $request->validate([
            'periodType' => ['required', 'in:daily,weekly,monthly,quarterly,annually'],
            'period' => ['required', 'string', 'max:10'],
            'taxRate' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
        ]);
        try {
            [$start, $end, $periodLabel] = $this->periodRange($data['periodType'], $data['period']);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['period' => $exception->getMessage()]);
        }

        $existing = CraftNmbInvoice::query()->where('period_type', $data['periodType'])->where('period_key', $data['period'])->first();
        if ($existing) return redirect()->route('craft-nmb.invoices.show', $existing)->with('info', 'An invoice already exists for this period.');

        $filters = [
            'service' => 'ALL', 'status' => 'SUCCESS',
            'fromDate' => $start->toDateString(), 'toDate' => $end->toDateString(),
            'pageSize' => 200,
        ];
        try {
            $first = $gateway->payments($filters + ['page' => 1]);
            $totalRecords = max(0, (int) ($first['totalRecords'] ?? count($first['payments'] ?? [])));
            $totalPages = max(1, (int) ceil($totalRecords / 200));
            if ($totalPages > self::MAX_INVOICE_PAGES) {
                throw ValidationException::withMessages(['invoice' => 'This period exceeds the 20,000 transaction invoice limit. Choose a shorter period.']);
            }

            $payments = [];
            for ($page = 1; $page <= $totalPages; $page++) {
                $result = $page === 1 ? $first : $gateway->payments($filters + ['page' => $page]);
                $pagePayments = $result['payments'] ?? null;
                if (!is_array($pagePayments)) throw new \RuntimeException('The gateway returned an invalid transaction page.');
                array_push($payments, ...$pagePayments);
            }
            if (count($payments) !== $totalRecords) {
                throw new \RuntimeException('The gateway transaction pages did not match the returned record count.');
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors(['invoice' => 'Transactions could not be verified for this period. No invoice was created.']);
        }

        $breakdowns = $feeBreakdown->forPayments($payments);
        $services = [
            'GEPG' => ['transactionCount' => 0, 'principalAmount' => 0.0, 'gatewayFees' => 0.0, 'bandFees' => 0.0, 'nmbShare' => 0.0, 'craftSettlement' => 0.0, 'craftShare' => 0.0, 'clientShare' => 0.0],
            'LUKU' => ['transactionCount' => 0, 'principalAmount' => 0.0, 'gatewayFees' => 0.0, 'bandFees' => 0.0, 'nmbShare' => 0.0, 'craftSettlement' => 0.0, 'craftShare' => 0.0, 'clientShare' => 0.0],
        ];
        $transactionRows = [];
        foreach ($payments as $index => $payment) {
            $service = strtoupper((string) ($payment['service'] ?? ''));
            $band = $breakdowns[$index] ?? null;
            if (!isset($services[$service]) || !is_array($band)) {
                return back()->withInput()->withErrors(['invoice' => 'One or more successful transactions have no GEPG/LUKU fee band. No invoice was created.']);
            }
            $row = [
                'transactionId' => (string) ($payment['transactionId'] ?? ''),
                'clientId' => (string) ($payment['clientId'] ?? ''),
                'service' => $service,
                'paymentDate' => (string) ($payment['paymentDate'] ?? ''),
                'amount' => (float) ($payment['amount'] ?? 0),
                'gatewayFee' => (float) ($payment['transactionFee'] ?? 0),
                'bandFee' => (float) $band['fee'],
                'nmbShare' => (float) $band['nmb_share'],
                'craftSettlement' => (float) $band['craft_settlement'],
                'craftShare' => (float) $band['craft_share'],
                'clientShare' => (float) $band['client_share'],
            ];
            $transactionRows[] = $row;
            $services[$service]['transactionCount']++;
            $services[$service]['principalAmount'] += $row['amount'];
            $services[$service]['gatewayFees'] += $row['gatewayFee'];
            $services[$service]['bandFees'] += $row['bandFee'];
            foreach (['nmbShare', 'craftSettlement', 'craftShare', 'clientShare'] as $amountKey) {
                $services[$service][$amountKey] += $row[$amountKey];
            }
        }

        $successfulTransactions = count($transactionRows);
        $subtotal = round(array_sum(array_column($services, 'craftSettlement')), 2);
        if ($successfulTransactions < 1 || $subtotal <= 0) {
            return back()->withInput()->withErrors(['invoice' => 'No successful transactions with a positive Craft settlement were found for this period.']);
        }
        $taxRate = (float) ($data['taxRate'] ?? 0);
        $taxAmount = round($subtotal * $taxRate / 100, 2);
        $statement = [
            'period' => $periodLabel,
            'periodType' => $data['periodType'],
            'fromDate' => $start->toDateString(),
            'toDate' => $end->toDateString(),
            'successfulTransactions' => $successfulTransactions,
            'services' => $services,
            'transactionRows' => $transactionRows,
            'subtotal' => $subtotal,
            'invoiceAmountBasis' => 'craftSettlement',
            'taxRate' => $taxRate,
            'taxAmount' => $taxAmount,
            'taxStatus' => $taxRate > 0 ? 'APPLIED' : 'NOT APPLIED',
            'netPayable' => round($subtotal + $taxAmount, 2),
            'billedBy' => 'Craft Silicon',
            'billedTo' => 'NMB Bank Plc',
        ];

        try {
            $invoice = CraftNmbInvoice::create([
                'invoice_number' => 'CNMB-'.now()->format('Ymd').'-'.Str::upper(Str::random(7)),
                'period_type' => $data['periodType'],
                'period_key' => $data['period'],
                'period_label' => $periodLabel,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'statement' => $statement,
                'created_by' => $request->user()->id,
            ]);
        } catch (QueryException $exception) {
            $invoice = CraftNmbInvoice::query()->where('period_type', $data['periodType'])->where('period_key', $data['period'])->first();
            if (!$invoice) throw $exception;
            return redirect()->route('craft-nmb.invoices.show', $invoice)->with('info', 'An invoice already exists for this period.');
        }

        $audit->record($request, 'craft_nmb.invoice.generate', true, 'craft_nmb_invoice', (string) $invoice->id, 'Generated invoice '.$invoice->invoice_number.' for '.$periodLabel.'.');

        return redirect()->route('craft-nmb.invoices.show', $invoice)->with('success', 'Craft-to-NMB invoice created.');
    }

    public function show(CraftNmbInvoice $invoice)
    {
        $branding = InvoiceBrandingSetting::query()->first();
        return view('craft-nmb.invoice', compact('invoice', 'branding'));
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
                default => throw new \InvalidArgumentException('Select a valid billing period.'),
            };
        } catch (Throwable) {
            throw new \InvalidArgumentException('Enter a valid period for the selected frequency.');
        }

        if (!$start || $start->isFuture()) throw new \InvalidArgumentException('Transactions are available only through today.');
        $end = match ($type) {
            'daily' => $start,
            'weekly' => $start->endOfWeek(),
            'monthly' => $start->endOfMonth(),
            'quarterly' => $start->addMonths(2)->endOfMonth(),
            'annually' => $start->endOfYear(),
        };
        $end = $end->min(CarbonImmutable::now());

        return [$start, $end, $this->periodLabel($type, $start, $end)];
    }

    private function quarterStart(string $value): CarbonImmutable
    {
        if (!preg_match('/^(\\d{4})-Q([1-4])$/', $value, $matches)) {
            throw new \InvalidArgumentException('Enter a quarter such as 2026-Q1.');
        }
        return CarbonImmutable::create((int) $matches[1], (((int) $matches[2] - 1) * 3) + 1, 1)->startOfDay();
    }

    private function periodLabel(string $type, CarbonImmutable $start, CarbonImmutable $end): string
    {
        return match ($type) {
            'daily' => $start->format('d M Y'),
            'weekly' => $start->format('d M Y').' – '.$end->format('d M Y'),
            'monthly' => $start->format('F Y'),
            'quarterly' => 'Q'.(string) ceil($start->month / 3).' '.$start->format('Y'),
            'annually' => $start->format('Y'),
        };
    }
}
