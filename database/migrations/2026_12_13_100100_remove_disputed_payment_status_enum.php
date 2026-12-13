<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE payments MODIFY COLUMN status ENUM(
            'allocated',
            'partially_allocated',
            'pending_confirmation',
            'unallocated'
        ) NOT NULL DEFAULT 'unallocated'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE payments MODIFY COLUMN status ENUM(
            'allocated',
            'partially_allocated',
            'pending_confirmation',
            'unallocated',
            'disputed'
        ) NOT NULL DEFAULT 'unallocated'");
    }
};