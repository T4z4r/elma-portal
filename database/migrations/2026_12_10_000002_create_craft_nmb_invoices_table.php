<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('craft_nmb_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->string('period_type', 20);
            $table->string('period_key', 10);
            $table->string('period_label', 60);
            $table->date('period_start');
            $table->date('period_end');
            $table->json('statement');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['period_type', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('craft_nmb_invoices');
    }
};
