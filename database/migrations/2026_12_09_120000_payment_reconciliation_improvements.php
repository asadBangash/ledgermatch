<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('entry_type', ['customer_payment', 'bank_credit'])
                ->default('customer_payment')
                ->after('method');
            $table->foreignId('assigned_retailer_id')->nullable()->after('hint_reasoning')
                ->constrained('retailers')->nullOnDelete();
            $table->decimal('unapplied_advance', 14, 2)->default(0)->after('assigned_retailer_id');
        });

        Schema::table('retailers', function (Blueprint $table) {
            $table->decimal('advance_balance', 14, 2)->default(0)->after('credit_limit');
        });

        Schema::table('bank_statement_transactions', function (Blueprint $table) {
            $table->string('row_kind', 32)->default('customer_credit')->after('is_duplicate');
        });
    }

    public function down(): void
    {
        Schema::table('bank_statement_transactions', function (Blueprint $table) {
            $table->dropColumn('row_kind');
        });
        Schema::table('retailers', function (Blueprint $table) {
            $table->dropColumn('advance_balance');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_retailer_id');
            $table->dropColumn(['entry_type', 'unapplied_advance']);
        });
    }
};