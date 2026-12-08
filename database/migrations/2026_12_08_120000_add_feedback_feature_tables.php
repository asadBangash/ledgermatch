<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retailers', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
        });

        Schema::create('platform_smtp_configs', function (Blueprint $table) {
            $table->id();
            $table->string('host')->nullable();
            $table->unsignedSmallInteger('port')->nullable();
            $table->string('encryption', 10)->nullable();
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('from_email')->nullable();
            $table->string('from_name')->nullable();
            $table->timestamp('last_connection_test_at')->nullable();
            $table->boolean('last_connection_test_ok')->nullable();
            $table->timestamp('last_test_email_at')->nullable();
            $table->boolean('last_test_email_ok')->nullable();
            $table->timestamps();
        });

        Schema::create('business_smtp_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('host')->nullable();
            $table->unsignedSmallInteger('port')->nullable();
            $table->string('encryption', 10)->nullable();
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('from_email')->nullable();
            $table->string('from_name')->nullable();
            $table->timestamp('last_connection_test_at')->nullable();
            $table->boolean('last_connection_test_ok')->nullable();
            $table->timestamp('last_test_email_at')->nullable();
            $table->boolean('last_test_email_ok')->nullable();
            $table->timestamps();
        });

        Schema::create('business_reminder_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('auto_reminders_enabled')->default(false);
            $table->unsignedSmallInteger('overdue_threshold_days')->default(15);
            $table->unsignedSmallInteger('cooldown_days')->default(7);
            $table->string('email_subject')->default('Payment reminder — {{invoice_number}}');
            $table->text('email_body_template')->nullable();
            $table->text('payment_instructions')->nullable();
            $table->enum('smtp_mode', ['platform', 'custom'])->default('platform');
            $table->timestamp('last_scheduler_run_at')->nullable();
            $table->timestamps();
        });

        Schema::table('collection_reminders', function (Blueprint $table) {
            $table->string('email_status', 20)->default('pending')->after('message');
            $table->string('recipient_email')->nullable()->after('email_status');
            $table->string('subject')->nullable()->after('recipient_email');
            $table->text('failure_reason')->nullable()->after('subject');
            $table->enum('trigger_type', ['manual', 'automatic'])->default('manual')->after('failure_reason');
            $table->unsignedSmallInteger('attempts')->default(0)->after('trigger_type');
            $table->timestamp('last_attempt_at')->nullable()->after('attempts');
            $table->index(['business_id', 'invoice_id', 'email_status']);
        });

        Schema::create('credit_limit_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('retailer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('previous_limit', 14, 2);
            $table->decimal('new_limit', 14, 2);
            $table->timestamps();

            $table->index(['business_id', 'retailer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_limit_audits');
        Schema::table('collection_reminders', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'invoice_id', 'email_status']);
            $table->dropColumn([
                'email_status', 'recipient_email', 'subject', 'failure_reason',
                'trigger_type', 'attempts', 'last_attempt_at',
            ]);
        });
        Schema::dropIfExists('business_reminder_settings');
        Schema::dropIfExists('business_smtp_configs');
        Schema::dropIfExists('platform_smtp_configs');
        Schema::table('retailers', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
};