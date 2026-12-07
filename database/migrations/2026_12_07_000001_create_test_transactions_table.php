<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_id', 100)->unique();
            $table->string('client_id', 100)->index();
            $table->string('service', 10)->index();
            $table->decimal('amount', 18, 2);
            $table->decimal('transaction_fee', 18, 2)->default(0);
            $table->decimal('total_paid', 18, 2);
            $table->string('status', 20)->index();
            $table->timestamp('payment_date')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_transactions');
    }
};
