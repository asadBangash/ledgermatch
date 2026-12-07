<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('mfa_enabled')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('price_pkr', 12, 2);
            $table->string('billing_cycle')->default('Monthly');
            $table->unsignedInteger('max_retailers')->default(100);
            $table->unsignedInteger('max_bank_uploads')->default(25);
            $table->text('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('owner_name');
            $table->string('email')->unique();
            $table->string('phone', 32)->nullable();
            $table->string('city')->nullable();
            $table->enum('status', ['active', 'suspended', 'deactivated'])->default('active');
            $table->foreignId('subscription_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->enum('subscription_status', ['active', 'expired', 'cancelled'])->default('active');
            $table->date('subscription_expires_at')->nullable();
            $table->decimal('subscription_amount', 12, 2)->default(0);
            $table->string('subscription_cycle')->default('Monthly');
            $table->timestamp('registered_at')->useCurrent();
            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('business_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('phone', 32)->nullable()->after('email');
            $table->enum('role', ['owner', 'staff'])->default('owner')->after('phone');
            $table->enum('status', ['active', 'disabled'])->default('active')->after('role');
            $table->string('permissions_summary')->nullable()->after('status');
        });

        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'key']);
        });

        Schema::create('retailers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 32)->nullable();
            $table->string('reference_code');
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->text('known_alternate_accounts')->nullable();
            $table->unsignedTinyInteger('risk_score')->nullable();
            $table->enum('risk_label', ['low', 'medium', 'high'])->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'reference_code']);
            $table->index(['business_id', 'name']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('retailer_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number');
            $table->decimal('amount', 14, 2);
            $table->date('date_issued');
            $table->date('due_date')->nullable();
            $table->enum('status', ['unpaid', 'partially_paid', 'paid'])->default('unpaid');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'invoice_number']);
            $table->index(['business_id', 'retailer_id', 'status']);
        });

        Schema::create('bank_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('storage_path');
            $table->enum('status', ['pending', 'processed', 'failed', 'partial'])->default('pending');
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_imported')->default(0);
            $table->unsignedInteger('rows_skipped')->default(0);
            $table->text('error_summary')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bank_statement_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_reference');
            $table->decimal('amount', 14, 2);
            $table->date('transaction_date');
            $table->string('sender_name')->nullable();
            $table->text('narration')->nullable();
            $table->boolean('is_duplicate')->default(false);
            $table->timestamps();

            $table->unique(['business_id', 'transaction_reference'], 'bst_biz_txn_ref_uq');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_reference')->nullable();
            $table->decimal('amount', 14, 2);
            $table->date('date_received');
            $table->string('sender_name_raw')->nullable();
            $table->text('narration_text')->nullable();
            $table->enum('method', ['bank_transfer', 'cash', 'cheque'])->default('bank_transfer');
            $table->enum('status', [
                'allocated',
                'partially_allocated',
                'pending_confirmation',
                'unallocated',
                'disputed',
            ])->default('unallocated');
            $table->foreignId('hint_retailer_id')->nullable()->constrained('retailers')->nullOnDelete();
            $table->decimal('hint_score', 5, 4)->nullable();
            $table->string('hint_reasoning')->nullable();
            $table->foreignId('bank_statement_transaction_id')->nullable()->constrained('bank_statement_transactions')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'transaction_reference']);
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('allocated_amount', 14, 2);
            $table->string('match_type');
            $table->decimal('confidence', 5, 4)->nullable();
            $table->text('reasoning')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'reversed_at']);
            $table->index(['invoice_id', 'reversed_at']);
        });

        Schema::create('sender_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('retailer_id')->constrained()->cascadeOnDelete();
            $table->string('sender_name_raw');
            $table->foreignId('allocation_id')->nullable()->constrained('payment_allocations')->nullOnDelete();
            $table->string('source');
            $table->timestamps();

            $table->unique(['business_id', 'sender_name_raw']);
        });

        Schema::create('confirmation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retailer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->enum('status', ['open', 'confirmed', 'locked', 'expired'])->default('open');
            $table->timestamps();
        });

        Schema::create('confirmation_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('retailer_id')->constrained()->cascadeOnDelete();
            $table->string('claimed_transaction_id');
            $table->boolean('is_valid')->default(false);
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['open', 'resolved', 'dismissed'])->default('open');
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('collection_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('retailer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('language')->default('English');
            $table->string('tone')->default('standard');
            $table->text('message');
            $table->boolean('has_pending_payment_hint')->default(false);
            $table->timestamp('drafted_at')->useCurrent();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reconciliation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('auto_allocated')->default(0);
            $table->unsignedInteger('pending_confirmation')->default(0);
            $table->unsignedInteger('unallocated')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_type');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_label');
            $table->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $table->string('module');
            $table->text('action');
            $table->timestamps();

            $table->index(['module', 'created_at']);
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('ask_ledger_queries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->text('answer')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ask_ledger_queries');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('reconciliation_runs');
        Schema::dropIfExists('collection_reminders');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('confirmation_claims');
        Schema::dropIfExists('confirmation_requests');
        Schema::dropIfExists('sender_aliases');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bank_statement_transactions');
        Schema::dropIfExists('bank_statements');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('retailers');
        Schema::dropIfExists('business_settings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('business_id');
            $table->dropColumn(['phone', 'role', 'status', 'permissions_summary']);
        });
        Schema::dropIfExists('businesses');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('super_admins');
    }
};