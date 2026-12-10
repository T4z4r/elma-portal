<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_submitted_invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('client_id', 100)->index();
            $table->string('invoice_number', 100);
            $table->string('supplier_name', 200);
            $table->date('issued_at');
            $table->date('due_at')->nullable();
            $table->decimal('amount', 18, 2);
            $table->string('currency', 3)->default('TZS');
            $table->text('description')->nullable();
            $table->string('attachment_path', 500);
            $table->string('attachment_name', 255);
            $table->string('attachment_mime', 120);
            $table->string('status', 20)->default('submitted')->index();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference', 150)->nullable();
            $table->text('payment_notes')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('client_users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['client_id', 'invoice_number']);
            $table->index(['status', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_submitted_invoices');
    }
};
