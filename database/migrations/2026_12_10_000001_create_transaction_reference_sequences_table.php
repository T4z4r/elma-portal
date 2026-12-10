<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_reference_sequences', function (Blueprint $table): void {
            $table->string('service', 10)->primary();
            $table->unsignedBigInteger('current_number')->default(0);
            $table->timestamps();
        });

        $maximums = ['GEPG' => 0, 'LUKU' => 0];

        DB::table('test_transactions')->select(['service', 'transaction_id'])->orderBy('id')->chunk(500, function ($rows) use (&$maximums): void {
            foreach ($rows as $row) {
                $this->captureMaximum($maximums, (string) $row->service, (string) $row->transaction_id);
            }
        });

        DB::table('payment_test_operations')->select(['operation', 'unique_id'])->whereNotNull('unique_id')->orderBy('id')->chunk(500, function ($rows) use (&$maximums): void {
            foreach ($rows as $row) {
                $operation = (string) $row->operation;
                $service = str_starts_with($operation, 'gepg.') ? 'GEPG' : (str_starts_with($operation, 'luku.') ? 'LUKU' : '');
                $this->captureMaximum($maximums, $service, (string) $row->unique_id);
            }
        });

        foreach ($maximums as $service => $number) {
            DB::table('transaction_reference_sequences')->insert([
                'service' => $service,
                'current_number' => $number,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function captureMaximum(array &$maximums, string $service, string $reference): void
    {
        $service = strtoupper($service);
        if (!array_key_exists($service, $maximums)) return;

        $digits = preg_replace('/\D/', '', $reference);
        if ($digits === '') return;
        $maximums[$service] = max($maximums[$service], (int) substr($digits, -12));
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_reference_sequences');
    }
};
