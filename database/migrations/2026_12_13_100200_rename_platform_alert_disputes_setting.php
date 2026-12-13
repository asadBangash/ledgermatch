<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('platform_settings')->where('key', 'alert_disputes')->first();
        if ($row) {
            DB::table('platform_settings')->updateOrInsert(
                ['key' => 'alert_elevated_claims'],
                ['value' => $row->value, 'updated_at' => now(), 'created_at' => $row->created_at ?? now()],
            );
            DB::table('platform_settings')->where('key', 'alert_disputes')->delete();
        }
    }

    public function down(): void
    {
        $row = DB::table('platform_settings')->where('key', 'alert_elevated_claims')->first();
        if ($row) {
            DB::table('platform_settings')->updateOrInsert(
                ['key' => 'alert_disputes'],
                ['value' => $row->value, 'updated_at' => now(), 'created_at' => $row->created_at ?? now()],
            );
            DB::table('platform_settings')->where('key', 'alert_elevated_claims')->delete();
        }
    }
};