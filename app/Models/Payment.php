<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToTenant;

    public const METHODS = [
        'cash' => 'Cash',
        'transfer' => 'Bank Transfer',
        'qris' => 'QRIS',
        'debit' => 'Debit Card',
        'credit' => 'Credit Card',
        'insurance' => 'Insurance',
    ];

    protected $fillable = [
        'tenant_id',
        'invoice_id',
        'amount',
        'method',
        'reference_number',
        'paid_at',
        'notes',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
