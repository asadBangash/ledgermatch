<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_stripe_configs', function (Blueprint $table) {
            $table->id();
            $table->boolean('payments_enabled')->default(false);
            $table->boolean('test_mode')->default(true);
            $table->string('publishable_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->timestamp('last_connection_test_at')->nullable();
            $table->boolean('last_connection_test_ok')->nullable();
            $table->timestamps();
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->string('stripe_price_id')->nullable()->after('price_pkr');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->string('stripe_customer_id')->nullable()->after('subscription_cycle');
            $table->string('stripe_subscription_id')->nullable()->after('stripe_customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['stripe_customer_id', 'stripe_subscription_id']);
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn('stripe_price_id');
        });

        Schema::dropIfExists('platform_stripe_configs');
    }
};