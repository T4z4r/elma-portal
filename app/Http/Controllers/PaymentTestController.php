<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\PaymentTestApiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Throwable;

class PaymentTestController extends Controller
{
    public function index()
    {
        return view('payment-tests.index', [
            'operations' => PaymentTestApiService::OPERATIONS,
            'examples' => $this->examples(),
            'result' => session('payment_test_result'),
        ]);
    }

    public function send(Request $request, PaymentTestApiService $gateway, AuditService $audit)
    {
        $data = $request->validate([
            'operation' => ['required', Rule::in(array_keys(PaymentTestApiService::OPERATIONS))],
        ]);
        $operation = $data['operation'];
        $definition = PaymentTestApiService::OPERATIONS[$operation];
        $rawPayload = $request->input('payloads.'.$operation);
        if (!is_string($rawPayload) || strlen($rawPayload) > 30000) {
            return back()->withErrors(['payload_'.$operation => 'The request body is missing or exceeds 30 KB.']);
        }
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE || array_is_list($payload)) {
            return back()->withErrors(['payload_'.$operation => 'Enter a valid JSON object as the request body.']);
        }

        try {
            $result = $gateway->send($operation, $payload);
            $audit->record($request, 'payment_operation.send', true, 'gateway_operation', $operation, 'Sent allowlisted '.$definition['verb'].' request to the configured gateway.');
            return redirect()->route('payment-tests.index')
                ->with('payment_test_result', $result)
                ->with('success', 'Gateway operation completed. Review the response below.');
        } catch (Throwable $exception) {
            $audit->record($request, 'payment_operation.send', false, 'gateway_operation', $operation, 'Gateway operation failed; request body was not stored.');
            return back()->withErrors(['gateway' => $exception->getMessage()]);
        }
    }

    private function examples(): array
    {
        return [
            'gepg.verify' => ['CustomerID'=>'CL001','UniqueID'=>(string) Str::uuid(),'PaymentDetails'=>['AccountID'=>'995260070168']],
            'gepg.pay.single' => ['CustomerID'=>'CL001','UniqueID'=>(string) Str::uuid(),'PaymentDetails'=>['AccountID'=>'995260070168','Amount'=>'100000.00'],'InfoFields'=>['InfoField1'=>'20110012345','InfoField2'=>'AIRTELMONEY','InfoField3'=>(string) Str::uuid(),'InfoField4'=>'GEPG single bill','InfoField5'=>'001001'],'Customerdetail'=>['MobileNumber'=>'255712345678']],
            'gepg.pay.multiple' => ['CustomerID'=>'CL001','UniqueID'=>(string) Str::uuid(),'PaymentDetails'=>['AccountID'=>'995260070168','Amount'=>'150000.00'],'InfoFields'=>['InfoField1'=>'20110012345','InfoField2'=>'AIRTELMONEY','InfoField3'=>(string) Str::uuid(),'InfoField5'=>'001001','InfoField7'=>'[{"billControlNumb":"995260070168","billAmount":"100000.00","paymentDescription":"Tuition"},{"billControlNumb":"995260070169","billAmount":"50000.00","paymentDescription":"Accommodation"}]'],'Customerdetail'=>['MobileNumber'=>'255712345678']],
            'gepg.callback.success' => ['statusCode'=>600,'message'=>'Success','body'=>['thirdpartyReference'=>'REPLACE_WITH_ACCEPTED_PAYMENT_INFOFIELD3','gwxReference'=>'REPLACE_WITH_GATEWAY_REFERENCE','billerReceipt'=>'EC1001234567']],
            'gepg.callback.reversed' => ['statusCode'=>662,'message'=>'Transaction reversed','body'=>['thirdpartyReference'=>'REPLACE_WITH_ACCEPTED_PAYMENT_INFOFIELD3','gwxReference'=>'REPLACE_WITH_GATEWAY_REFERENCE']],
            'luku.verify' => ['CustomerID'=>'CL001','UniqueID'=>(string) Str::uuid(),'PaymentDetails'=>['AccountID'=>'24730238417']],
            'luku.pay.normal' => ['CustomerID'=>'CL001','UniqueID'=>(string) Str::uuid(),'PaymentDetails'=>['AccountID'=>'24730238417','Amount'=>'2000.00','ReferenceNumber'=>'7052Y450452'],'Customerdetail'=>['MobileNumber'=>'255712345678','FirstName'=>'Test','LastName'=>'Customer']],
            'luku.pay.kopa' => ['CustomerID'=>'CL001','UniqueID'=>(string) Str::uuid(),'PaymentDetails'=>['AccountID'=>'24730238417','Amount'=>'1000.00','ReferenceNumber'=>'7052Y450452-KOPA'],'InfoFields'=>['InfoField1'=>'20110012345'],'Customerdetail'=>['MobileNumber'=>'255712345678','FirstName'=>'Test','LastName'=>'Customer','EmailID'=>'test@example.com']],
            'luku.last_token' => ['meter'=>'24730238417','dptCellNum'=>'255712345678'],
            'luku.callback.success' => ['statusCode'=>600,'message'=>'Success','requestId'=>'REPLACE_WITH_PAYMENT_UNIQUEID','body'=>['callbackBody'=>['callbackDetails'=>['pspRcptNum'=>'99024202772310280','gepgRcptNum'=>'EC1001234567','trxDtTm'=>'2026-11-27T10:30:00','meter'=>'24730238417','token'=>'69379464660019014032','units'=>'12.5','currency'=>'TZS','cost'=>'2000','charges'=>[['name'=>'VAT','rate'=>'18','amount'=>'305.08']],'paidAmount'=>'2000','message'=>'Token generated']]]],
            'luku.callback.failure' => ['statusCode'=>700,'message'=>'Token generation failed','requestId'=>'REPLACE_WITH_PAYMENT_UNIQUEID'],
            'payout.callback' => ['paymentStatus'=>['respHeader'=>['batchId'=>'REPLACE_WITH_BATCH_ID','totalRecords'=>1,'successRecords'=>1,'failedRecords'=>0,'status'=>'Success','statusCode'=>'600','failureReason'=>''],'respBody'=>['fileRecords'=>[['status'=>'Success','statusDesc'=>null,'ownReference'=>'REPLACE_WITH_OWNREFERENCE','fileRefId'=>'REPLACE_WITH_FILEREFID','creditAccountId'=>'REPLACE_WITH_BENEFICIARY_ACCOUNT']]]]],
        ];
    }
}
