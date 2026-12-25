<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalRecordItem extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'dental_record_id',
        'service_id',
        'name',
        'quantity',
        'unit_price',
        'tooth_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    public function dentalRecord(): BelongsTo
    {
        return $this->belongsTo(DentalRecord::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function getLineTotalAttribute(): float
    {
        return round((float) $this->unit_price * (int) $this->quantity, 2);
    }
}
