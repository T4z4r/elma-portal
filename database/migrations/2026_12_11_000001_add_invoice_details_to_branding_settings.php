<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_branding_settings', function (Blueprint $table): void {
            $table->string('tax_identification_number', 80)->nullable();
            $table->string('vat_registration_number', 80)->nullable();
            $table->text('recipient_address')->nullable();
            $table->string('bank_account_name', 150)->nullable();
            $table->string('bank_name', 150)->nullable();
            $table->string('bank_account_number', 80)->nullable();
            $table->string('bank_swift', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_branding_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'tax_identification_number', 'vat_registration_number', 'recipient_address',
                'bank_account_name', 'bank_name', 'bank_account_number', 'bank_swift',
            ]);
        });
    }
};
