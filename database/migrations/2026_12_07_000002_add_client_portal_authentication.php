<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_users', function (Blueprint $table): void {
            $table->string('password')->nullable()->after('email');
            $table->string('client_role', 20)->default('member')->after('login_enabled')->index();
            $table->boolean('password_change_required')->default(true)->after('client_role');
            $table->rememberToken();
        });
    }

    public function down(): void
    {
        Schema::table('client_users', function (Blueprint $table): void {
            $table->dropColumn(['password', 'client_role', 'password_change_required', 'remember_token']);
        });
    }
};
