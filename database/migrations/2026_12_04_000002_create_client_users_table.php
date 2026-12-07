<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_users', function (Blueprint $table): void {
            $table->id();
            $table->string('client_id', 100)->index();
            $table->string('name', 150);
            $table->string('email', 255);
            $table->string('phone', 60)->nullable();
            $table->string('title', 100)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('login_enabled')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['client_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_users');
    }
};
