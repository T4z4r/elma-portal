<?php

namespace App\Console\Commands;

use App\Services\GatewayApiService;
use Illuminate\Console\Command;
use Throwable;

class GatewayCheck extends Command
{
    protected $signature = 'gateway:check';
    protected $description = 'Check connectivity to the configured GEPG/LUKU gateway API';

    public function handle(GatewayApiService $gateway): int
    {
        try {
            $result = $gateway->healthCheck();
            $this->info('Gateway API responded to GET api/v1/charges.');
            $this->line(json_encode($result, JSON_PRETTY_PRINT));
            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Gateway check failed. Review server logs and configuration without exposing credentials.');
            return self::FAILURE;
        }
    }
}
