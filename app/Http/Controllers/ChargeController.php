<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use Illuminate\Http\Request;
use Throwable;

class ChargeController extends Controller
{
    public function index(Request $request, GatewayApiService $gateway)
    {
        $data = $request->validate([
            'service' => ['nullable', 'in:GEPG,LUKU'],
            'amount' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);
        $quote = null; $error = null;
        if (!empty($data['service']) && !empty($data['amount'])) {
            try { $quote = $gateway->chargeQuote($data['service'], (string) $data['amount']); }
            catch (Throwable $e) { report($e); $error = 'The gateway could not return a fee quote. No local fee schedule is used.'; }
        }
        return view('charges.index', ['service' => $data['service'] ?? 'LUKU', 'amount' => $data['amount'] ?? '', 'quote' => $quote, 'error' => $error]);
    }
}
