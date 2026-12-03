<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_branding_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name', 150)->default('Elma Bank');
            $table->string('tagline', 180)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 60)->nullable();
            $table->text('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('primary_color', 7)->default('#175b8c');
            $table->string('accent_color', 7)->default('#e89125');
            $table->text('footer_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_branding_settings');
    }
};
