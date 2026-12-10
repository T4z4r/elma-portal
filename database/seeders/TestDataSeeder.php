<?php

namespace Database\Seeders;

use App\Models\BillingInvoice;
use App\Models\ClientUser;
use App\Models\PaymentTestOperation;
use App\Models\PaymentTestPreset;
use App\Models\PayoutBatchReference;
use App\Models\TestTransaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class TestDataSeeder extends Seeder
{
    private const TEST_EMAIL = 'test.admin@example.test';
    private const TEST_CLIENT = 'TEST-CLIENT-001';
    private const TEST_OPERATION_ID = '00000000-0000-4000-8000-000000000001';

    public function run(): void
    {
        if (!app()->environment(['local', 'testing']) && !filter_var(env('SEED_TEST_DATA', false), FILTER_VALIDATE_BOOL)) {
            throw new RuntimeException('Test data seeding is disabled. Use a local/testing environment or explicitly set SEED_TEST_DATA=true.');
        }

        $role = Role::findOrCreate('finance_admin', 'web');
        foreach (['portal.access', 'transactions.view', 'clients.view', 'billing.view', 'payouts.view', 'charges.view', 'billing.decide', 'payouts.manage'] as $permissionName) {
            $role->givePermissionTo(Permission::findOrCreate($permissionName, 'web'));
        }

        $password = (string) env('TEST_DATA_PASSWORD', 'TestPassword123!');
        if (mb_strlen($password) < 12) {
            throw new RuntimeException('TEST_DATA_PASSWORD must be at least 12 characters.');
        }

        $user = User::query()->firstOrCreate(
            ['email' => self::TEST_EMAIL],
            [
                'name' => 'Portal Test Administrator',
                'password' => Hash::make($password),
                'operator_id' => 'TEST-OP-001',
                'is_admin' => true,
                'role' => 'finance_admin',
                'is_active' => true,
                'password_change_required' => true,
            ],
        );
        $user->syncRoles(['finance_admin']);

        ClientUser::query()->updateOrCreate(
            ['client_id' => self::TEST_CLIENT, 'email' => 'contact@test-client.example.test'],
            [
                'name' => 'Test Client Contact',
                'phone' => '+255700000001',
                'title' => 'Accounts Manager',
                'is_active' => true,
                'login_enabled' => false,
                'created_by' => $user->id,
            ],
        );
        ClientUser::query()->updateOrCreate(
            ['client_id' => self::TEST_CLIENT, 'email' => 'portal.admin@test-client.example.test'],
            [
                'name' => 'Test Client Portal Administrator',
                'phone' => '+255700000002',
                'title' => 'Client Administrator',
                'password' => $password,
                'is_active' => true,
                'login_enabled' => true,
                'client_role' => 'admin',
                'password_change_required' => true,
                'created_by' => $user->id,
            ],
        );
        TestTransaction::query()->whereIn('transaction_id', [
            'TEST-TXN-GE-001', 'TEST-TXN-GE-002', 'TEST-TXN-GE-003',
            'TEST-TXN-LU-001', 'TEST-TXN-LU-002',
            'CSGE000000000001', 'CSGE000000000002', 'CSGE000000000003',
            'CSLU000000000001', 'CSLU000000000002',
        ])->delete();
        foreach ([
            ['CSGE00000000001', 'GEPG', 25000, 200, 'SUCCESS', now()->subDays(2)],
            ['CSLU00000000001', 'LUKU', 2000, 40, 'SUCCESS', now()->subDays(1)],
            ['CSGE00000000002', 'GEPG', 15000, 0, 'PENDING', now()->subHours(8)],
            ['CSLU00000000002', 'LUKU', 5000, 100, 'FAILED', now()->subHours(4)],
            ['CSGE00000000003', 'GEPG', 50000, 400, 'ACCEPTED', now()->subHour()],
        ] as [$transactionId, $service, $amount, $fee, $status, $paymentDate]) {
            TestTransaction::query()->updateOrCreate(
                ['transaction_id' => $transactionId],
                [
                    'client_id' => self::TEST_CLIENT,
                    'service' => $service,
                    'amount' => $amount,
                    'transaction_fee' => $fee,
                    'total_paid' => $amount + $fee,
                    'status' => $status,
                    'payment_date' => $paymentDate,
                ],
            );
        }

        foreach (['GEPG' => 4, 'LUKU' => 2] as $service => $minimum) {
            DB::table('transaction_reference_sequences')->insertOrIgnore([
                'service' => $service,
                'current_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $sequence = DB::table('transaction_reference_sequences')->where('service', $service)->first();
            DB::table('transaction_reference_sequences')->where('service', $service)->update([
                'current_number' => max((int) $sequence->current_number, $minimum),
                'updated_at' => now(),
            ]);
        }

        $period = now()->subMonth()->format('Y-m');
        BillingInvoice::query()->updateOrCreate(
            ['client_id' => self::TEST_CLIENT, 'period' => $period],
            [
                'invoice_number' => 'INV-TEST-'.$period,
                'statement' => [
                    'clientId' => self::TEST_CLIENT,
                    'period' => $period,
                    'billingStatus' => 'OPEN',
                    'paymentStatus' => 'PENDING',
                    'successfulTransactions' => 3,
                    'invoiceTransactionCounts' => ['GEPG' => 2, 'LUKU' => 1],
                    'invoiceCommissionByService' => ['GEPG' => 480.00, 'LUKU' => 96.00],
                    'totalTransactionFees' => 1800.00,
                    'nmbShare' => 1080.00,
                    'craftSettlement' => 720.00,
                    'craftShare' => 144.00,
                    'clientCommission' => 576.00,
                    'adjustments' => 0.00,
                    'taxAmount' => 0.00,
                    'netPayable' => 576.00,
                    'taxStatus' => 'TEST DATA',
                ],
                'created_by' => $user->id,
                'share_token_hash' => null,
                'share_expires_at' => null,
            ],
        );

        PaymentTestOperation::query()->updateOrCreate(
            ['operation_id' => self::TEST_OPERATION_ID],
            [
                'user_id' => $user->id,
                'operation' => 'gepg.pay.single',
                'unique_id' => 'CSGE00000000004',
                'http_status' => 200,
                'correlation_id' => 'TEST-CORRELATION-001',
                'success' => true,
                'request_payload' => [
                    'CustomerID' => self::TEST_CLIENT,
                    'UniqueID' => 'CSGE00000000004',
                    'PaymentDetails' => ['AccountID' => 'TEST-CONTROL-001', 'Amount' => '25000.00'],
                ],
                'response_payload' => ['message' => 'Seeded sample response; no gateway request was sent.', 'testData' => true],
            ],
        );

        PaymentTestPreset::query()->updateOrCreate(
            ['user_id' => $user->id, 'operation' => 'gepg.pay.single', 'name' => 'Seeded test bill'],
            ['fields' => [
                'customerId' => self::TEST_CLIENT,
                'controlNumber' => 'TEST-CONTROL-001',
                'amount' => '25000.00',
                'debitAccount' => 'TEST-ACCOUNT-001',
                'channel' => 'TEST',
                'uniqueId' => 'CSGE00000000004',
                'description' => 'Seeded test payment',
                'bankCode' => 'TEST',
                'mobileNumber' => '255700000001',
            ]],
        );

        PayoutBatchReference::query()->updateOrCreate(
            ['batch_id' => 'TEST-PAYOUT-001'],
            [
                'period' => $period,
                'created_by' => $user->id,
                'last_status' => 'TEST_DATA',
                'correlation_id' => 'TEST-CORRELATION-002',
                'last_refreshed_at' => null,
            ],
        );

        $this->command?->info('Seeded test portal data. No gateway requests were sent.');
        $this->command?->line('Test login: '.self::TEST_EMAIL);
        $this->command?->line('Test password: '.$password);
    }
}
