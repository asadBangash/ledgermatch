<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retailers', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->boolean('portal_enabled')->default(false)->after('password');
            $table->timestamp('portal_last_login_at')->nullable()->after('portal_enabled');
            $table->rememberToken();
        });
    }

    public function down(): void
    {
        Schema::table('retailers', function (Blueprint $table) {
            $table->dropRememberToken();
            $table->dropColumn(['password', 'portal_enabled', 'portal_last_login_at']);
        });
    }
};