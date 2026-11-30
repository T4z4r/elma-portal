<?php

namespace App\Http\Controllers;

use App\Services\GatewayApiService;
use Illuminate\Http\Request;
use Throwable;

class ClientController extends Controller
{
    public function show(Request $request, GatewayApiService $gateway)
    {
        $data = $request->validate([
            'clientId' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', 'date_format:Y-m'],
        ]);
        $statement = null; $error = null;
        if (!empty($data['clientId']) && !empty($data['period'])) {
            try { $statement = $gateway->billingForClient($data['clientId'], $data['period']); }
            catch (Throwable $e) { report($e); $error = 'The client statement could not be loaded. Check the client ID, period, and gateway configuration.'; }
        }
        return view('clients.show', [
            'clientId' => $data['clientId'] ?? '',
            'period' => $data['period'] ?? now()->subMonth()->format('Y-m'),
            'statement' => $statement,
            'error' => $error,
        ]);
    }
}
