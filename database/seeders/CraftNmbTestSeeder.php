<?php

namespace Database\Seeders;

use App\Models\CraftNmbInvoice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use RuntimeException;

class CraftNmbTestSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing']) && !filter_var(env('SEED_TEST_DATA', false), FILTER_VALIDATE_BOOL)) {
            throw new RuntimeException('Craft-to-NMB test seeding is disabled. Use a local/testing environment or explicitly set SEED_TEST_DATA=true.');
        }

        $periodStart = CarbonImmutable::now(config('app.timezone'))->subMonthNoOverflow()->startOfMonth();
        $periodEnd = $periodStart->endOfMonth();
        $periodKey = $periodStart->format('Y-m');

        $services = [
            'GEPG' => [
                'transactionCount' => 3,
                'principalAmount' => 1_500_000.00,
                'gatewayFees' => 6_000.00,
                'bandFees' => 3_000.00,
                'nmbShare' => 1_800.00,
                'craftSettlement' => 2_400.00,
                'craftShare' => 600.00,
                'clientShare' => 1_200.00,
            ],
            'LUKU' => [
                'transactionCount' => 4,
                'principalAmount' => 800_000.00,
                'gatewayFees' => 4_000.00,
                'bandFees' => 2_000.00,
                'nmbShare' => 1_200.00,
                'craftSettlement' => 1_600.00,
                'craftShare' => 400.00,
                'clientShare' => 800.00,
            ],
        ];
        $subtotal = round(array_sum(array_column($services, 'craftSettlement')), 2);
        $taxRate = 18.00;
        $taxAmount = round($subtotal * $taxRate / 100, 2);

        $invoice = CraftNmbInvoice::query()->firstOrCreate(
            ['period_type' => 'monthly', 'period_key' => $periodKey],
            [
                'invoice_number' => 'CNMB-TEST-'.$periodKey,
                'period_label' => $periodStart->format('F Y'),
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'statement' => [
                    'successfulTransactions' => array_sum(array_column($services, 'transactionCount')),
                    'services' => $services,
                    'subtotal' => $subtotal,
                    'taxRate' => $taxRate,
                    'taxAmount' => $taxAmount,
                    'taxStatus' => 'APPLIED',
                    'netPayable' => round($subtotal + $taxAmount, 2),
                    'billingStatus' => 'CLOSED',
                    'paymentStatus' => 'PENDING',
                    'billedBy' => 'Craft Silicon Ltd',
                    'billedTo' => 'NMB Bank Plc',
                    'testData' => true,
                ],
            ],
        );

        $message = $invoice->wasRecentlyCreated
            ? 'Created Craft-to-NMB sample invoice '.$invoice->invoice_number.'.'
            : 'A monthly invoice already exists for '.$periodStart->format('F Y').'; it was left unchanged.';
        $this->command?->info($message);
        $this->command?->line('Open it from the Craft-to-NMB invoices list.');
    }
}
