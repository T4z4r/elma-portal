<?php

namespace App\Http\Controllers;

use App\Models\PaymentTestOperation;
use App\Models\PaymentTestPreset;
use App\Services\AuditService;
use App\Services\PaymentTestApiService;
use App\Support\TransactionReference;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentTestController extends Controller
{
    public function index()
    {
        $presets = PaymentTestPreset::query()->where('user_id', auth()->id())->orderBy('name')->get()->groupBy('operation');

        return view('payment-tests.index', [
            'operations' => PaymentTestApiService::OPERATIONS,
            'forms' => $this->forms(),
            'history' => PaymentTestOperation::query()->where('user_id', auth()->id())->latest()->limit(20)->get(),
            'presets' => $presets,
        ]);
    }

    public function savePreset(Request $request)
    {
        abort_unless($request->user()->can('payment-tests.presets.manage'), 403);
        $data = $request->validate([
            'operation' => ['required', Rule::in(array_keys(PaymentTestApiService::OPERATIONS))],
            'preset_name' => ['required', 'string', 'max:80'],
            'fields' => ['required', 'array'],
        ]);

        $operation = $data['operation'];
        $form = $this->forms()[$operation];
        $presetName = trim($data['preset_name']);
        if ($presetName === '') {
            throw ValidationException::withMessages(['preset_name' => 'Enter a name for this saved variable set.']);
        }
        $prefix = str_replace('.', '_', $operation);
        $fields = (array) ($data['fields'][$prefix] ?? []);
        $allowed = collect($form['fields'])->pluck('name')->all();
        $savedFields = array_intersect_key($fields, array_flip($allowed));
        foreach ($form['repeaters'] ?? [] as $repeater) {
            $allowedRows = collect($repeater['fields'])->pluck('name')->all();
            $rows = $fields[$repeater['name']] ?? [];
            if (!is_array($rows)) {
                throw ValidationException::withMessages(['fields.'.$repeater['name'] => 'Repeater values must be a list of rows.']);
            }
            $savedFields[$repeater['name']] = array_map(
                fn ($row) => is_array($row) ? array_intersect_key($row, array_flip($allowedRows)) : [],
                array_slice($rows, 0, 20)
            );
        }

        PaymentTestPreset::updateOrCreate(
            ['user_id' => $request->user()->id, 'operation' => $operation, 'name' => $presetName],
            ['fields' => $savedFields]
        );

        return redirect()->route('payment-tests.index')->with('success', 'Test variables saved for '.$operation.'.');
    }

    public function send(Request $request, PaymentTestApiService $gateway, AuditService $audit)
    {
        abort_unless($request->user()->can('payment-tests.send'), 403);
        $data = $request->validate([
            'operation' => ['required', Rule::in(array_keys(PaymentTestApiService::OPERATIONS))],
        ]);
        $operation = $data['operation'];
        $definition = PaymentTestApiService::OPERATIONS[$operation];
        $form = $this->forms()[$operation];
        $prefix = str_replace('.', '_', $operation);
        $rules = ['operation' => ['required', Rule::in([$operation])]];

        foreach ($form['fields'] as $field) {
            $rules["fields.{$prefix}.{$field['name']}"] = $field['rules'];
        }
        foreach ($form['repeaters'] ?? [] as $repeater) {
            $path = "fields.{$prefix}.{$repeater['name']}";
            $rules[$path] = $repeater['rules'];
            foreach ($repeater['fields'] as $field) {
                $rules[$path.'.*.'.$field['name']] = $field['rules'];
            }
        }
        $request->validate($rules);

        $fields = (array) $request->input('fields.'.$prefix, []);
        if ($operation === 'gepg.pay.multiple') {
            $billTotal = collect($fields['bills'] ?? [])->sum(fn ($bill) => (float) ($bill['billAmount'] ?? 0));
            if (round($billTotal, 2) !== round((float) ($fields['amount'] ?? 0), 2)) {
                throw ValidationException::withMessages(['fields.'.$prefix.'.amount' => 'The payment amount must equal the sum of the bill amounts.']);
            }
        }
        if (array_key_exists('customerId', $fields)) {
            $fields['uniqueId'] = TransactionReference::generate(str_starts_with($operation, 'gepg.') ? 'GEPG' : 'LUKU');
        }
        $payload = $this->payload($operation, $fields);
        $operationId = (string) Str::uuid();
        $log = PaymentTestOperation::create([
            'operation_id' => $operationId,
            'user_id' => $request->user()->id,
            'operation' => $operation,
            'unique_id' => $fields['uniqueId'] ?? null,
            'request_payload' => $payload,
            'response_payload' => [],
        ]);

        try {
            $result = $gateway->send($operation, $payload);
            $log->update([
                'http_status' => $result['status'] ?? null,
                'correlation_id' => $result['correlation_id'] ?? null,
                'success' => (bool) ($result['success'] ?? false),
                'response_payload' => $result['body'] ?? [],
            ]);
            $successful = (bool) ($result['success'] ?? false);
            $audit->record($request, 'payment_operation.send', $successful, 'gateway_operation', $operationId, 'Sent allowlisted '.$definition['verb'].' request to the configured gateway; system operation ID '.$operationId.'.', $result['correlation_id'] ?? null);
            return redirect()->route('payment-tests.index')
                ->with('payment_test_operation_id', $operationId)
                ->with($successful ? 'success' : 'error', $successful ? 'Gateway operation completed. Request and response were saved.' : 'Gateway returned HTTP '.$result['status'].'. The request and error response were saved; check gateway state before retrying.');
        } catch (Throwable $exception) {
            $log->update(['response_payload' => ['error' => $exception->getMessage()], 'success' => false]);
            $audit->record($request, 'payment_operation.send', false, 'gateway_operation', $operationId, 'Gateway operation failed; request and error were saved. System operation ID '.$operationId.'.');
            return redirect()->route('payment-tests.index')->withInput()->withErrors(['gateway' => $exception->getMessage()])->with('payment_test_operation_id', $operationId);
        }
    }

    private function payload(string $operation, array $fields): array
    {
        $get = fn (string $name, mixed $default = '') => $fields[$name] ?? $default;
        $customer = fn () => ['CustomerID' => $get('customerId'), 'UniqueID' => $get('uniqueId')];
        $billRows = array_map(fn ($row) => array_intersect_key($row, array_flip(['billControlNumb', 'billAmount', 'paymentDescription'])), $fields['bills'] ?? []);
        $chargeRows = array_map(fn ($row) => array_intersect_key($row, array_flip(['name', 'rate', 'amount'])), $fields['charges'] ?? []);
        $payoutRows = array_map(fn ($row) => array_intersect_key($row, array_flip(['status', 'statusDesc', 'ownReference', 'fileRefId', 'creditAccountId'])), $fields['fileRecords'] ?? []);

        return match ($operation) {
            'gepg.verify' => $customer() + ['PaymentDetails' => ['AccountID' => $get('controlNumber')]],
            'gepg.pay.single' => $customer() + [
                'PaymentDetails' => ['AccountID' => $get('controlNumber'), 'Amount' => $get('amount')],
                'InfoFields' => ['InfoField1' => $get('debitAccount'), 'InfoField2' => $get('channel'), 'InfoField3' => $get('uniqueId'), 'InfoField4' => $get('description'), 'InfoField5' => $get('bankCode')],
                'Customerdetail' => ['MobileNumber' => $get('mobileNumber')],
            ],
            'gepg.pay.multiple' => $customer() + [
                'PaymentDetails' => ['AccountID' => $get('controlNumber'), 'Amount' => $get('amount')],
                'InfoFields' => [
                    'InfoField1' => $get('debitAccount'),
                    'InfoField2' => $get('channel'),
                    'InfoField3' => $get('uniqueId'),
                    'InfoField5' => $get('bankCode'),
                    'InfoField7' => json_encode($billRows, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                ],
                'Customerdetail' => ['MobileNumber' => $get('mobileNumber')],
            ],
            'gepg.callback.success' => ['statusCode' => 600, 'message' => 'Success', 'body' => array_filter([
                'thirdpartyReference' => $get('thirdpartyReference'), 'gwxReference' => $get('gwxReference'), 'billerReceipt' => $get('billerReceipt'),
            ], fn ($value) => $value !== '' && $value !== null)],
            'gepg.callback.reversed' => ['statusCode' => 662, 'message' => 'Transaction reversed', 'body' => [
                'thirdpartyReference' => $get('thirdpartyReference'), 'gwxReference' => $get('gwxReference'),
            ]],
            'luku.verify' => $customer() + ['PaymentDetails' => ['AccountID' => $get('meterNumber')]],
            'luku.pay.normal' => $customer() + [
                'PaymentDetails' => ['AccountID' => $get('meterNumber'), 'Amount' => $get('amount'), 'ReferenceNumber' => $get('referenceNumber')],
                'Customerdetail' => ['MobileNumber' => $get('mobileNumber'), 'FirstName' => $get('firstName'), 'LastName' => $get('lastName')],
            ],
            'luku.pay.kopa' => $customer() + [
                'PaymentDetails' => ['AccountID' => $get('meterNumber'), 'Amount' => $get('amount'), 'ReferenceNumber' => $get('referenceNumber')],
                'InfoFields' => ['InfoField1' => $get('debitAccount')],
                'Customerdetail' => ['MobileNumber' => $get('mobileNumber'), 'FirstName' => $get('firstName'), 'LastName' => $get('lastName'), 'EmailID' => $get('email')],
            ],
            'luku.last_token' => ['meter' => $get('meterNumber'), 'dptCellNum' => $get('mobileNumber')],
            'luku.callback.success' => ['statusCode' => 600, 'message' => $get('callbackMessage'), 'requestId' => $get('requestId'), 'body' => ['callbackBody' => ['callbackDetails' => [
                'pspRcptNum' => $get('pspReceiptNumber'), 'gepgRcptNum' => $get('gepgReceiptNumber'), 'trxDtTm' => $get('transactionDateTime'),
                'meter' => $get('meterNumber'), 'token' => $get('token'), 'units' => $get('units'), 'currency' => $get('currency'),
                'cost' => $get('cost'), 'charges' => $chargeRows, 'paidAmount' => $get('paidAmount'), 'message' => $get('tokenMessage'),
            ]]]],
            'luku.callback.failure' => ['statusCode' => 700, 'message' => $get('callbackMessage'), 'requestId' => $get('requestId')],
            'payout.callback' => ['paymentStatus' => ['respHeader' => [
                'batchId' => $get('batchId'), 'totalRecords' => (int) $get('totalRecords'), 'successRecords' => (int) $get('successRecords'),
                'failedRecords' => (int) $get('failedRecords'), 'status' => $get('batchStatus'), 'statusCode' => $get('statusCode'), 'failureReason' => $get('failureReason'),
            ], 'respBody' => ['fileRecords' => array_map(fn ($record) => [
                'status' => $record['status'], 'statusDesc' => $record['statusDesc'] !== '' ? $record['statusDesc'] : null,
                'ownReference' => $record['ownReference'], 'fileRefId' => $record['fileRefId'], 'creditAccountId' => $record['creditAccountId'],
            ], $payoutRows)]]],
            default => throw new \InvalidArgumentException('Unknown gateway operation.'),
        };
    }

    private function forms(): array
    {
        $text = fn (string $name, string $label, mixed $default = '', array $rules = ['required', 'string', 'max:150'], string $type = 'text', string $step = '') => compact('name', 'label', 'default', 'rules', 'type', 'step');
        $money = fn (string $name, string $label, string $default) => $text($name, $label, $default, ['required', 'numeric', 'gt:0', 'decimal:0,2'], 'number', '0.01');
        $repeater = fn (string $name, string $label, array $fields, array $defaults) => ['name' => $name, 'label' => $label, 'rules' => ['required', 'array', 'min:1', 'max:20'], 'fields' => $fields, 'defaults' => $defaults];

        return [
            'gepg.verify' => ['fields' => [$text('customerId', 'Customer ID', 'CL001'), $text('controlNumber', 'Control number', '995260070168')]],
            'gepg.pay.single' => ['fields' => [$text('customerId', 'Customer ID', 'CL001'), $text('controlNumber', 'Control number', '995260070168'), $money('amount', 'Amount (TZS)', '100000.00'), $text('debitAccount', 'Debit account', '20110012345'), $text('channel', 'Payment channel', 'AIRTELMONEY'), $text('uniqueId', 'Transaction reference (generated on submit)', TransactionReference::format('GEPG', 1)), $text('description', 'Description', 'GEPG single bill'), $text('bankCode', 'Bank code', '001001'), $text('mobileNumber', 'Customer mobile number', '255712345678')]],
            'gepg.pay.multiple' => ['fields' => [$text('customerId', 'Customer ID', 'CL001'), $text('controlNumber', 'Account control number', '995260070168'), $money('amount', 'Total amount (TZS)', '150000.00'), $text('debitAccount', 'Debit account', '20110012345'), $text('channel', 'Payment channel', 'AIRTELMONEY'), $text('uniqueId', 'Transaction reference (generated on submit)', TransactionReference::format('GEPG', 1)), $text('bankCode', 'Bank code', '001001'), $text('mobileNumber', 'Customer mobile number', '255712345678')], 'repeaters' => [$repeater('bills', 'Bills in this payment (amounts must total the payment amount)', [$text('billControlNumb', 'Bill control number'), $money('billAmount', 'Bill amount (TZS)', '100000.00'), $text('paymentDescription', 'Description', '', ['required', 'string', 'max:120'])], [['billControlNumb' => '995260070168', 'billAmount' => '100000.00', 'paymentDescription' => 'Tuition'], ['billControlNumb' => '995260070169', 'billAmount' => '50000.00', 'paymentDescription' => 'Accommodation']])]],
            'gepg.callback.success' => ['fields' => [$text('thirdpartyReference', 'Third-party payment reference'), $text('gwxReference', 'Gateway reference'), $text('billerReceipt', 'Biller receipt', '', ['nullable', 'string', 'max:100'])]],
            'gepg.callback.reversed' => ['fields' => [$text('thirdpartyReference', 'Third-party payment reference'), $text('gwxReference', 'Gateway reference')]],
            'luku.verify' => ['fields' => [$text('customerId', 'Customer ID', 'CL001'), $text('meterNumber', 'Meter number', '24730238417')]],
            'luku.pay.normal' => ['fields' => [$text('customerId', 'Customer ID', 'CL001'), $text('meterNumber', 'Meter number', '24730238417'), $money('amount', 'Amount (TZS)', '2000.00'), $text('uniqueId', 'Transaction reference (generated on submit)', TransactionReference::format('LUKU', 1)), $text('mobileNumber', 'Customer mobile number', '255712345678'), $text('firstName', 'First name', 'John'), $text('lastName', 'Last name', 'Doe')]],
            'luku.pay.kopa' => ['fields' => [$text('customerId', 'Customer ID', 'CL001'), $text('meterNumber', 'Meter number', '24730238417'), $money('amount', 'Amount (TZS)', '1000.00'), $text('uniqueId', 'Transaction reference (generated on submit)', TransactionReference::format('LUKU', 1)), $text('debitAccount', 'Debit account', '20110012345'), $text('mobileNumber', 'Customer mobile number', '255712345678'), $text('firstName', 'First name', 'John'), $text('lastName', 'Last name', 'Doe'), $text('email', 'Email address', 'john.doe@example.com', ['required', 'email', 'max:150'])]],
            'luku.last_token' => ['fields' => [$text('meterNumber', 'Meter number', '24730238417'), $text('mobileNumber', 'Customer mobile number', '255712345678')]],
            'luku.callback.success' => ['fields' => [$text('requestId', 'Payment request ID'), $text('callbackMessage', 'Callback status message', 'Success'), $text('pspReceiptNumber', 'PSP receipt number', '99024202772310280'), $text('gepgReceiptNumber', 'GEPG receipt number', 'EC1001234567'), $text('transactionDateTime', 'Transaction date and time', '2026-11-27T10:30:00'), $text('meterNumber', 'Meter number', '24730238417'), $text('token', 'Token', '69379464660019014032'), $text('units', 'Units', '12.5'), $text('currency', 'Currency', 'TZS'), $text('cost', 'Cost', '2000'), $text('paidAmount', 'Paid amount', '2000'), $text('tokenMessage', 'Token message', 'Token generated')], 'repeaters' => [$repeater('charges', 'Charges', [$text('name', 'Charge name'), $text('rate', 'Rate', '18', ['required', 'numeric', 'min:0']), $text('amount', 'Charge amount', '305.08', ['required', 'numeric', 'min:0'])], [['name' => 'VAT', 'rate' => '18', 'amount' => '305.08']])]],
            'luku.callback.failure' => ['fields' => [$text('requestId', 'Payment request ID'), $text('callbackMessage', 'Failure message', 'Token generation failed')]],
            'payout.callback' => ['fields' => [$text('batchId', 'Batch ID'), $text('totalRecords', 'Total records', '1', ['required', 'integer', 'min:0'], 'number', '1'), $text('successRecords', 'Successful records', '1', ['required', 'integer', 'min:0'], 'number', '1'), $text('failedRecords', 'Failed records', '0', ['required', 'integer', 'min:0'], 'number', '1'), $text('batchStatus', 'Batch status', 'Success'), $text('statusCode', 'Status code', '600'), $text('failureReason', 'Failure reason', '', ['nullable', 'string', 'max:250'])], 'repeaters' => [$repeater('fileRecords', 'Payout records', [$text('status', 'Record status', 'Success'), $text('statusDesc', 'Status description', '', ['nullable', 'string', 'max:250']), $text('ownReference', 'Own reference'), $text('fileRefId', 'File reference ID'), $text('creditAccountId', 'Beneficiary account')], [['status' => 'Success', 'statusDesc' => '', 'ownReference' => 'REPLACE_WITH_OWNREFERENCE', 'fileRefId' => 'REPLACE_WITH_FILEREFID', 'creditAccountId' => 'REPLACE_WITH_BENEFICIARY_ACCOUNT']])]],
        ];
    }
}
