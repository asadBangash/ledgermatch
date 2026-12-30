<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('period_days')->default(30)->after('price_pkr');
            $table->unsignedInteger('max_staff_users')->default(1)->after('max_bank_uploads');
            $table->boolean('is_free')->default(false)->after('is_active');
            $table->boolean('feature_alias_learning')->default(false);
            $table->boolean('feature_retailer_self_confirmation')->default(false);
            $table->boolean('feature_reminders')->default(false);
            $table->boolean('feature_ask_your_ledger')->default(false);
            $table->boolean('feature_priority_exports')->default(false);
            $table->boolean('feature_multi_staff')->default(false);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->timestamp('subscription_period_start')->nullable()->after('subscription_expires_at');
            $table->unsignedSmallInteger('bank_imports_used')->default(0)->after('subscription_period_start');
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 32)->default('sadapay');
            $table->string('txn_id')->unique();
            $table->date('paid_at');
            $table->string('proof_file');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type', 32);
            $table->unsignedBigInteger('recipient_id');
            $table->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 64);
            $table->string('title');
            $table->text('message');
            $table->string('link_url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->string('dedupe_key')->nullable()->unique();
            $table->timestamps();

            $table->index(['recipient_type', 'recipient_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('subscription_payments');
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['subscription_period_start', 'bank_imports_used']);
        });
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'period_days', 'max_staff_users', 'is_free',
                'feature_alias_learning', 'feature_retailer_self_confirmation',
                'feature_reminders', 'feature_ask_your_ledger',
                'feature_priority_exports', 'feature_multi_staff',
            ]);
        });
    }
};