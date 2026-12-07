<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankStatement extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'original_filename', 'storage_path', 'status',
        'rows_total', 'rows_imported', 'rows_skipped', 'error_summary', 'uploaded_by',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(BankStatementTransaction::class);
    }
}