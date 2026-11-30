<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reference_charge_brackets', function (Blueprint $table): void {
            $table->id();
            $table->string('service', 10)->index();
            $table->decimal('minimum_amount', 18, 2);
            $table->decimal('maximum_amount', 18, 2)->nullable();
            $table->decimal('transaction_fee', 18, 2);
            $table->decimal('nmb_share', 18, 2);
            $table->decimal('client_share', 18, 2);
            $table->string('schedule_version', 20)->default('v1');
            $table->date('effective_from');
            $table->string('source_document', 180);
            $table->unsignedTinyInteger('source_page');
            $table->timestamps();

            $table->unique(['service', 'schedule_version', 'minimum_amount'], 'reference_charge_brackets_service_version_min_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_charge_brackets');
    }
};
