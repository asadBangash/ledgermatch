<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->text('status_note')->nullable()->after('hint_reasoning');
        });

        if (! Schema::hasTable('disputes')) {
            DB::table('payments')->where('status', 'disputed')->update(['status' => 'unallocated']);

            return;
        }

        $rows = DB::table('payments')
            ->leftJoin('disputes', 'disputes.payment_id', '=', 'payments.id')
            ->where('payments.status', 'disputed')
            ->select('payments.id', 'disputes.reason')
            ->get();

        foreach ($rows as $row) {
            $note = 'Previous status: disputed.';
            if (! empty($row->reason)) {
                $note .= ' Reason: '.$row->reason;
            }
            DB::table('payments')->where('id', $row->id)->update([
                'status' => 'unallocated',
                'status_note' => $note,
            ]);
        }

        DB::table('payments')->where('status', 'disputed')->whereNull('status_note')->update([
            'status' => 'unallocated',
            'status_note' => 'Previous status: disputed.',
        ]);
        DB::table('payments')->where('status', 'disputed')->update(['status' => 'unallocated']);

        Schema::dropIfExists('disputes');
    }

    public function down(): void
    {
        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['open', 'resolved', 'dismissed'])->default('open');
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('status_note');
        });
    }
};