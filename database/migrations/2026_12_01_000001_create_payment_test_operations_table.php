<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payment_test_operations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('operation_id')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('operation', 80)->index();
            $table->string('unique_id', 100)->nullable()->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('correlation_id', 100)->nullable()->index();
            $table->boolean('success')->default(false)->index();
            $table->longText('request_payload');
            $table->longText('response_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_test_operations');
    }
};
